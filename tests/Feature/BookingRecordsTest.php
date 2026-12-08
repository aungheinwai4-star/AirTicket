<?php

namespace Tests\Feature;

use App\Models\AddOn;
use App\Models\Address;
use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\BookingAddOn;
use App\Models\BookingPassenger;
use App\Models\BookingSeat;
use App\Models\Country;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_records_crud_calculates_amount_and_tracks_cancellation(): void
    {
        $user = $this->createBookingManager();
        $references = $this->createBookingReferences();
        $role = ['roleSlug' => 'booking-manager'];

        $this->actingAs($user)
            ->get(route('role.booking-records.create', $role))
            ->assertOk()
            ->assertSee('Create booking');

        $this->post(route('role.booking-records.store', $role), [
            'user_id' => $references['customer']->getKey(),
            'flight_id' => $references['flight']->getKey(),
            'status_id' => $references['pending']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'booking_reference' => 'BK-TEST-1001',
            'pnr' => 'PNR1001',
        ])->assertRedirect()
            ->assertSessionHasNoErrors();

        $booking = Booking::query()->where('booking_reference', 'BK-TEST-1001')->firstOrFail();
        $this->assertSame('0.00', $booking->total_amount);
        $this->assertNotNull($booking->booked_at);

        $passenger = BookingPassenger::create([
            'booking_id' => $booking->getKey(),
            'first_name' => 'Test',
            'last_name' => 'Passenger',
        ]);
        $aircraftSeat = AircraftSeat::create([
            'aircraft_id' => $references['aircraft']->getKey(),
            'seat_class_id' => $references['seatClass']->getKey(),
            'seat_number' => '1A',
        ]);
        $flightSeat = FlightSeat::create([
            'flight_id' => $references['flight']->getKey(),
            'aircraft_seat_id' => $aircraftSeat->getKey(),
            'status_id' => $references['seatStatus']->getKey(),
        ]);
        $fare = Fare::create([
            'flight_id' => $references['flight']->getKey(),
            'seat_class_id' => $references['seatClass']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '0.25',
            'total_fare' => '110.25',
        ]);
        BookingSeat::create([
            'booking_passenger_id' => $passenger->getKey(),
            'flight_seat_id' => $flightSeat->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '0.25',
            'seat_price' => '110.25',
        ]);
        $addOn = AddOn::create([
            'add_on_type_id' => $references['addOnType']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'status_id' => $references['activeStatus']->getKey(),
            'name' => 'Extra baggage',
            'code' => 'TEST-BAG-01',
            'price' => '5.00',
        ]);
        BookingAddOn::create([
            'booking_passenger_id' => $passenger->getKey(),
            'add_on_id' => $addOn->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'status_id' => $references['activeStatus']->getKey(),
            'quantity' => 2,
            'unit_price' => '5.00',
            'total_price' => '10.00',
        ]);

        $this->put(route('role.booking-records.update', $role + ['id' => $booking->getKey()]), [
            'user_id' => $references['customer']->getKey(),
            'flight_id' => $references['flight']->getKey(),
            'status_id' => $references['cancelled']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'booking_reference' => 'BK-TEST-1001',
            'pnr' => 'PNR1001',
        ])->assertRedirect(route('role.booking-records.show', $role + ['id' => $booking->getKey()]))
            ->assertSessionHasNoErrors();

        $this->assertSame('120.25', $booking->fresh()->total_amount);
        $this->assertNotNull($booking->fresh()->cancelled_at);

        $this->get(route('role.booking-records.index', $role))
            ->assertOk()
            ->assertSee('BK-TEST-1001')
            ->assertSee('120.25');
        $this->get(route('role.booking-records.show', $role + ['id' => $booking->getKey()]))
            ->assertOk()
            ->assertSee('Booking details')
            ->assertSee('Passengers')
            ->assertSee('1');
        $this->get(route('role.booking-records.edit', $role + ['id' => $booking->getKey()]))
            ->assertOk()
            ->assertSee('Edit booking');

        $this->from(route('role.booking-records.show', $role + ['id' => $booking->getKey()]))
            ->delete(route('role.booking-records.destroy', $role + ['id' => $booking->getKey()]))
            ->assertRedirect(route('role.booking-records.show', $role + ['id' => $booking->getKey()]))
            ->assertSessionHasErrors('booking');

        $this->post(route('role.booking-records.store', $role), [
            'user_id' => $references['customer']->getKey(),
            'flight_id' => $references['flight']->getKey(),
            'status_id' => $references['pending']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'booking_reference' => 'BK-TEST-1002',
        ])->assertRedirect();
        $emptyBooking = Booking::query()->where('booking_reference', 'BK-TEST-1002')->firstOrFail();

        $this->delete(route('role.booking-records.destroy', $role + ['id' => $emptyBooking->getKey()]))
            ->assertRedirect(route('role.booking-records.index'));
        $this->assertDatabaseMissing('bookings', ['id' => $emptyBooking->getKey()]);
    }

    public function test_booking_record_routes_require_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'booking-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.booking-records.index', ['roleSlug' => 'booking-reader']))
            ->assertForbidden();
    }

    private function createBookingManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'booking-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createBookingReferences(): array
    {
        $bookingStatus = $this->createCategory('booking-status', [
            ['pending', 'Pending'],
            ['cancelled', 'Cancelled'],
        ]);
        $currencyCategory = $this->createCategory('currency', [
            ['USD', 'US Dollar'],
        ]);
        $generalStatus = $this->createCategory('status', [
            ['active', 'Active'],
        ]);
        $flightStatus = $this->createCategory('flight-status', [
            ['scheduled', 'Scheduled'],
        ]);
        $seatStatus = $this->createCategory('flight-seat-status', [
            ['booked', 'Booked'],
        ]);
        $seatClass = $this->createCategory('seat-class', [
            ['economy', 'Economy'],
        ]);
        $addOnType = $this->createCategory('add-on-type', [
            ['extra-baggage', 'Extra Baggage'],
        ]);

        $airline = Airline::create([
            'status_id' => $generalStatus[0]->getKey(),
            'name' => 'Test Airways',
            'airline_code' => 'TST',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->getKey(),
            'status_id' => $generalStatus[0]->getKey(),
            'aircraft_code' => 'TST-001',
            'model' => 'Test Aircraft',
        ]);
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $generalStatus[0], $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $generalStatus[0], $country);
        $flight = Flight::create([
            'airline_id' => $airline->getKey(),
            'aircraft_id' => $aircraft->getKey(),
            'departure_airport_id' => $departure->getKey(),
            'arrival_airport_id' => $arrival->getKey(),
            'status_id' => $flightStatus[0]->getKey(),
            'flight_number' => 'TST100',
            'departure_datetime' => '2027-01-10 10:00:00',
            'arrival_datetime' => '2027-01-10 12:00:00',
        ]);

        return [
            'customer' => User::factory()->create(),
            'flight' => $flight,
            'aircraft' => $aircraft,
            'pending' => $bookingStatus[0],
            'cancelled' => $bookingStatus[1],
            'currency' => $currencyCategory[0],
            'activeStatus' => $generalStatus[0],
            'seatStatus' => $seatStatus[0],
            'seatClass' => $seatClass[0],
            'addOnType' => $addOnType[0],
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
