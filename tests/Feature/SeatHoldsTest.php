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
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SeatHold;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatHoldsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seat_hold_list_renders_expiration_data_for_live_countdown(): void
    {
        $manager = $this->createSeatManager();
        $flightSeat = $this->createAvailableFlightSeat();
        $seatHold = SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => $manager->getKey(),
            'expires_at' => now()->addMinutes(2),
        ]);

        $this->actingAs($manager)
            ->get(route('role.seats.holds.index', ['roleSlug' => 'seat-manager']).'?status=active')
            ->assertOk()
            ->assertSee('data-admin-seat-hold-countdown', false)
            ->assertSee('data-expires-at="'.($seatHold->expires_at->getTimestamp() * 1000).'"', false)
            ->assertSee('data-admin-seat-hold-time', false)
            ->assertSee('Active')
            ->assertSee('remaining')
            ->assertDontSee('Edit seat hold')
            ->assertDontSee('Release seat hold');
    }

    public function test_seat_holds_crud_calculates_active_state_and_remaining_time(): void
    {
        $manager = $this->createSeatManager();
        $customer = User::factory()->create();
        $flightSeat = $this->createAvailableFlightSeat();
        $role = ['roleSlug' => 'seat-manager'];
        $expiresAt = now()->addMinutes(20)->format('Y-m-d H:i:s');

        $this->actingAs($manager)
            ->get(route('role.seats.holds.create', $role))
            ->assertOk()
            ->assertSee('Create seat hold');

        $payload = [
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => $customer->getKey(),
            'expires_at' => $expiresAt,
        ];

        $this->post(route('role.seats.holds.store', $role), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $seatHold = SeatHold::query()->firstOrFail();
        $this->get(route('role.seats.holds.index', $role).'?status=active')
            ->assertOk()
            ->assertSee('Active')
            ->assertSee('data-admin-seat-hold-countdown', false)
            ->assertSee('data-admin-seat-hold-time', false)
            ->assertSee('remaining')
            ->assertSee($customer->email);
        $this->withoutExceptionHandling();
        $this->get(route('role.seats.holds.show', $role + ['id' => $seatHold->getKey()]))
            ->assertOk()
            ->assertSee('Active')
            ->assertSee('data-admin-seat-hold-countdown', false)
            ->assertSee('data-admin-seat-hold-time', false)
            ->assertSee('remaining')
            ->assertSee($flightSeat->flight->flight_number);

        $payload['expires_at'] = now()->addMinutes(30)->format('Y-m-d H:i:s');
        $this->put(route('role.seats.holds.update', $role + ['id' => $seatHold->getKey()]), $payload)
            ->assertRedirect(route('role.seats.holds.show', $role + ['id' => $seatHold->getKey()]))
            ->assertSessionHasNoErrors();

        $this->assertTrue($seatHold->fresh()->expires_at->isFuture());
        $this->delete(route('role.seats.holds.destroy', $role + ['id' => $seatHold->getKey()]))
            ->assertRedirect(route('role.seats.holds.index', $role));
        $this->assertDatabaseMissing('seat_holds', ['id' => $seatHold->getKey()]);
    }

    public function test_seat_hold_routes_require_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'seat-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.seats.holds.index', ['roleSlug' => 'seat-reader']))
            ->assertForbidden();
    }

    public function test_guest_booking_passenger_can_view_and_edit_a_seat_hold_without_a_user_account(): void
    {
        $manager = $this->createSeatManager();
        $flightSeat = $this->createAvailableFlightSeat();
        $bookingStatus = $this->createCategory('booking-status', [['pending', 'Pending']])[0];
        $currency = $this->createCategory('currency', [['usd', 'US Dollar']])[0];
        $booking = Booking::create([
            'user_id' => null,
            'flight_id' => $flightSeat->flight_id,
            'status_id' => $bookingStatus->getKey(),
            'currency_id' => $currency->getKey(),
            'booking_reference' => 'GUEST-SEAT-HOLD-001',
            'contact_email' => 'guest@example.test',
        ]);
        $passenger = BookingPassenger::create([
            'booking_id' => $booking->getKey(),
            'first_name' => 'Guest',
            'last_name' => 'Passenger',
            'email' => 'guest.passenger@example.test',
            'phone' => '+959123456789',
        ]);
        $seatHold = SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => null,
            'booking_passenger_id' => $passenger->getKey(),
            'expires_at' => now()->addMinutes(20),
        ]);
        $role = ['roleSlug' => 'seat-manager'];

        $this->actingAs($manager)
            ->get(route('role.seats.holds.index', $role))
            ->assertOk()
            ->assertSee('Guest Passenger')
            ->assertSee('guest.passenger@example.test')
            ->assertSee('+959123456789');

        $this->get(route('role.seats.holds.show', $role + ['id' => $seatHold->getKey()]))
            ->assertOk()
            ->assertSee('Guest Passenger')
            ->assertSee('guest.passenger@example.test')
            ->assertSee('+959123456789');

        $this->get(route('role.seats.holds.edit', $role + ['id' => $seatHold->getKey()]))
            ->assertOk()
            ->assertSee('Guest Passenger')
            ->assertSee('guest.passenger@example.test')
            ->assertSee('+959123456789')
            ->assertSee('name="flight_seat_id"', false)
            ->assertDontSee('name="user_id"', false);

        $newExpiry = now()->addMinutes(35)->format('Y-m-d H:i:s');
        $this->put(route('role.seats.holds.update', $role + ['id' => $seatHold->getKey()]), [
            'flight_seat_id' => $flightSeat->getKey(),
            'expires_at' => $newExpiry,
        ])
            ->assertRedirect(route('role.seats.holds.show', $role + ['id' => $seatHold->getKey()]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('seat_holds', [
            'id' => $seatHold->getKey(),
            'user_id' => null,
            'booking_passenger_id' => $passenger->getKey(),
            'flight_seat_id' => $flightSeat->getKey(),
            'expires_at' => $newExpiry,
        ]);
    }

    private function createSeatManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'seat-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createAvailableFlightSeat(): FlightSeat
    {
        $active = $this->createCategory('status', [['active', 'Active']])[0];
        $flightStatus = $this->createCategory('flight-status', [['scheduled', 'Scheduled']])[0];
        $seatStatus = $this->createCategory('flight-seat-status', [['available', 'Available']])[0];
        $seatClass = $this->createCategory('seat-class', [['economy', 'Economy']])[0];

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

        return FlightSeat::create([
            'flight_id' => $flight->getKey(),
            'aircraft_seat_id' => $aircraftSeat->getKey(),
            'status_id' => $seatStatus->getKey(),
        ]);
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
