<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\BookingPassenger;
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

class BookingSeatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_seat_crud_calculates_fare_and_refreshes_booking_total(): void
    {
        $user = $this->createBookingManager();
        $references = $this->createBookingReferences();
        $role = ['roleSlug' => 'booking-manager'];

        $this->actingAs($user)
            ->get(route('role.booking-seats.create', $role))
            ->assertOk()
            ->assertSee('Assign booking seat');

        $payload = [
            'booking_passenger_id' => $references['passenger']->getKey(),
            'flight_seat_id' => $references['flightSeat']->getKey(),
            'fare_id' => $references['fare']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'base_fare' => '1.00',
            'tax_amount' => '1.00',
            'service_fee' => '1.00',
            'seat_price' => '3.00',
        ];

        $this->post(route('role.booking-seats.store', $role), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $bookingSeat = \App\Models\BookingSeat::query()->firstOrFail();
        $this->assertSame('100.00', $bookingSeat->base_fare);
        $this->assertSame('10.00', $bookingSeat->tax_amount);
        $this->assertSame('0.25', $bookingSeat->service_fee);
        $this->assertSame('110.25', $bookingSeat->seat_price);
        $this->assertSame('110.25', $references['booking']->fresh()->total_amount);
        $this->assertSame($references['booked']->getKey(), $references['flightSeat']->fresh()->status_id);

        $this->get(route('role.booking-seats.index', $role).'?search=BK-SEAT-1001')
            ->assertOk()
            ->assertSee('Seat Passenger')
            ->assertSee('110.25');
        $this->get(route('role.booking-seats.show', $role + ['id' => $bookingSeat->getKey()]))
            ->assertOk()
            ->assertSee('Seat Passenger')
            ->assertSee('110.25');

        $this->put(route('role.booking-seats.update', $role + ['id' => $bookingSeat->getKey()]), $payload)
            ->assertRedirect(route('role.booking-seats.show', $role + ['id' => $bookingSeat->getKey()]))
            ->assertSessionHasNoErrors();
        $this->assertSame('110.25', $bookingSeat->fresh()->seat_price);

        $this->delete(route('role.booking-seats.destroy', $role + ['id' => $bookingSeat->getKey()]))
            ->assertRedirect(route('role.booking-seats.index', $role));
        $this->assertDatabaseMissing('booking_seats', ['id' => $bookingSeat->getKey()]);
        $this->assertSame('0.00', $references['booking']->fresh()->total_amount);
        $this->assertSame($references['available']->getKey(), $references['flightSeat']->fresh()->status_id);
    }

    public function test_booking_seat_routes_require_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'booking-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.booking-seats.index', ['roleSlug' => 'booking-reader']))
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
        $active = $this->createCategory('status', [['active', 'Active']])[0];
        $bookingStatus = $this->createCategory('booking-status', [['pending', 'Pending']])[0];
        $flightStatus = $this->createCategory('flight-status', [['scheduled', 'Scheduled']])[0];
        $seatStatuses = $this->createCategory('flight-seat-status', [
            ['available', 'Available'],
            ['booked', 'Booked'],
        ]);
        $seatClass = $this->createCategory('seat-class', [['economy', 'Economy']])[0];
        $currency = $this->createCategory('currency', [['USD', 'US Dollar']])[0];

        $airline = Airline::create([
            'status_id' => $active->getKey(),
            'name' => 'Test Airways',
            'airline_code' => 'TST',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->getKey(),
            'status_id' => $active->getKey(),
            'aircraft_code' => 'TST-001',
            'model' => 'Test Aircraft',
        ]);
        $aircraftSeat = AircraftSeat::create([
            'aircraft_id' => $aircraft->getKey(),
            'seat_class_id' => $seatClass->getKey(),
            'seat_number' => '12A',
        ]);
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $active, $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $active, $country);
        $flight = Flight::create([
            'airline_id' => $airline->getKey(),
            'aircraft_id' => $aircraft->getKey(),
            'departure_airport_id' => $departure->getKey(),
            'arrival_airport_id' => $arrival->getKey(),
            'status_id' => $flightStatus->getKey(),
            'flight_number' => 'TST100',
            'departure_datetime' => '2027-01-10 10:00:00',
            'arrival_datetime' => '2027-01-10 12:00:00',
        ]);
        $booking = Booking::create([
            'user_id' => User::factory()->create()->getKey(),
            'flight_id' => $flight->getKey(),
            'status_id' => $bookingStatus->getKey(),
            'currency_id' => $currency->getKey(),
            'booking_reference' => 'BK-SEAT-1001',
            'pnr' => 'PNRSEAT1001',
            'total_amount' => '0.00',
        ]);
        $passenger = BookingPassenger::create([
            'booking_id' => $booking->getKey(),
            'first_name' => 'Seat',
            'last_name' => 'Passenger',
        ]);
        $flightSeat = FlightSeat::create([
            'flight_id' => $flight->getKey(),
            'aircraft_seat_id' => $aircraftSeat->getKey(),
            'status_id' => $seatStatuses[0]->getKey(),
        ]);
        $fare = Fare::create([
            'flight_id' => $flight->getKey(),
            'seat_class_id' => $seatClass->getKey(),
            'currency_id' => $currency->getKey(),
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '0.25',
            'total_fare' => '110.25',
            'is_active' => true,
        ]);

        return [
            'booking' => $booking,
            'passenger' => $passenger,
            'flightSeat' => $flightSeat,
            'fare' => $fare,
            'currency' => $currency,
            'available' => $seatStatuses[0],
            'booked' => $seatStatuses[1],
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
