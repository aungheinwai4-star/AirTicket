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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_records_crud_calculates_balance_and_protects_settled_transactions(): void
    {
        $user = $this->createPaymentRecordManager();
        $references = $this->createPaymentReferences();
        $booking = Booking::create([
            'user_id' => User::factory()->create()->getKey(),
            'flight_id' => $references['flight']->getKey(),
            'status_id' => $references['bookingStatus']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'booking_reference' => 'BK-PAY-1001',
            'total_amount' => '100.00',
        ]);
        $role = ['roleSlug' => 'payment-record-manager'];

        $this->actingAs($user)
            ->get(route('role.payment-records.create', $role))
            ->assertOk()
            ->assertSee('Create payment');

        $this->post(route('role.payment-records.store', $role), [
            'booking_id' => $booking->getKey(),
            'payment_method_id' => $references['paymentMethod']->getKey(),
            'payment_status_id' => $references['pendingPaymentStatus']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'transaction_reference' => 'TRX-PAY-1001',
            'amount' => '60.00',
        ])->assertRedirect()
            ->assertSessionHasNoErrors();

        $payment = Payment::query()->where('transaction_reference', 'TRX-PAY-1001')->firstOrFail();
        $this->assertNull($payment->paid_at);

        $this->put(route('role.payment-records.update', $role + ['id' => $payment->getKey()]), [
            'booking_id' => $booking->getKey(),
            'payment_method_id' => $references['paymentMethod']->getKey(),
            'payment_status_id' => $references['paidPaymentStatus']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'transaction_reference' => 'TRX-PAY-1001',
            'amount' => '60.00',
        ])->assertRedirect(route('role.payment-records.show', $role + ['id' => $payment->getKey()]))
            ->assertSessionHasNoErrors();

        $payment->refresh();
        $this->assertNotNull($payment->paid_at);

        $this->get(route('role.payment-records.show', $role + ['id' => $payment->getKey()]))
            ->assertOk()
            ->assertSee('40.00');
        $this->get(route('role.payment-records.index', $role))
            ->assertOk()
            ->assertSee('TRX-PAY-1001');

        $this->from(route('role.payment-records.create', $role))
            ->post(route('role.payment-records.store', $role), [
                'booking_id' => $booking->getKey(),
                'payment_method_id' => $references['paymentMethod']->getKey(),
                'payment_status_id' => $references['pendingPaymentStatus']->getKey(),
                'currency_id' => $references['currency']->getKey(),
                'transaction_reference' => 'TRX-PAY-OVER',
                'amount' => '40.01',
            ])->assertRedirect(route('role.payment-records.create', $role))
            ->assertSessionHasErrors('amount');

        $this->from(route('role.payment-records.edit', $role + ['id' => $payment->getKey()]))
            ->put(route('role.payment-records.update', $role + ['id' => $payment->getKey()]), [
                'booking_id' => $booking->getKey(),
                'payment_method_id' => $references['paymentMethod']->getKey(),
                'payment_status_id' => $references['paidPaymentStatus']->getKey(),
                'currency_id' => $references['currency']->getKey(),
                'transaction_reference' => 'TRX-PAY-1001',
                'amount' => '55.00',
            ])->assertRedirect(route('role.payment-records.edit', $role + ['id' => $payment->getKey()]))
            ->assertSessionHasErrors('amount');

        $this->from(route('role.payment-records.show', $role + ['id' => $payment->getKey()]))
            ->delete(route('role.payment-records.destroy', $role + ['id' => $payment->getKey()]))
            ->assertRedirect(route('role.payment-records.show', $role + ['id' => $payment->getKey()]))
            ->assertSessionHasErrors('payment');

        $this->put(route('role.payment-records.update', $role + ['id' => $payment->getKey()]), [
            'booking_id' => $booking->getKey(),
            'payment_method_id' => $references['paymentMethod']->getKey(),
            'payment_status_id' => $references['refundedPaymentStatus']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'transaction_reference' => 'TRX-PAY-1001',
            'amount' => '60.00',
        ])->assertRedirect(route('role.payment-records.show', $role + ['id' => $payment->getKey()]))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            $references['refundedPaymentStatus']->getKey(),
            $payment->fresh()->payment_status_id
        );

        $this->post(route('role.payment-records.store', $role), [
            'booking_id' => $booking->getKey(),
            'payment_method_id' => $references['paymentMethod']->getKey(),
            'payment_status_id' => $references['failedPaymentStatus']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'transaction_reference' => 'TRX-PAY-1002',
            'amount' => '40.00',
        ])->assertRedirect()
            ->assertSessionHasNoErrors();

        $failedPayment = Payment::query()->where('transaction_reference', 'TRX-PAY-1002')->firstOrFail();
        $this->delete(route('role.payment-records.destroy', $role + ['id' => $failedPayment->getKey()]))
            ->assertRedirect(route('role.payment-records.index'));
        $this->assertDatabaseMissing('payments', ['id' => $failedPayment->getKey()]);
    }

    public function test_payment_records_require_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'payment-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.payment-records.index', ['roleSlug' => 'payment-reader']))
            ->assertForbidden();
    }

    private function createPaymentRecordManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'payment-record-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createPaymentReferences(): array
    {
        $paymentStatuses = $this->createCategory('payment-status', [
            ['pending', 'Pending'],
            ['paid', 'Paid'],
            ['refunded', 'Refunded'],
            ['failed', 'Failed'],
        ]);
        $bookingStatus = $this->createCategory('booking-status', [
            ['confirmed', 'Confirmed'],
        ])[0];
        $currency = $this->createCategory('currency', [
            ['USD', 'US Dollar'],
            ['EUR', 'Euro'],
        ])[0];
        $paymentMethod = $this->createCategory('payment-method', [
            ['stripe-card', 'Stripe Card'],
        ])[0];
        $generalStatus = $this->createCategory('status', [
            ['active', 'Active'],
        ])[0];
        $flightStatus = $this->createCategory('flight-status', [
            ['scheduled', 'Scheduled'],
        ])[0];

        $airline = Airline::create([
            'status_id' => $generalStatus->getKey(),
            'name' => 'Payment Test Airways',
            'airline_code' => 'PAY',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->getKey(),
            'status_id' => $generalStatus->getKey(),
            'aircraft_code' => 'PAY-001',
            'model' => 'Payment Test Aircraft',
        ]);
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $generalStatus, $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $generalStatus, $country);
        $flight = Flight::create([
            'airline_id' => $airline->getKey(),
            'aircraft_id' => $aircraft->getKey(),
            'departure_airport_id' => $departure->getKey(),
            'arrival_airport_id' => $arrival->getKey(),
            'status_id' => $flightStatus->getKey(),
            'flight_number' => 'PAY100',
            'departure_datetime' => '2027-01-10 10:00:00',
            'arrival_datetime' => '2027-01-10 12:00:00',
        ]);

        return [
            'bookingStatus' => $bookingStatus,
            'currency' => $currency,
            'paymentMethod' => $paymentMethod,
            'pendingPaymentStatus' => $paymentStatuses[0],
            'paidPaymentStatus' => $paymentStatuses[1],
            'refundedPaymentStatus' => $paymentStatuses[2],
            'failedPaymentStatus' => $paymentStatuses[3],
            'flight' => $flight,
        ];
    }

    private function createCategory(string $key, array $items): array
    {
        $category = MasterDataCategory::create([
            'key' => $key,
            'name' => ucfirst($key),
            'is_active' => true,
        ]);

        return array_map(
            fn (array $item, int $index): MasterDataItem => MasterDataItem::create([
                'master_data_category_id' => $category->getKey(),
                'key' => $item[0],
                'value' => $item[1],
                'label' => $item[1],
                'sort_order' => $index + 1,
                'is_active' => true,
            ]),
            $items,
            array_keys($items)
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
            'country_id' => $country->getKey(),
            'address_line_1' => 'Airport Road',
            'is_default' => false,
        ]);

        return Airport::create([
            'status_id' => $status->getKey(),
            'address_id' => $address->getKey(),
            'airport_code' => $code,
            'name' => $name,
            'timezone' => 'Asia/Yangon',
        ]);
    }
}
