<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\Country;
use App\Models\Flight;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Payments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_management_pages_render_with_database_records(): void
    {
        $references = $this->createPaymentReferences();
        $this->createPayment($references, 'PAY001245', $references['pending'], 620);
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager());

        $this->get(route('role.payments.index', $role))
            ->assertOk()
            ->assertSee('Payment List')
            ->assertSee('PAY001245')
            ->assertSee('Export Report')
            ->assertDontSee('Create Payment')
            ->assertDontSee('>Edit</a>', false)
            ->assertDontSee('>Delete</button>', false)
            ->assertSee(route('role.payments.index', $role), false);

        $this->get(route('role.payments.show', $role + ['payment' => 'PAY001245']))
            ->assertOk()
            ->assertDontSee('Edit Payment')
            ->assertDontSee('>Delete</button>', false);

        foreach ([
            'role.payments.search' => 'Search &amp; Filter Payments',
            'role.payments.verify' => 'Verify Payment',
            'role.payments.status' => 'Manage Payment Status',
            'role.payments.history' => 'Payment History',
        ] as $routeName => $heading) {
            $this->get(route($routeName, $role))
                ->assertOk()
                ->assertSee($heading, false);
        }

        $this->get(route('role.payments.verify', $role))
            ->assertOk()
            ->assertSee('maxlength="100"', false);
    }

    public function test_payments_can_be_filtered_viewed_exported_verified_and_statused(): void
    {
        $references = $this->createPaymentReferences();
        $this->createPayment($references, 'PAY001245', $references['paid'], 620);
        $this->createPayment($references, 'PAY001244', $references['pending'], 450);
        $this->createPayment($references, 'PAY001239', $references['pending'], 720);
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager());

        $this->get(route('role.payments.index', $role + ['status' => 'Pending']))
            ->assertOk()
            ->assertSee('PAY001244')
            ->assertDontSee('PAY001245');

        $this->get(route('role.payments.search', $role + ['payment_id' => '1244', 'customer' => 'May']))
            ->assertOk()
            ->assertSee('Search Results (1 found)')
            ->assertSee('May Thazin')
            ->assertDontSee('PAY001245');

        $this->get(route('role.payments.show', $role + ['payment' => 'PAY001245']))
            ->assertOk()
            ->assertSee('Payment Details')
            ->assertSee('May Thazin')
            ->assertSee('BK-PAY-1001')
            ->assertSee('TST100');

        $this->get(route('role.payments.export', $role))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $pendingLabelExport = $this->get(route('role.payments.export', $role + ['status' => 'Pending']));
        $pendingLabelExport->assertOk();
        $pendingLabelContent = $pendingLabelExport->streamedContent();
        $this->assertStringContainsString('PAY001244', $pendingLabelContent);
        $this->assertStringNotContainsString('PAY001245', $pendingLabelContent);

        $pendingValueExport = $this->get(route('role.payments.export', $role + ['status' => 'pending']));
        $pendingValueExport->assertOk();
        $this->assertStringContainsString('PAY001244', $pendingValueExport->streamedContent());

        $this->get(route('role.payments.verify', $role + ['payment_id' => 'PAY001244']))
            ->assertOk()
            ->assertSee('Payment ID')
            ->assertSee('450.00');

        $this->post(route('role.payments.verify.update', $role), [
            'payment_id' => 'PAY001244',
            'decision' => 'Verified',
            'remarks' => 'Gateway settlement confirmed.',
        ])->assertRedirect(route('role.payments.show', $role + ['payment' => 'PAY001244']))
            ->assertSessionHas('status', 'Payment verification updated.');

        $this->assertDatabaseHas('payments', [
            'transaction_reference' => 'PAY001244',
            'payment_status_id' => $references['paid']->id,
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $references['booking']->id,
            'status_id' => $references['confirmed_booking']->id,
        ]);

        $this->put(route('role.payments.status.update', $role), [
            'statuses' => [
                'PAY001239' => 'Failed',
            ],
        ])
            ->assertRedirect(route('role.payments.status', $role));

        $this->assertDatabaseHas('payments', [
            'transaction_reference' => 'PAY001239',
            'payment_status_id' => $references['failed']->id,
        ]);

        $this->from(route('role.payments.status', $role))
            ->put(route('role.payments.status.update', $role), [
                'statuses' => [
                    'PAY001245' => 'Refunded',
                ],
            ])
            ->assertRedirect(route('role.payments.status', $role))
            ->assertSessionHasErrors('payment_status_id');

        $this->assertDatabaseHas('payments', [
            'transaction_reference' => 'PAY001245',
            'payment_status_id' => $references['paid']->id,
        ]);

        $this->get(route('role.payments.history', $role + ['status' => 'Failed']))
            ->assertOk()
            ->assertSee('PAY001239')
            ->assertSee('Status updated')
            ->assertSee('Pending')
            ->assertSee('Failed')
            ->assertDontSee('PAY001245')
            ->assertSee(route('role.payments.export', $role + ['status' => 'Failed']), false);

        foreach (['Failed', 'failed'] as $status) {
            $failedExport = $this->get(route('role.payments.export', $role + ['status' => $status]));
            $failedExport->assertOk();
            $this->assertStringContainsString('PAY001239', $failedExport->streamedContent());
        }
    }

    public function test_status_filter_accepts_ui_labels_and_database_values(): void
    {
        $references = $this->createPaymentReferences();
        $this->createPayment($references, 'PAY-COMPLETED-1001', $references['completed'], 100);
        $this->createPayment($references, 'PAY-PENDING-1001', $references['pending'], 200);
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager());

        $this->get(route('role.payments.index', $role + ['status' => 'Completed']))
            ->assertOk()
            ->assertSee('PAY-COMPLETED-1001')
            ->assertDontSee('PAY-PENDING-1001');

        $this->get(route('role.payments.index', $role + ['status' => 'completed']))
            ->assertOk()
            ->assertSee('PAY-COMPLETED-1001')
            ->assertDontSee('PAY-PENDING-1001');

        foreach (['Completed', 'completed'] as $status) {
            $completedExport = $this->get(route('role.payments.export', $role + ['status' => $status]));
            $completedExport->assertOk();
            $this->assertStringContainsString('PAY-COMPLETED-1001', $completedExport->streamedContent());
        }

    }

    public function test_payment_date_is_displayed_in_the_configured_timezone(): void
    {
        $references = $this->createPaymentReferences();
        $payment = $this->createPayment($references, 'PAY001246', $references['paid'], 620);
        $payment->forceFill([
            'paid_at' => Carbon::parse('2026-12-12 07:13:00', 'UTC'),
        ])->save();

        $record = app(Payments::class)->adminRecord($payment->fresh());

        $this->assertSame('2026-12-12', $record['date']);
        $this->assertSame('01:43 PM', $record['time']);
    }

    public function test_manage_status_paginates_and_preserves_query_filters(): void
    {
        $references = $this->createPaymentReferences();
        for ($index = 1; $index <= 16; $index++) {
            $this->createPayment($references, 'PAY-PAGE-'.$index, $references['pending'], 100);
        }
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager());

        $this->get(route('role.payments.status', $role + ['status' => 'pending', 'page' => 2]))
            ->assertOk()
            ->assertSee('PAY-PAGE-1')
            ->assertSee('status=pending', false);
    }

    public function test_payment_currency_is_displayed_from_database_master_data(): void
    {
        $references = $this->createPaymentReferences();
        $payment = $this->createPayment(
            $references,
            'PAY-MMK-1001',
            $references['pending'],
            100,
            $references['mmk']
        );
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager());

        $this->get(route('role.payments.index', $role))
            ->assertOk()
            ->assertSee('MMK 100.00')
            ->assertDontSee('$100.00');

        $this->get(route('role.payments.show', $role + ['payment' => $payment->transaction_reference]))
            ->assertOk()
            ->assertSee('MMK 100.00');
    }

    public function test_payment_method_filter_uses_database_master_data_values(): void
    {
        $references = $this->createPaymentReferences();
        $this->createPayment($references, 'PAY-CARD-1001', $references['pending'], 100);
        $bankPayment = $this->createPayment($references, 'PAY-BANK-1001', $references['pending'], 200);
        $bankPayment->forceFill(['payment_method_id' => $references['bankMethod']->id])->save();
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager());

        $this->get(route('role.payments.index', $role))
            ->assertOk()
            ->assertSee('value="stripe-card"', false)
            ->assertSee('Stripe')
            ->assertSee('value="bank-transfer"', false)
            ->assertSee('Bank Transfer')
            ->assertSee('value="mobile-wallet"', false)
            ->assertSee('Mobile Wallet')
            ->assertDontSee('value="Visa"', false);

        $this->get(route('role.payments.index', $role + ['method' => 'bank-transfer']))
            ->assertOk()
            ->assertSee('PAY-BANK-1001')
            ->assertDontSee('PAY-CARD-1001');
    }

    public function test_stripe_payments_display_stripe_in_payment_records_and_confirmation(): void
    {
        $references = $this->createPaymentReferences();
        $payment = $this->createPayment(
            $references,
            'PAY-STRIPE-1001',
            $references['paid'],
            100
        );
        $payment->forceFill(['gateway_name' => 'stripe'])->save();
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager());

        $record = app(Payments::class)->confirmationRecord($payment->fresh());
        $this->assertSame('Stripe', $record['payment_method']);

        $this->get(route('role.payments.index', $role))
            ->assertOk()
            ->assertSee('Stripe')
            ->assertDontSee('Credit / Debit Card');

        $this->get(route('role.payments.show', $role + ['payment' => 'PAY-STRIPE-1001']))
            ->assertOk()
            ->assertSee('Stripe')
            ->assertDontSee('Credit / Debit Card');
    }

    public function test_payment_crud_operations_are_forbidden(): void
    {
        $references = $this->createPaymentReferences();
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager());

        $this->get(route('role.payments.create', $role))
            ->assertForbidden();

        $payload = $this->paymentPayload($references, 'PAY-CRUD-1001');
        $this->post(route('role.payments.store', $role), $payload)
            ->assertForbidden();
        $this->assertDatabaseMissing('payments', [
            'transaction_reference' => 'PAY-CRUD-1001',
        ]);

        $payment = $this->createPayment($references, 'PAY-CRUD-1002', $references['pending'], 100);

        $this->get(route('role.payments.edit', $role + ['id' => $payment->id]))
            ->assertForbidden();

        $payload['amount'] = '150.00';
        $this->put(route('role.payments.update', $role + ['id' => $payment->id]), $payload)
            ->assertForbidden();
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'amount' => '100.00']);

        $this->delete(route('role.payments.destroy', $role + ['id' => $payment->id]))
            ->assertForbidden();
        $this->assertDatabaseHas('payments', ['id' => $payment->id]);
    }

    public function test_unknown_payment_ids_are_reported_for_verification(): void
    {
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager())
            ->from(route('role.payments.verify', $role))
            ->post(route('role.payments.verify.update', $role), [
                'payment_id' => 'PAY999999',
                'decision' => 'Verified',
            ])
            ->assertRedirect(route('role.payments.verify', $role))
            ->assertSessionHasErrors('payment_id');
    }

    private function createPayment(
        array $references,
        string $reference,
        MasterDataItem $status,
        float $amount,
        ?MasterDataItem $currency = null
    ): Payment
    {
        return Payment::create([
            'booking_id' => $references['booking']->id,
            'payment_method_id' => $references['method']->id,
            'payment_status_id' => $status->id,
            'currency_id' => ($currency ?? $references['currency'])->id,
            'transaction_reference' => $reference,
            'gateway_name' => 'Test Gateway',
            'gateway_transaction_id' => 'GW-'.$reference,
            'amount' => $amount,
            'paid_at' => $status->key === 'paid' ? now() : null,
        ]);
    }

    private function paymentPayload(array $references, string $reference): array
    {
        return [
            'booking_id' => $references['booking']->id,
            'payment_method_id' => $references['method']->id,
            'payment_status_id' => $references['pending']->id,
            'currency_id' => $references['currency']->id,
            'transaction_reference' => $reference,
            'gateway_name' => 'Test Gateway',
            'gateway_transaction_id' => 'GW-'.$reference,
            'failure_reason' => null,
            'amount' => '100.00',
            'paid_at' => null,
        ];
    }

    private function createPaymentReferences(): array
    {
        $pending = $this->createMasterItem('payment-status', 'pending', 'Pending');
        $completed = $this->createMasterItem('payment-status', 'completed', 'Completed');
        $paid = $this->createMasterItem('payment-status', 'paid', 'Paid');
        $failed = $this->createMasterItem('payment-status', 'failed', 'Failed');
        $refunded = $this->createMasterItem('payment-status', 'refunded', 'Refunded');
        $cancelled = $this->createMasterItem('payment-status', 'cancelled', 'Cancelled');
        $method = $this->createMasterItem('payment-method', 'stripe-card', 'Credit / Debit Card');
        $bankMethod = $this->createMasterItem('payment-method', 'bank-transfer', 'Bank Transfer');
        $mobileMethod = $this->createMasterItem('payment-method', 'mobile-wallet', 'Mobile Wallet');
        $currency = $this->createMasterItem('currency', 'USD', 'US Dollar');
        $mmk = $this->createMasterItem('currency', 'MMK', 'Myanmar Kyat');
        $generalStatus = $this->createMasterItem('status', 'active', 'Active');
        $flightStatus = $this->createMasterItem('flight-status', 'scheduled', 'Scheduled');
        $bookingStatus = $this->createMasterItem('booking-status', 'pending', 'Pending');
        $confirmedBookingStatus = $this->createMasterItem('booking-status', 'confirmed', 'Confirmed');

        $airline = Airline::create([
            'status_id' => $generalStatus->id,
            'name' => 'Test Airways',
            'airline_code' => 'TST',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->id,
            'status_id' => $generalStatus->id,
            'aircraft_code' => 'TST-001',
            'model' => 'Test Aircraft',
        ]);
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $generalStatus, $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $generalStatus, $country);
        $flight = Flight::create([
            'airline_id' => $airline->id,
            'aircraft_id' => $aircraft->id,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $arrival->id,
            'status_id' => $flightStatus->id,
            'flight_number' => 'TST100',
            'departure_datetime' => '2027-01-10 10:00:00',
            'arrival_datetime' => '2027-01-10 12:00:00',
        ]);
        $customer = User::factory()->create([
            'first_name' => 'May',
            'middle_name' => null,
            'last_name' => 'Thazin',
        ]);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'flight_id' => $flight->id,
            'status_id' => $bookingStatus->id,
            'currency_id' => $currency->id,
            'booking_reference' => 'BK-PAY-1001',
            'pnr' => 'PNR-PAY-1001',
            'total_amount' => '2000.00',
            'contact_email' => $customer->email,
            'booked_at' => now(),
        ]);

        return [
            'pending' => $pending,
            'completed' => $completed,
            'paid' => $paid,
            'failed' => $failed,
            'refunded' => $refunded,
            'cancelled' => $cancelled,
            'method' => $method,
            'bankMethod' => $bankMethod,
            'mobileMethod' => $mobileMethod,
            'currency' => $currency,
            'mmk' => $mmk,
            'booking' => $booking,
            'confirmed_booking' => $confirmedBookingStatus,
        ];
    }

    private function createMasterItem(string $categoryKey, string $key, string $label): MasterDataItem
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => $categoryKey],
            ['name' => ucfirst($categoryKey), 'is_active' => true]
        );

        return MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => $key,
            'value' => $label,
            'label' => $label,
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function createAirport(string $code, string $name, MasterDataItem $status, Country $country): Airport
    {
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

    private function createPaymentManager(): User
    {
        $permission = Permission::firstOrCreate(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'payment-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
