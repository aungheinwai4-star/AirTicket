<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Country;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\SeatHold;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlightSeatManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_flight_seats_can_be_created_updated_viewed_and_deleted(): void
    {
        $user = $this->createFlightSeatManager();
        $references = $this->createFlightSeatReferences();
        $this->actingAs($user);
        $role = ['roleSlug' => 'flight-seat-manager'];

        $this->get(route('role.seats.flight-seats.create', $role))
            ->assertOk()
            ->assertSee('Assign flight seats')
            ->assertSee('name="aircraft_seat_id"', false);

        $this->post(route('role.seats.flight-seats.store', $role), [
            'flight_id' => $references['flight']->id,
            'aircraft_seat_id' => $references['aircraftSeat']->id,
            'status_id' => $references['blocked']->id,
        ])
            ->assertRedirect(route('role.seats.flight-seats.index', $role))
            ->assertSessionHasNoErrors();

        $flightSeat = FlightSeat::query()->firstOrFail();
        $this->assertSame($references['available']->id, $flightSeat->status_id);

        $this->get(route('role.seats.flight-seats.show', $role + ['flightSeat' => $flightSeat->id]))
            ->assertOk()
            ->assertSee('Flight seat details')
            ->assertSee('AB123')
            ->assertSee('12A');

        $this->put(route('role.seats.flight-seats.update', $role + ['flightSeat' => $flightSeat->id]), [
            'flight_id' => $references['flight']->id,
            'aircraft_seat_id' => $references['aircraftSeat']->id,
            'status_id' => $references['blocked']->id,
        ])
            ->assertRedirect(route('role.seats.flight-seats.index', $role))
            ->assertSessionHasNoErrors();

        $this->get(route('role.seats.flight-seats.index', $role))
            ->assertOk()
            ->assertSee('Flight Seat Inventory')
            ->assertSee('AB123')
            ->assertSee('Blocked');

        $this->delete(route('role.seats.flight-seats.destroy', $role + ['flightSeat' => $flightSeat->id]))
            ->assertRedirect(route('role.seats.flight-seats.index', $role))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('flight_seats', ['id' => $flightSeat->id]);
    }

    public function test_flight_seat_service_rejects_a_seat_from_another_aircraft(): void
    {
        $user = $this->createFlightSeatManager();
        $references = $this->createFlightSeatReferences();
        $otherAircraft = Aircraft::create([
            'airline_id' => $references['airline']->id,
            'status_id' => $references['generalStatus']->id,
            'aircraft_code' => 'XY-5678',
            'model' => 'Boeing 737-900',
        ]);
        $otherSeat = AircraftSeat::create([
            'aircraft_id' => $otherAircraft->id,
            'seat_class_id' => $references['seatClass']->id,
            'seat_number' => '12A',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('role.seats.flight-seats.store', ['roleSlug' => 'flight-seat-manager']), [
                'flight_id' => $references['flight']->id,
                'aircraft_seat_id' => $otherSeat->id,
                'status_id' => $references['available']->id,
            ])
            ->assertSessionHasErrors('aircraft_seat_id');

        $this->assertDatabaseCount('flight_seats', 0);
    }

    public function test_flight_seats_with_hold_records_cannot_be_changed_or_deleted(): void
    {
        $user = $this->createFlightSeatManager();
        $references = $this->createFlightSeatReferences();
        $role = ['roleSlug' => 'flight-seat-manager'];
        $this->actingAs($user);

        $this->post(route('role.seats.flight-seats.store', $role), [
            'flight_id' => $references['flight']->id,
            'aircraft_seat_id' => $references['aircraftSeat']->id,
            'status_id' => $references['available']->id,
        ])->assertSessionHasNoErrors();

        $flightSeat = FlightSeat::query()->firstOrFail();
        SeatHold::create([
            'flight_seat_id' => $flightSeat->id,
            'user_id' => $user->id,
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->put(route('role.seats.flight-seats.update', $role + ['flightSeat' => $flightSeat->id]), [
            'flight_id' => $references['flight']->id,
            'aircraft_seat_id' => $references['aircraftSeat']->id,
            'status_id' => $references['blocked']->id,
        ])->assertSessionHasErrors('status_id');

        $this->delete(route('role.seats.flight-seats.destroy', $role + ['flightSeat' => $flightSeat->id]))
            ->assertSessionHasErrors('flight_seat');

        $this->assertDatabaseHas('flight_seats', ['id' => $flightSeat->id]);
    }

    public function test_flight_seat_routes_require_the_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'flight-seat-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.seats.flight-seats.index', ['roleSlug' => 'flight-seat-reader']))
            ->assertForbidden();
    }

    private function createFlightSeatManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'flight-seat-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createFlightSeatReferences(): array
    {
        $generalStatus = $this->createMasterDataItem('status', 'active', 'Active');
        $flightStatus = $this->createMasterDataItem('flight-status', 'scheduled', 'Scheduled');
        $available = $this->createMasterDataItem('flight-seat-status', 'available', 'Available');
        $blocked = $this->createMasterDataItem('flight-seat-status', 'blocked', 'Blocked');
        $seatClass = $this->createMasterDataItem('seat-class', 'economy', 'Economy');
        $airline = Airline::create([
            'status_id' => $generalStatus->id,
            'name' => 'Example Airways',
            'airline_code' => 'EXA',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->id,
            'status_id' => $generalStatus->id,
            'aircraft_code' => 'EX-001',
            'model' => 'Example Jet',
        ]);
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $generalStatus, $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $generalStatus, $country);
        $flight = Flight::create([
            'airline_id' => $airline->id,
            'aircraft_id' => $aircraft->id,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $arrival->id,
            'status_id' => $flightStatus->id,
            'flight_number' => 'AB123',
            'departure_datetime' => '2026-12-20 10:00:00',
            'arrival_datetime' => '2026-12-20 12:00:00',
        ]);
        $aircraftSeat = AircraftSeat::create([
            'aircraft_id' => $aircraft->id,
            'seat_class_id' => $seatClass->id,
            'seat_number' => '12A',
            'row_number' => 12,
            'seat_column' => 'A',
            'is_active' => true,
        ]);

        return compact('generalStatus', 'available', 'blocked', 'seatClass', 'airline', 'aircraft', 'flight', 'aircraftSeat');
    }

    private function createMasterDataItem(string $categoryKey, string $key, string $value): MasterDataItem
    {
        $category = MasterDataCategory::create([
            'key' => $categoryKey,
            'name' => $value,
            'is_active' => true,
        ]);

        return MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => $key,
            'value' => $value,
            'label' => $value,
            'is_active' => true,
        ]);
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
}
