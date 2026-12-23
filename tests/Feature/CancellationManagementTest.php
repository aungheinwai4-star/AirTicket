<?php

namespace Tests\Feature;

use App\Contracts\CancellationPolicyInterface;
use App\Contracts\StripeRefundGatewayInterface;
use App\Models\Address;
use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\BookingCancellation;
use App\Models\BookingCancellationPassenger;
use App\Models\BookingLeg;
use App\Models\BookingLegFare;
use App\Models\CancellationPolicy;
use App\Models\Country;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Refund;
use App\Models\RefundAttempt;
use App\Models\Role;
use App\Models\SeatHold;
use App\Models\Ticket;
use App\Models\User;
use App\Models\BookingPassenger;
use App\Models\BookingSeat;
use App\Services\CancellationPolicyCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CancellationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_review_and_complete_a_persistent_cancellation_request(): void
    {
        Notification::fake();
        $references = $this->createReferences();
        $booking = $this->createBooking($references);
        $this->createPaidPayment($booking, $references);
        $manager = $this->createCancellationManager();
        $role = ['roleSlug' => 'booking-manager'];

        $this->actingAs($manager)
            ->get(route('role.cancellations.create', $role + ['booking' => $booking->booking_reference]))
            ->assertOk()
            ->assertSee('Request Booking Cancellation')
            ->assertSee('Administrator-initiated');

        $this->post(route('role.cancellations.store', $role + ['booking' => $booking->booking_reference]), [
            'reason' => 'Customer requested cancellation',
            'passenger_ids' => [$booking->passengers->first()->id],
            'source' => 'administrator',
        ])
            ->assertRedirect();

        $this->assertSame($references['confirmed']->id, $booking->fresh()->status_id);
        $this->assertNull($booking->fresh()->cancelled_at);
        $this->assertDatabaseHas('booking_cancellations', [
            'booking_id' => $booking->id,
            'cancelled_by' => $manager->id,
            'reason' => 'Customer requested cancellation',
            'status_id' => $references['cancellationPending']->id,
        ]);
        $cancellation = BookingCancellation::query()->where('booking_id', $booking->id)->firstOrFail();
        $this->assertDatabaseHas('refunds', [
            'booking_cancellation_id' => $cancellation->id,
            'amount' => null,
        ]);

        $this->get(route('role.cancellations.index', $role))
            ->assertOk()
            ->assertSee('Cancellation Management')
            ->assertDontSee('Cancellation Policies')
            ->assertSee(route('role.cancellation-policies.index'), false)
            ->assertSee('Manage cancellation policies')
            ->assertSee('Customer requested cancellation')
            ->assertSee('PNR-CANCEL-1001')
            ->assertSee($cancellation->reference);
        $this->get(route('role.cancellations.show', $role + ['cancellation' => $cancellation->id]))
            ->assertOk()
            ->assertSee($cancellation->reference)
            ->assertSee('Customer requested cancellation')
            ->assertSee('Approve this cancellation request?')
            ->assertSee('approve-cancellation-request')
            ->assertSee('Reject this cancellation request?')
            ->assertSee('aria-modal="true"', false)
            ->assertDontSee("onsubmit=\"return confirm('Approve this cancellation request?');\"", false)
            ->assertDontSee("onsubmit=\"return confirm('Reject this cancellation request?');\"", false);

        $this->post(route('role.cancellations.approve', $role + ['cancellation' => $cancellation->id]))
            ->assertRedirect(route('role.cancellations.show', $role + ['cancellation' => $cancellation->id]));
        $this->get(route('role.cancellations.show', $role + ['cancellation' => $cancellation->id]))
            ->assertOk()
            ->assertSee('Complete this cancellation?')
            ->assertSee('complete-cancellation-request')
            ->assertSee('invalidate affected tickets, release seats, and queue refunds')
            ->assertDontSee("onsubmit=\"return confirm('Complete cancellation, invalidate affected tickets, release seats, and queue refunds?');\"", false);
        $this->post(route('role.cancellations.complete', $role + ['cancellation' => $cancellation->id]))
            ->assertRedirect(route('role.cancellations.show', $role + ['cancellation' => $cancellation->id]));

        $this->assertSame($references['cancelled']->id, $booking->fresh()->status_id);
        $this->assertSame($references['cancellationCompleted']->id, $cancellation->fresh()->status_id);

        $this->actingAs(User::findOrFail($booking->user_id))
            ->get(route('payment.refunds.index'))
            ->assertOk()
            ->assertSee('USD 40.00')
            ->assertSee('Allocated amount');
    }

    public function test_booking_cannot_be_cancelled_twice_and_reason_is_required(): void
    {
        $references = $this->createReferences();
        $booking = $this->createBooking($references);
        $this->createPaidPayment($booking, $references);
        $role = ['roleSlug' => 'booking-manager'];

        $this->actingAs($this->createCancellationManager())
            ->from(route('role.cancellations.create', $role + ['booking' => $booking->booking_reference]))
            ->post(route('role.cancellations.store', $role + ['booking' => $booking->booking_reference]), [])
            ->assertRedirect()
            ->assertSessionHasErrors('reason');

        $this->post(route('role.cancellations.store', $role + ['booking' => $booking->booking_reference]), [
            'reason' => 'Duplicate test cancellation',
            'passenger_ids' => [$booking->passengers->first()->id],
            'source' => 'administrator',
        ])->assertSessionHasNoErrors();

        $this->from(route('role.cancellations.create', $role + ['booking' => $booking->booking_reference]))
            ->post(route('role.cancellations.store', $role + ['booking' => $booking->booking_reference]), [
                'reason' => 'Second cancellation attempt',
                'passenger_ids' => [$booking->passengers->first()->id],
                'source' => 'administrator',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('passenger_ids');

        $this->assertDatabaseCount('booking_cancellations', 1);
    }

    public function test_customer_can_cancel_their_own_booking_from_the_confirmation_page(): void
    {
        Notification::fake();
        $references = $this->createReferences();
        $booking = $this->createBooking($references);
        $booking->forceFill(['status_id' => $references['confirmed']->id])->save();
        $this->createPaidPayment($booking, $references);
        $customer = User::findOrFail($booking->user_id);

        $this->actingAs($customer)
            ->get(route('payment.cancel-booking.create', ['bookingId' => $booking->id]))
            ->assertOk()
            ->assertSee('Request Cancellation')
            ->assertSee('Passengers to cancel')
            ->assertSee('Alice Passenger');

        $this->post(route('payment.cancel-booking.store-summary', ['bookingId' => $booking->id]), [
            'reason' => 'Change of travel plans',
            'passenger_ids' => [$booking->passengers->first()->id],
        ])->assertRedirect(route('payment.cancel-booking.summary', ['bookingId' => $booking->id]));

        $this->get(route('payment.cancel-booking.summary', ['bookingId' => $booking->id]))
            ->assertOk()
            ->assertSee('Original payment')
            ->assertSee('Cancellation fee')
            ->assertSee('USD 10.00')
            ->assertSee('Refund amount')
            ->assertSee('USD 40.00')
            ->assertSee('Non-refundable amount')
            ->assertSee('USD 10.00');

        $this->post(route('payment.cancel-booking.store', ['bookingId' => $booking->id]))
            ->assertRedirect();

        $this->assertSame($references['confirmed']->id, $booking->fresh()->status_id);
        $cancellation = BookingCancellation::query()->where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame($customer->id, $cancellation->cancelled_by);
        $this->assertSame('Change of travel plans', $cancellation->reason);
        $this->assertDatabaseHas('refunds', [
            'payment_id' => $booking->payments()->firstOrFail()->id,
            'booking_cancellation_id' => $cancellation->id,
            'amount' => null,
        ]);

        $this->get(route('payment.cancel-booking.success', [
            'bookingId' => $booking->id,
            'cancellationId' => $cancellation->id,
        ]))
            ->assertOk()
            ->assertSee('Cancellation Submitted')
            ->assertSee('Pending Review');

        $this->get(route('payment.refunds.index'))
            ->assertOk()
            ->assertSee('My Refunds')
            ->assertSee('USD 40.00')
            ->assertSee('Estimated cancellation total')
            ->assertSee('Pending Review');

        $refund = Refund::query()->firstOrFail();
        $this->get(route('payment.refunds.show', ['refundId' => $refund->id]))
            ->assertOk()
            ->assertSee('Refund Details')
            ->assertSee('USD 40.00')
            ->assertSee('Estimated cancellation total');

        $this->actingAs(User::factory()->create())
            ->get(route('payment.refunds.show', ['refundId' => $refund->id]))
            ->assertNotFound();
    }

    public function test_customer_must_select_at_least_one_passenger_for_cancellation(): void
    {
        $references = $this->createReferences();
        $booking = $this->createBooking($references);
        $this->createPaidPayment($booking, $references);
        $customer = User::findOrFail($booking->user_id);
        $createRoute = route('payment.cancel-booking.create', ['bookingId' => $booking->id]);

        $this->actingAs($customer)
            ->from($createRoute)
            ->post(route('payment.cancel-booking.store-summary', ['bookingId' => $booking->id]), [
                'reason' => 'Change of travel plans',
            ])
            ->assertRedirect($createRoute)
            ->assertSessionHasErrors([
                'passenger_ids' => 'Please select at least one passenger.',
            ]);

        $this->get($createRoute)
            ->assertOk()
            ->assertSee('Please select at least one passenger.');
        $this->assertDatabaseCount('booking_cancellations', 0);
    }

    public function test_customer_cannot_select_an_already_cancelled_passenger(): void
    {
        $references = $this->createReferences();
        $booking = $this->createBooking($references);
        $this->createPaidPayment($booking, $references);
        $passenger = $booking->passengers()->firstOrFail();
        $this->attachExistingPassengerCancellation(
            $booking,
            $passenger,
            $references['cancellationCompleted'],
            now()
        );
        $customer = User::findOrFail($booking->user_id);
        $createRoute = route('payment.cancel-booking.create', ['bookingId' => $booking->id]);

        $this->actingAs($customer)
            ->post(route('payment.cancel-booking.store-summary', ['bookingId' => $booking->id]), [
                'reason' => 'Change of travel plans',
                'passenger_ids' => [$passenger->id],
            ])
            ->assertRedirect(route('payment.cancel-booking.summary', ['bookingId' => $booking->id]));

        $this->get(route('payment.cancel-booking.summary', ['bookingId' => $booking->id]))
            ->assertRedirect($createRoute)
            ->assertSessionHasErrors([
                'passenger_ids' => 'This passenger has already been cancelled.',
            ]);
        $this->get($createRoute)
            ->assertOk()
            ->assertSee('This passenger has already been cancelled.');
        $this->assertDatabaseCount('booking_cancellations', 1);
    }

    public function test_customer_cannot_select_a_passenger_with_an_existing_request(): void
    {
        $references = $this->createReferences();
        $booking = $this->createBooking($references, 2);
        $this->createPaidPayment($booking, $references);
        $passenger = $booking->passengers()->firstOrFail();
        $this->attachExistingPassengerCancellation(
            $booking,
            $passenger,
            $references['cancellationPending']
        );
        $customer = User::findOrFail($booking->user_id);
        $createRoute = route('payment.cancel-booking.create', ['bookingId' => $booking->id]);

        $this->actingAs($customer)
            ->post(route('payment.cancel-booking.store-summary', ['bookingId' => $booking->id]), [
                'reason' => 'Change of travel plans',
                'passenger_ids' => [$passenger->id],
            ])
            ->assertRedirect(route('payment.cancel-booking.summary', ['bookingId' => $booking->id]));

        $this->get(route('payment.cancel-booking.summary', ['bookingId' => $booking->id]))
            ->assertRedirect($createRoute)
            ->assertSessionHasErrors([
                'passenger_ids' => 'A cancellation request already exists for this passenger.',
            ]);
        $this->get($createRoute)
            ->assertOk()
            ->assertSee('A cancellation request already exists for this passenger.');
        $this->assertDatabaseCount('booking_cancellations', 1);
    }

    public function test_customer_sees_message_when_booking_has_no_eligible_passengers(): void
    {
        $references = $this->createReferences();
        $booking = $this->createBooking($references);
        $this->createPaidPayment($booking, $references);
        $passenger = $booking->passengers()->firstOrFail();
        $this->attachExistingPassengerCancellation(
            $booking,
            $passenger,
            $references['cancellationCompleted'],
            now()
        );

        $this->actingAs(User::findOrFail($booking->user_id))
            ->get(route('payment.cancel-booking.create', ['bookingId' => $booking->id]))
            ->assertOk()
            ->assertSee('No eligible passengers are available for cancellation.')
            ->assertDontSee('name="passenger_ids[]"', false);
    }

    public function test_customer_cannot_select_a_passenger_from_another_booking(): void
    {
        $references = $this->createReferences();
        $booking = $this->createBooking($references);
        $otherBooking = $this->createBooking($references, 1, '-OTHER');
        $this->createPaidPayment($booking, $references);
        $otherPassenger = $otherBooking->passengers()->firstOrFail();
        $createRoute = route('payment.cancel-booking.create', ['bookingId' => $booking->id]);

        $this->actingAs(User::findOrFail($booking->user_id))
            ->from($createRoute)
            ->post(route('payment.cancel-booking.store-summary', ['bookingId' => $booking->id]), [
                'reason' => 'Change of travel plans',
                'passenger_ids' => [$otherPassenger->id],
            ])
            ->assertRedirect($createRoute)
            ->assertSessionHasErrors([
                'passenger_ids.0' => 'One or more selected passengers do not belong to this booking.',
            ]);

        $this->assertDatabaseCount('booking_cancellations', 0);
    }

    public function test_customer_cannot_cancel_another_customers_booking(): void
    {
        $references = $this->createReferences();
        $booking = $this->createBooking($references);

        $booking->forceFill(['status_id' => $references['confirmed']->id])->save();
        $this->createPaidPayment($booking, $references);

        $this->actingAs(User::factory()->create())
            ->get(route('payment.cancel-booking.create', ['bookingId' => $booking->id]))
            ->assertNotFound();

        $this->assertSame($references['confirmed']->id, $booking->fresh()->status_id);
        $this->assertDatabaseCount('booking_cancellations', 0);
        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_cancellation_management_requires_the_existing_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'booking-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.cancellations.index', ['roleSlug' => 'booking-reader']))
            ->assertForbidden();
    }

    public function test_cancellation_and_refund_statuses_are_available_from_master_data(): void
    {
        $cancellationCategory = MasterDataCategory::query()
            ->where('key', 'cancellation-status')
            ->firstOrFail();
        $refundCategory = MasterDataCategory::query()
            ->where('key', 'refund-status')
            ->firstOrFail();

        $this->assertDatabaseHas('master_data_items', [
            'master_data_category_id' => $cancellationCategory->id,
            'key' => 'pending-review',
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('master_data_items', [
            'master_data_category_id' => $refundCategory->id,
            'key' => 'pending-review',
            'is_active' => true,
        ]);
        $this->assertNotNull(app(\App\Contracts\BookingCancellationInterface::class)->statusId('pending-review'));
        $this->assertNotNull(app(\App\Contracts\RefundInterface::class)->pendingReviewStatusId());
    }

    public function test_policy_lookup_requires_matching_scope_and_active_effective_dates(): void
    {
        $references = $this->createReferences();
        $policy = CancellationPolicy::query()->firstOrFail();
        $repository = app(CancellationPolicyInterface::class);
        $scope = [
            (int) $references['flight']->airline_id,
            (int) $references['fare']->id,
            (int) $references['seatClass']->id,
            (int) $references['currency']->id,
        ];
        $asOf = now()->startOfSecond();
        $policy->forceFill([
            'effective_from' => $asOf,
            'effective_until' => $asOf,
        ])->save();

        $this->assertSame(
            $policy->id,
            $repository->applicable($scope[0], $scope[1], $scope[2], $scope[3], $asOf)?->id
        );
        $this->assertNull($repository->applicable($scope[0] + 1, $scope[1], $scope[2], $scope[3], $asOf));
        $this->assertNull($repository->applicable($scope[0], $scope[1] + 1, $scope[2], $scope[3], $asOf));
        $this->assertNull($repository->applicable($scope[0], $scope[1], $scope[2], $scope[3] + 1, $asOf));

        $policy->forceFill(['is_active' => false])->save();
        $this->assertNull($repository->applicable($scope[0], $scope[1], $scope[2], $scope[3], $asOf));

        $policy->forceFill([
            'is_active' => true,
            'effective_from' => $asOf->copy()->addMinute(),
            'effective_until' => null,
        ])->save();
        $this->assertNull($repository->applicable($scope[0], $scope[1], $scope[2], $scope[3], $asOf));

        $policy->forceFill([
            'effective_from' => null,
            'effective_until' => $asOf->copy()->subMinute(),
        ])->save();
        $this->assertNull($repository->applicable($scope[0], $scope[1], $scope[2], $scope[3], $asOf));
    }

    public function test_policy_lookup_prefers_the_booking_currency_over_a_currency_wide_rule(): void
    {
        $references = $this->createReferences();
        $currencySpecific = CancellationPolicy::query()->firstOrFail();
        $currencyWide = $currencySpecific->replicate();
        $currencyWide->forceFill([
            'currency_id' => null,
            'effective_from' => now()->subDay(),
        ])->save();

        $matched = app(CancellationPolicyInterface::class)->applicable(
            (int) $references['flight']->airline_id,
            (int) $references['fare']->id,
            (int) $references['seatClass']->id,
            (int) $references['currency']->id
        );

        $this->assertSame($currencySpecific->id, $matched?->id);
    }

    public function test_policy_calculation_uses_the_flight_and_fare_for_each_booking_leg(): void
    {
        $references = $this->createReferences();
        $booking = $this->createBooking($references);
        $airline = Airline::create([
            'status_id' => $references['flight']->airline->status_id,
            'name' => 'Second Airways',
            'airline_code' => 'SEC',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->id,
            'status_id' => $references['flight']->status_id,
            'aircraft_code' => 'SEC-001',
            'model' => 'Second Test Aircraft',
        ]);
        $flight = Flight::create([
            'airline_id' => $airline->id,
            'aircraft_id' => $aircraft->id,
            'departure_airport_id' => $references['flight']->departure_airport_id,
            'arrival_airport_id' => $references['flight']->arrival_airport_id,
            'status_id' => $references['flight']->status_id,
            'flight_number' => 'SEC200',
            'departure_datetime' => now()->addDays(4),
            'arrival_datetime' => now()->addDays(4)->addHours(2),
        ]);
        $fare = Fare::create([
            'flight_id' => $flight->id,
            'seat_class_id' => $references['seatClass']->id,
            'currency_id' => $references['currency']->id,
            'base_fare' => '40.00',
            'tax_amount' => '10.00',
            'service_fee' => '0.00',
            'total_fare' => '50.00',
            'is_active' => true,
        ]);
        $leg = BookingLeg::create([
            'booking_id' => $booking->id,
            'flight_id' => $flight->id,
            'direction' => 'inbound',
            'sequence' => 1,
        ]);
        $passenger = $booking->passengers()->firstOrFail();
        BookingLegFare::create([
            'booking_leg_id' => $leg->id,
            'booking_passenger_id' => $passenger->id,
            'fare_id' => $fare->id,
            'currency_id' => $references['currency']->id,
            'base_fare' => '40.00',
            'tax_amount' => '10.00',
            'service_fee' => '0.00',
            'total_fare' => '50.00',
        ]);
        CancellationPolicy::create([
            'airline_id' => $airline->id,
            'fare_id' => $fare->id,
            'seat_class_id' => $references['seatClass']->id,
            'currency_id' => $references['currency']->id,
            'minimum_hours_before_departure' => 0,
            'refundable_taxes' => true,
            'fee_type' => 'fixed',
            'fee_amount' => '10.00',
            'is_active' => true,
        ]);

        $calculation = app(CancellationPolicyCalculator::class)->calculate(
            $booking->fresh(),
            [$passenger->id]
        );

        $this->assertEqualsCanonicalizing(
            [$flight->id, $references['flight']->id],
            array_column($calculation['passengers'][$passenger->id]['calculation_snapshot']['legs'], 'flight_id')
        );
    }

    public function test_zero_fees_and_refunds_are_distinct_from_a_missing_policy(): void
    {
        $references = $this->createReferences();
        $policy = CancellationPolicy::query()->firstOrFail();
        $policy->forceFill(['fee_amount' => '0.00'])->save();
        $booking = $this->createBooking($references);
        $passenger = $booking->passengers()->firstOrFail();

        $calculator = app(CancellationPolicyCalculator::class);
        $calculation = $calculator->calculate(
            $booking,
            [$passenger->id]
        );

        $this->assertSame(0, $calculation['cancellation_fee']);
        $this->assertSame(5000, $calculation['refund_amount']);
        $this->assertSame(0, $calculation['non_refundable_amount']);

        $policy->forceFill([
            'refundable_base_fare' => false,
            'refundable_taxes' => false,
            'refundable_service_fees' => false,
        ])->save();
        $zeroRefund = $calculator->calculate($booking, [$passenger->id]);

        $this->assertSame(0, $zeroRefund['cancellation_fee']);
        $this->assertSame(0, $zeroRefund['refund_amount']);
        $this->assertSame(5000, $zeroRefund['non_refundable_amount']);
    }

    public function test_customer_gets_actionable_message_when_no_policy_matches(): void
    {
        $references = $this->createReferences();
        CancellationPolicy::query()->delete();
        $booking = $this->createBooking($references);
        $this->createPaidPayment($booking, $references);
        $customer = User::findOrFail($booking->user_id);

        $this->actingAs($customer)
            ->get(route('payment.cancel-booking.create', ['bookingId' => $booking->id]))
            ->assertRedirect()
            ->assertSessionHasErrors('passenger_ids');

        $message = session('errors')->getBag('default')->first('passenger_ids');
        $this->assertStringContainsString('Test Airways / Economy', $message);
        $this->assertStringContainsString('booking has not been changed', $message);
        $this->assertDatabaseCount('booking_cancellations', 0);
        $this->assertDatabaseCount('refunds', 0);
    }

    public function test_manage_flights_admin_can_create_edit_activate_and_deactivate_policy(): void
    {
        $references = $this->createReferences();
        $role = ['roleSlug' => 'booking-manager'];
        $manager = $this->createCancellationManager();
        $data = [
            'airline_id' => $references['flight']->airline_id,
            'fare_id' => $references['fare']->id,
            'seat_class_id' => $references['seatClass']->id,
            'currency_id' => $references['currency']->id,
            'minimum_hours_before_departure' => 0,
            'refundable_taxes' => '1',
            'fee_type' => 'fixed',
            'fee_amount' => '10.00',
            'is_active' => '1',
        ];

        $this->actingAs($manager)
            ->get(route('role.cancellation-policies.create', $role))
            ->assertOk();
        $this->post(route('role.cancellation-policies.store', $role), $data)
            ->assertRedirect(route('role.cancellation-policies.index', $role));

        $policy = CancellationPolicy::query()->orderByDesc('id')->firstOrFail();
        $this->assertTrue($policy->is_active);
        $this->get(route('role.cancellation-policies.edit', $role + ['policy' => $policy->id]))
            ->assertOk()
            ->assertSee('Active policy');

        $data['fee_amount'] = '12.00';
        unset($data['is_active']);
        $this->put(route('role.cancellation-policies.update', $role + ['policy' => $policy->id]), $data)
            ->assertRedirect(route('role.cancellation-policies.index', $role));
        $this->assertDatabaseHas('cancellation_policies', [
            'id' => $policy->id,
            'fee_amount' => '12.00',
            'is_active' => false,
        ]);

        $data['is_active'] = '1';
        $this->put(route('role.cancellation-policies.update', $role + ['policy' => $policy->id]), $data)
            ->assertRedirect(route('role.cancellation-policies.index', $role));
        $this->assertDatabaseHas('cancellation_policies', [
            'id' => $policy->id,
            'is_active' => true,
        ]);

        $readerRole = Role::create(['name' => 'policy-reader', 'guard_name' => 'web']);
        $reader = User::factory()->create();
        $reader->assignRole($readerRole);
        $this->actingAs($reader)
            ->get(route('role.cancellation-policies.index', ['roleSlug' => 'policy-reader']))
            ->assertForbidden();
    }

    public function test_partial_cancellation_keeps_other_passengers_booked_and_processes_stripe_refund(): void
    {
        Notification::fake();
        $references = $this->createReferences();
        $booking = $this->createBooking($references, 2);
        $payment = $this->createPaidPayment($booking, $references);
        $manager = $this->createCancellationManager();
        $role = ['roleSlug' => 'booking-manager'];
        $selectedPassenger = $booking->passengers()->firstOrFail();

        $this->actingAs($manager)
            ->post(route('role.cancellations.store', $role + ['booking' => $booking->booking_reference]), [
                'reason' => 'One passenger cannot travel',
                'passenger_ids' => [$selectedPassenger->id],
                'source' => 'administrator',
            ])
            ->assertRedirect();

        $cancellation = BookingCancellation::query()->where('booking_id', $booking->id)->firstOrFail();
        $this->post(route('role.cancellations.approve', $role + ['cancellation' => $cancellation->id]))
            ->assertRedirect();
        $this->post(route('role.cancellations.complete', $role + ['cancellation' => $cancellation->id]))
            ->assertRedirect();

        $this->assertSame($references['confirmed']->id, $booking->fresh()->status_id);
        $this->assertNotNull(BookingCancellationPassenger::query()
            ->where('booking_cancellation_id', $cancellation->id)
            ->where('booking_passenger_id', $selectedPassenger->id)
            ->value('cancelled_at'));
        $this->assertSame(1, BookingPassenger::query()
            ->where('booking_id', $booking->id)
            ->whereDoesntHave('cancellationRecords', fn ($query) => $query->whereNotNull('cancelled_at'))
            ->count());

        $refund = Refund::query()->where('booking_cancellation_id', $cancellation->id)->firstOrFail();
        $this->assertSame('40.00', $refund->amount);
        $this->assertSame('pending', $refund->status->key);
        $this->assertSame($references['paid']->id, $payment->fresh()->payment_status_id);

        $stripe = \Mockery::mock(StripeRefundGatewayInterface::class);
        $stripe->shouldReceive('createRefund')
            ->once()
            ->with(
                'pi_test_'.$payment->id,
                4000,
                \Mockery::type('string'),
                \Mockery::type('array')
            )
            ->andReturn([
                'id' => 're_test_partial',
                'status' => 'succeeded',
                'payment_intent' => 'pi_test_'.$payment->id,
                'response' => ['id' => 're_test_partial', 'status' => 'succeeded'],
            ]);
        $this->instance(StripeRefundGatewayInterface::class, $stripe);

        $this->actingAs($manager)
            ->get(route('role.refunds.show', $role + ['refund' => $refund->id]))
            ->assertOk()
            ->assertSee('Send or safely retry this refund with Stripe?')
            ->assertSee('process-refund-confirmation')
            ->assertSee('aria-modal="true"', false)
            ->assertDontSee("onsubmit=\"return confirm('Send or safely retry this refund with Stripe?');\"", false);

        $this->post(route('role.refunds.process', $role + ['refund' => $refund->id]))
            ->assertRedirect(route('role.refunds.show', $role + ['refund' => $refund->id]));
        $this->get(route('role.refunds.show', $role + ['refund' => $refund->id]))
            ->assertOk()
            ->assertSee('Refund Details')
            ->assertSee('re_test_partial');

        $this->assertSame('completed', $refund->fresh()->status->key);
        $this->assertSame('re_test_partial', $refund->fresh()->gateway_refund_id);
        $this->assertSame('re_test_partial', RefundAttempt::query()->where('refund_id', $refund->id)->value('gateway_refund_id'));
        $this->assertSame($references['paid']->id, $payment->fresh()->payment_status_id);
    }

    public function test_kbz_test_refund_is_simulated_without_transferring_money(): void
    {
        Notification::fake();
        $references = $this->createReferences();
        [$booking, $payment, $manager, $refund] = $this->createReadyRefund($references);
        $payment->forceFill([
            'gateway_name' => 'kbz-test',
            'gateway_transaction_id' => 'KBZ-TEST-'.$payment->id,
        ])->save();
        $stripe = \Mockery::mock(StripeRefundGatewayInterface::class);
        $stripe->shouldNotReceive('createRefund');
        $this->instance(StripeRefundGatewayInterface::class, $stripe);
        $role = ['roleSlug' => 'booking-manager'];

        $this->actingAs($manager)
            ->get(route('role.refunds.show', $role + ['refund' => $refund->id]))
            ->assertOk()
            ->assertSee('Simulate KBZ Pay test refund')
            ->assertSee('No money will be transferred.')
            ->assertSee('Simulate this KBZ Pay test refund? No money will be transferred.')
            ->assertSee('process-refund-confirmation');

        $this->actingAs($manager)
            ->post(route('role.refunds.process', $role + ['refund' => $refund->id]))
            ->assertRedirect(route('role.refunds.show', $role + ['refund' => $refund->id]))
            ->assertSessionHas('status', 'KBZ Pay test refund simulation completed. No money was transferred.');

        $this->assertSame('completed', $refund->fresh()->status?->key);
        $this->assertSame('simulated', $refund->fresh()->stripe_status);
        $this->assertSame('KBZ-TEST-REFUND-'.$refund->id.'-1', $refund->fresh()->gateway_refund_id);
        $this->assertSame('paid', $payment->fresh()->paymentStatus?->key);

        $attempt = RefundAttempt::query()->where('refund_id', $refund->id)->firstOrFail();
        $this->assertSame('completed', $attempt->status);
        $this->assertSame('simulated', $attempt->gateway_status);
        $this->assertTrue($attempt->gateway_response['simulated']);
        $this->assertSame('Simulation only; no money was transferred.', $attempt->gateway_response['message']);
        Notification::assertSentTo(
            $booking->user,
            \App\Notifications\CancellationRefundStatusNotification::class,
            fn ($notification, array $channels): bool => in_array('mail', $channels, true)
                && $notification->toMail($booking->user)->subject === 'KBZ Pay test refund simulation completed'
        );
    }

    public function test_rejected_cancellation_cancels_its_unprocessed_refund(): void
    {
        Notification::fake();
        $references = $this->createReferences();
        $booking = $this->createBooking($references);
        $this->createPaidPayment($booking, $references);
        $manager = $this->createCancellationManager();
        $role = ['roleSlug' => 'booking-manager'];

        $this->actingAs($manager)
            ->post(route('role.cancellations.store', $role + ['booking' => $booking->booking_reference]), [
                'reason' => 'Customer requested cancellation',
                'passenger_ids' => [$booking->passengers()->firstOrFail()->id],
                'source' => 'administrator',
            ])
            ->assertRedirect();

        $cancellation = BookingCancellation::query()->where('booking_id', $booking->id)->firstOrFail();
        $this->post(route('role.cancellations.reject', $role + ['cancellation' => $cancellation->id]), [
            'reason' => 'Fare rules do not permit cancellation.',
        ])->assertRedirect();

        $this->assertSame('rejected', $cancellation->fresh()->status->key);
        $this->assertSame('Fare rules do not permit cancellation.', $cancellation->fresh()->rejection_reason);
        $this->assertSame('cancelled', Refund::query()->firstOrFail()->status->key);
        $this->assertSame($references['confirmed']->id, $booking->fresh()->status_id);
        Notification::assertSentTo(
            $booking->user,
            \App\Notifications\CancellationRefundStatusNotification::class,
            function ($notification, array $channels) use ($booking, $cancellation): bool {
                $email = $notification->toMail($booking->user);

                return in_array('mail', $channels, true)
                    && $email->subject === 'Cancellation request rejected'
                    && in_array(
                        'Your cancellation request was rejected. Rejection reason: '.$cancellation->fresh()->rejection_reason,
                        $email->introLines,
                        true
                    );
            }
        );
    }

    public function test_failed_stripe_refund_can_be_retried_with_a_new_idempotency_key(): void
    {
        Notification::fake();
        $references = $this->createReferences();
        [$booking, $payment, $manager, $refund] = $this->createReadyRefund($references);
        $role = ['roleSlug' => 'booking-manager'];

        $stripe = \Mockery::mock(StripeRefundGatewayInterface::class);
        $stripe->shouldReceive('createRefund')
            ->once()
            ->with('pi_test_'.$payment->id, 4000, 'refund-'.$refund->id.'-attempt-1', \Mockery::type('array'))
            ->andReturn([
                'id' => 're_test_failed',
                'status' => 'failed',
                'payment_intent' => 'pi_test_'.$payment->id,
                'failure_reason' => 'insufficient_funds',
                'response' => ['id' => 're_test_failed', 'status' => 'failed'],
            ]);
        $stripe->shouldReceive('createRefund')
            ->once()
            ->with('pi_test_'.$payment->id, 4000, 'refund-'.$refund->id.'-attempt-2', \Mockery::type('array'))
            ->andReturn([
                'id' => 're_test_retry',
                'status' => 'succeeded',
                'payment_intent' => 'pi_test_'.$payment->id,
                'response' => ['id' => 're_test_retry', 'status' => 'succeeded'],
            ]);
        $this->instance(StripeRefundGatewayInterface::class, $stripe);

        $this->actingAs($manager)
            ->post(route('role.refunds.process', $role + ['refund' => $refund->id]))
            ->assertRedirect(route('role.refunds.show', $role + ['refund' => $refund->id]))
            ->assertSessionHasErrors('refund');
        $this->assertSame('failed', $refund->fresh()->status->key);

        $this->post(route('role.refunds.process', $role + ['refund' => $refund->id]))
            ->assertRedirect(route('role.refunds.show', $role + ['refund' => $refund->id]));

        $this->assertSame('completed', $refund->fresh()->status->key);
        $this->assertSame(
            ['failed', 'completed'],
            RefundAttempt::query()->where('refund_id', $refund->id)->orderBy('attempt_number')->pluck('status')->all()
        );
        $this->assertSame($references['paid']->id, $payment->fresh()->payment_status_id);
    }

    public function test_signed_stripe_refund_webhook_finalizes_pending_provider_status(): void
    {
        Notification::fake();
        $references = $this->createReferences();
        [$booking, $payment, $manager, $refund] = $this->createReadyRefund($references);
        $stripe = \Mockery::mock(StripeRefundGatewayInterface::class);
        $stripe->shouldReceive('createRefund')
            ->once()
            ->andReturn([
                'id' => 're_test_async',
                'status' => 'pending',
                'payment_intent' => 'pi_test_'.$payment->id,
                'response' => ['id' => 're_test_async', 'status' => 'pending'],
            ]);
        $this->instance(StripeRefundGatewayInterface::class, $stripe);
        $this->actingAs($manager)->post(route('role.refunds.process', [
            'roleSlug' => 'booking-manager',
            'refund' => $refund->id,
        ]))->assertRedirect();
        $this->assertSame('processing', $refund->fresh()->status->key);

        $secret = 'whsec_cancellation_test';
        config(['services.stripe.webhook_secret' => $secret]);
        $payload = json_encode([
            'id' => 'evt_refund_updated',
            'object' => 'event',
            'api_version' => '2024-06-20',
            'created' => time(),
            'data' => [
                'object' => [
                    'id' => 're_test_async',
                    'object' => 'refund',
                    'amount' => 4000,
                    'currency' => 'usd',
                    'payment_intent' => 'pi_test_'.$payment->id,
                    'status' => 'succeeded',
                    'metadata' => ['internal_refund_id' => (string) $refund->id],
                ],
            ],
            'livemode' => false,
            'type' => 'refund.updated',
        ], JSON_THROW_ON_ERROR);
        $timestamp = time();
        $signature = 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        $this->call(
            'POST',
            route('payment.stripe.webhook'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => $signature],
            $payload
        )->assertOk()->assertJson(['received' => true]);

        $this->assertSame('completed', $refund->fresh()->status->key);
        $this->assertSame('re_test_async', $refund->fresh()->gateway_refund_id);
    }

    public function test_completed_cancellation_releases_seat_and_preserves_cancelled_ticket_history(): void
    {
        Notification::fake();
        $references = $this->createReferences();
        $booking = $this->createBooking($references);
        $this->createPaidPayment($booking, $references);
        $passenger = $booking->passengers()->firstOrFail();
        $aircraftSeat = AircraftSeat::create([
            'aircraft_id' => $references['aircraft']->id,
            'seat_class_id' => $references['seatClass']->id,
            'seat_number' => '12A',
            'row_number' => 12,
            'seat_column' => 'A',
            'is_active' => true,
        ]);
        $flightSeat = FlightSeat::create([
            'flight_id' => $references['flight']->id,
            'aircraft_seat_id' => $aircraftSeat->id,
            'status_id' => $references['seatBooked']->id,
        ]);
        $bookingSeat = BookingSeat::create([
            'booking_passenger_id' => $passenger->id,
            'flight_seat_id' => $flightSeat->id,
            'fare_id' => $references['fare']->id,
            'currency_id' => $references['currency']->id,
            'base_fare' => '40.00',
            'tax_amount' => '10.00',
            'service_fee' => '0.00',
            'seat_price' => '50.00',
        ]);
        $ticket = Ticket::create([
            'booking_seat_id' => $bookingSeat->id,
            'ticket_status_id' => $references['ticketIssued']->id,
            'ticket_number' => 'TST-CANCEL-1001',
            'issued_at' => now(),
        ]);
        SeatHold::create([
            'flight_seat_id' => $flightSeat->id,
            'user_id' => $booking->user_id,
            'booking_passenger_id' => $passenger->id,
            'fare_id' => $references['fare']->id,
            'currency_id' => $references['currency']->id,
            'base_fare' => '40.00',
            'tax_amount' => '10.00',
            'service_fee' => '0.00',
            'seat_price' => '50.00',
            'expires_at' => now()->addMinutes(15),
        ]);

        $manager = $this->createCancellationManager();
        $workflow = app(\App\Services\BookingCancellations::class);
        $cancellation = $workflow->request(
            $booking->id,
            $manager,
            'Customer requested cancellation',
            [$passenger->id],
            null,
            'administrator'
        );
        $workflow->approve($cancellation->id, $manager);
        $workflow->complete($cancellation->id, $manager);

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id,
            'ticket_number' => 'TST-CANCEL-1001',
            'ticket_status_id' => $references['ticketCancelled']->id,
        ]);
        $this->assertNotNull($bookingSeat->fresh()->released_at);
        $this->assertSame('available', $flightSeat->fresh()->status->key);
        $this->assertSame(0, $flightSeat->bookingSeats()->count());
        $this->assertSame(1, $flightSeat->historicalBookingSeats()->count());
        $this->assertDatabaseMissing('seat_holds', ['flight_seat_id' => $flightSeat->id]);
        $this->assertDatabaseHas('seat_management_histories', [
            'action' => 'Updated flight seat',
        ]);
    }

    private function createReferences(): array
    {
        $active = $this->createMasterItem('status', 'active', 'Active');
        $flightStatus = $this->createMasterItem('flight-status', 'scheduled', 'Scheduled');
        $pending = $this->createMasterItem('booking-status', 'pending', 'Pending');
        $confirmed = $this->createMasterItem('booking-status', 'confirmed', 'Confirmed');
        $cancelled = $this->createMasterItem('booking-status', 'cancelled', 'Cancelled');
        $paid = $this->createMasterItem('payment-status', 'paid', 'Paid');
        $paymentMethod = $this->createMasterItem('payment-method', 'stripe-card', 'Credit / Debit Card');
        $refundStatus = $this->createMasterItem('refund-status', 'pending-review', 'Pending Review');
        $this->createMasterItem('refund-status', 'pending', 'Pending');
        $this->createMasterItem('refund-status', 'processing', 'Processing');
        $this->createMasterItem('refund-status', 'completed', 'Completed');
        $this->createMasterItem('refund-status', 'failed', 'Failed');
        $this->createMasterItem('refund-status', 'cancelled', 'Cancelled');
        $cancellationPending = $this->createMasterItem('cancellation-status', 'pending-review', 'Pending Review');
        $this->createMasterItem('cancellation-status', 'approved', 'Approved');
        $this->createMasterItem('cancellation-status', 'rejected', 'Rejected');
        $cancellationCompleted = $this->createMasterItem('cancellation-status', 'completed', 'Completed');
        $currency = $this->createMasterItem('currency', 'USD', 'US Dollar');
        $seatClass = $this->createMasterItem('seat-class', 'economy', 'Economy');
        $seatAvailable = $this->createMasterItem('flight-seat-status', 'available', 'Available');
        $seatBooked = $this->createMasterItem('flight-seat-status', 'booked', 'Booked');
        $ticketIssued = $this->createMasterItem('ticket-status', 'issued', 'Issued');
        $ticketCancelled = $this->createMasterItem('ticket-status', 'cancelled', 'Cancelled');

        $airline = Airline::create([
            'status_id' => $active->id,
            'name' => 'Test Airways',
            'airline_code' => 'TST',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->id,
            'status_id' => $active->id,
            'aircraft_code' => 'TST-001',
            'model' => 'Test Aircraft',
        ]);
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $active, $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $active, $country);
        $flight = Flight::create([
            'airline_id' => $airline->id,
            'aircraft_id' => $aircraft->id,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $arrival->id,
            'status_id' => $flightStatus->id,
            'flight_number' => 'TST100',
            'departure_datetime' => now()->addDays(3),
            'arrival_datetime' => now()->addDays(3)->addHours(2),
        ]);

        $fare = Fare::create([
            'flight_id' => $flight->id,
            'seat_class_id' => $seatClass->id,
            'currency_id' => $currency->id,
            'base_fare' => '40.00',
            'tax_amount' => '10.00',
            'service_fee' => '0.00',
            'total_fare' => '50.00',
            'is_active' => true,
        ]);
        CancellationPolicy::create([
            'airline_id' => $airline->id,
            'fare_id' => $fare->id,
            'seat_class_id' => $seatClass->id,
            'currency_id' => $currency->id,
            'minimum_hours_before_departure' => 0,
            'refundable_base_fare' => true,
            'refundable_taxes' => true,
            'refundable_service_fees' => false,
            'refundable_seat_fees' => false,
            'refundable_add_ons' => false,
            'airline_initiated_full_refund' => true,
            'fee_type' => 'fixed',
            'fee_amount' => '10.00',
            'is_active' => true,
        ]);

        return compact(
            'pending',
            'confirmed',
            'cancelled',
            'paid',
            'paymentMethod',
            'currency',
            'flight',
            'aircraft',
            'fare',
            'seatClass',
            'seatAvailable',
            'seatBooked',
            'ticketIssued',
            'ticketCancelled',
            'cancellationPending',
            'cancellationCompleted',
            'refundStatus'
        );
    }

    private function createPaidPayment(Booking $booking, array $references): Payment
    {
        return Payment::create([
            'booking_id' => $booking->id,
            'payment_method_id' => $references['paymentMethod']->id,
            'payment_status_id' => $references['paid']->id,
            'currency_id' => $references['currency']->id,
            'transaction_reference' => 'TXN-'.$booking->id,
            'gateway_name' => 'stripe',
            'gateway_transaction_id' => 'pi_test_'.$booking->id,
            'amount' => (string) $booking->total_amount,
            'paid_at' => now(),
        ]);
    }

    private function createReadyRefund(array $references): array
    {
        $booking = $this->createBooking($references);
        $payment = $this->createPaidPayment($booking, $references);
        $manager = $this->createCancellationManager();
        $cancellation = app(\App\Services\BookingCancellations::class)->request(
            $booking->id,
            $manager,
            'Customer requested cancellation',
            [$booking->passengers()->firstOrFail()->id],
            null,
            'administrator'
        );
        app(\App\Services\BookingCancellations::class)->approve($cancellation->id, $manager);
        app(\App\Services\BookingCancellations::class)->complete($cancellation->id, $manager);
        $refund = Refund::query()->where('booking_cancellation_id', $cancellation->id)->firstOrFail();

        return [$booking, $payment, $manager, $refund];
    }

    private function attachExistingPassengerCancellation(
        Booking $booking,
        BookingPassenger $passenger,
        MasterDataItem $status,
        ?\Illuminate\Support\Carbon $cancelledAt = null
    ): void {
        $cancellation = BookingCancellation::create([
            'booking_id' => $booking->id,
            'cancelled_by' => $booking->user_id,
            'status_id' => $status->id,
            'reference' => 'CAN-EXISTING-'.$passenger->id,
            'source' => 'customer',
            'reason' => 'Existing cancellation request',
            'requested_at' => now(),
            'cancellation_fee' => '0.00',
            'refund_amount' => '0.00',
            'calculation_snapshot' => [],
            'cancelled_at' => null,
        ]);

        BookingCancellationPassenger::create([
            'booking_cancellation_id' => $cancellation->id,
            'booking_passenger_id' => $passenger->id,
            'cancellation_fee' => '0.00',
            'refund_amount' => '0.00',
            'calculation_snapshot' => [],
            'cancelled_at' => $cancelledAt,
        ]);
    }

    private function createBooking(
        array $references,
        int $passengerCount = 1,
        string $referenceSuffix = ''
    ): Booking
    {
        $customer = User::factory()->create();

        $booking = Booking::create([
            'user_id' => $customer->id,
            'flight_id' => $references['flight']->id,
            'status_id' => $references['confirmed']->id,
            'currency_id' => $references['currency']->id,
            'booking_reference' => 'BK-CANCEL-1001'.$referenceSuffix,
            'pnr' => 'PNR-CANCEL-1001'.$referenceSuffix,
            'total_amount' => number_format(50 * $passengerCount, 2, '.', ''),
            'contact_email' => $customer->email,
            'booked_at' => now(),
        ]);

        $leg = BookingLeg::create([
            'booking_id' => $booking->id,
            'flight_id' => $references['flight']->id,
            'direction' => 'outbound',
            'sequence' => 1,
        ]);

        for ($index = 1; $index <= $passengerCount; $index++) {
            $passenger = BookingPassenger::create([
                'booking_id' => $booking->id,
                'first_name' => $index === 1 ? 'Alice' : 'Passenger',
                'last_name' => $index === 1 ? 'Passenger' : (string) $index,
                'passenger_type' => 'adult',
            ]);
            BookingLegFare::create([
                'booking_leg_id' => $leg->id,
                'booking_passenger_id' => $passenger->id,
                'fare_id' => $references['fare']->id,
                'currency_id' => $references['currency']->id,
                'base_fare' => '40.00',
                'tax_amount' => '10.00',
                'service_fee' => '0.00',
                'total_fare' => '50.00',
            ]);
        }

        return $booking;
    }

    private function createMasterItem(string $categoryKey, string $key, string $label): MasterDataItem
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => $categoryKey],
            ['name' => ucfirst($categoryKey), 'is_active' => true]
        );

        return MasterDataItem::firstOrCreate(
            [
                'master_data_category_id' => $category->id,
                'key' => $key,
            ],
            [
                'value' => $label,
                'label' => $label,
                'sort_order' => 1,
                'is_active' => true,
            ]
        );
    }

    private function createAirport(
        string $code,
        string $name,
        MasterDataItem $status,
        Country $country
    ): Airport {
        $address = Address::forceCreate([
            'addressable_type' => Airport::class,
            'addressable_id' => 0,
            'country_id' => $country->id,
            'address_line_1' => 'Airport Road',
            'is_default' => false,
        ]);

        return Airport::create([
            'status_id' => $status->id,
            'address_id' => $address->id,
            'airport_code' => $code,
            'name' => $name,
            'timezone' => 'Asia/Yangon',
        ]);
    }

    private function createCancellationManager(): User
    {
        $permission = Permission::firstOrCreate(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'booking-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
