<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Country;
use App\Models\Flight;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FlightManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_flights_can_be_created_updated_viewed_and_deleted(): void
    {
        $user = $this->createFlightManager();
        $references = $this->createFlightReferences();
        $this->actingAs($user);

        $this->get(route('role.flights.create', ['roleSlug' => 'flight-manager']))
            ->assertOk()
            ->assertSee('Create flight')
            ->assertSee('name="flight_number"', false)
            ->assertSee('name="has_return_flight"', false)
            ->assertSee('name="departure_datetime"', false);

        $this->post(route('role.flights.store', ['roleSlug' => 'flight-manager']), [
            'airline_id' => $references['airline']->id,
            'aircraft_id' => $references['aircraft']->id,
            'departure_airport_id' => $references['departure']->id,
            'arrival_airport_id' => $references['arrival']->id,
            'status_id' => $references['flightStatus']->id,
            'flight_number' => 'AB123',
            'departure_datetime' => '2026-12-10T10:30',
            'arrival_datetime' => '2026-12-10T12:45',
        ])
            ->assertRedirect(route('role.flights.index', ['roleSlug' => 'flight-manager']))
            ->assertSessionHasNoErrors();

        $flight = Flight::query()->where('flight_number', 'AB123')->firstOrFail();

        $this->get(route('role.flights.edit', [
            'roleSlug' => 'flight-manager',
            'id' => $flight->id,
        ]))
            ->assertOk()
            ->assertSee('Edit flight')
            ->assertSee('AB123');

        $this->get(route('role.flights.index', ['roleSlug' => 'flight-manager']))
            ->assertOk()
            ->assertSee('Flight schedule')
            ->assertSee('AB123')
            ->assertSee('2h 15m');

        $this->get(route('role.flights.show', [
            'roleSlug' => 'flight-manager',
            'id' => $flight->id,
        ]))
            ->assertOk()
            ->assertSee('Flight details')
            ->assertSee('AB123')
            ->assertSee('Scheduled')
            ->assertSee('Myanmar Airways International')
            ->assertSee('MAI')
            ->assertSee('Boeing 737-800')
            ->assertSee('XY-1234')
            ->assertSee('RGN')
            ->assertSee('NYT')
            ->assertSee('2026-12-10 10:30')
            ->assertSee('2026-12-10 12:45')
            ->assertSee('2h 15m')
            ->assertSee('Yangon International Airport')
            ->assertSee('Naypyidaw Airport');

        $this->put(route('role.flights.update', [
            'roleSlug' => 'flight-manager',
            'id' => $flight->id,
        ]), [
            'airline_id' => $references['airline']->id,
            'aircraft_id' => $references['aircraft']->id,
            'departure_airport_id' => $references['departure']->id,
            'arrival_airport_id' => $references['arrival']->id,
            'status_id' => $references['flightStatus']->id,
            'flight_number' => 'AB124',
            'departure_datetime' => '2026-12-10T10:30',
            'arrival_datetime' => '2026-12-10T13:00',
        ])
            ->assertRedirect(route('role.flights.index', ['roleSlug' => 'flight-manager']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('flights', [
            'id' => $flight->id,
            'flight_number' => 'AB124',
        ]);

        $this->delete(route('role.flights.destroy', [
            'roleSlug' => 'flight-manager',
            'id' => $flight->id,
        ]))
            ->assertRedirect(route('role.flights.index', ['roleSlug' => 'flight-manager']))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('flights', ['id' => $flight->id]);
    }

    public function test_flight_schedule_is_sorted_by_creation_date_descending(): void
    {
        $user = $this->createFlightManager();
        $references = $this->createFlightReferences();
        $this->actingAs($user);

        $older = Flight::create([
            'airline_id' => $references['airline']->id,
            'aircraft_id' => $references['aircraft']->id,
            'departure_airport_id' => $references['departure']->id,
            'arrival_airport_id' => $references['arrival']->id,
            'status_id' => $references['flightStatus']->id,
            'flight_number' => 'OLD123',
            'departure_datetime' => '2026-12-10T10:30',
            'arrival_datetime' => '2026-12-10T12:45',
        ]);
        $newer = Flight::create([
            'airline_id' => $references['airline']->id,
            'aircraft_id' => $references['aircraft']->id,
            'departure_airport_id' => $references['departure']->id,
            'arrival_airport_id' => $references['arrival']->id,
            'status_id' => $references['flightStatus']->id,
            'flight_number' => 'NEW123',
            'departure_datetime' => '2026-12-11T10:30',
            'arrival_datetime' => '2026-12-11T12:45',
        ]);

        DB::table('flights')->where('id', $older->id)->update(['created_at' => '2026-12-10 10:00:00']);
        DB::table('flights')->where('id', $newer->id)->update(['created_at' => '2026-12-11 10:00:00']);

        $this->get(route('role.flights.index', ['roleSlug' => 'flight-manager']))
            ->assertOk()
            ->assertSeeInOrder(['NEW123', 'OLD123']);
    }

    public function test_round_trip_creation_saves_a_reverse_route_flight(): void
    {
        $user = $this->createFlightManager();
        $references = $this->createFlightReferences();

        $this->actingAs($user)
            ->post(route('role.flights.store', ['roleSlug' => 'flight-manager']), [
                'airline_id' => $references['airline']->id,
                'aircraft_id' => $references['aircraft']->id,
                'departure_airport_id' => $references['departure']->id,
                'arrival_airport_id' => $references['arrival']->id,
                'status_id' => $references['flightStatus']->id,
                'flight_number' => 'AB123',
                'departure_datetime' => '2026-12-10T10:30',
                'arrival_datetime' => '2026-12-10T12:45',
                'has_return_flight' => '1',
                'return_flight_number' => 'AB124',
                'return_aircraft_id' => $references['aircraft']->id,
                'return_status_id' => $references['flightStatus']->id,
                'return_departure_datetime' => '2026-12-10T18:00',
                'return_arrival_datetime' => '2026-12-10T20:15',
            ])
            ->assertRedirect(route('role.flights.index', ['roleSlug' => 'flight-manager']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Round-trip flights created successfully.');

        $outbound = Flight::query()->where('flight_number', 'AB123')->firstOrFail();
        $return = Flight::query()->where('flight_number', 'AB124')->firstOrFail();

        $this->assertSame($references['departure']->id, $outbound->departure_airport_id);
        $this->assertSame($references['arrival']->id, $outbound->arrival_airport_id);
        $this->assertSame($references['arrival']->id, $return->departure_airport_id);
        $this->assertSame($references['departure']->id, $return->arrival_airport_id);
        $this->assertSame('2026-12-10 18:00:00', $return->departure_datetime->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-10 20:15:00', $return->arrival_datetime->format('Y-m-d H:i:s'));
        $this->assertSame(2, Flight::query()->count());
    }

    public function test_return_flight_must_depart_after_outbound_arrival(): void
    {
        $user = $this->createFlightManager();
        $references = $this->createFlightReferences();

        $this->actingAs($user)
            ->post(route('role.flights.store', ['roleSlug' => 'flight-manager']), [
                'airline_id' => $references['airline']->id,
                'aircraft_id' => $references['aircraft']->id,
                'departure_airport_id' => $references['departure']->id,
                'arrival_airport_id' => $references['arrival']->id,
                'status_id' => $references['flightStatus']->id,
                'flight_number' => 'AB123',
                'departure_datetime' => '2026-12-10T10:30',
                'arrival_datetime' => '2026-12-10T12:45',
                'has_return_flight' => '1',
                'return_flight_number' => 'AB124',
                'return_aircraft_id' => $references['aircraft']->id,
                'return_status_id' => $references['flightStatus']->id,
                'return_departure_datetime' => '2026-12-10T12:30',
                'return_arrival_datetime' => '2026-12-10T14:00',
            ])
            ->assertSessionHasErrors('return_departure_datetime');

        $this->assertDatabaseMissing('flights', ['flight_number' => 'AB123']);
    }

    public function test_flight_service_rejects_an_aircraft_from_another_airline(): void
    {
        $user = $this->createFlightManager();
        $references = $this->createFlightReferences();
        $otherAirline = Airline::create([
            'status_id' => $references['status']->id,
            'name' => 'Other Airline',
            'airline_code' => 'OTH',
        ]);
        $otherAircraft = Aircraft::create([
            'airline_id' => $otherAirline->id,
            'status_id' => $references['status']->id,
            'aircraft_code' => 'OTH-001',
            'model' => 'Other Jet',
        ]);

        $this->actingAs($user)
            ->post(route('role.flights.store', ['roleSlug' => 'flight-manager']), [
                'airline_id' => $references['airline']->id,
                'aircraft_id' => $otherAircraft->id,
                'departure_airport_id' => $references['departure']->id,
                'arrival_airport_id' => $references['arrival']->id,
                'status_id' => $references['flightStatus']->id,
                'flight_number' => 'AB999',
                'departure_datetime' => '2026-12-10T10:30',
                'arrival_datetime' => '2026-12-10T12:45',
            ])
            ->assertSessionHasErrors('aircraft_id');

        $this->assertDatabaseMissing('flights', ['flight_number' => 'AB999']);
    }

    public function test_flight_routes_require_the_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'flight-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.flights.index', ['roleSlug' => 'flight-reader']))
            ->assertForbidden();
    }

    private function createFlightManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'flight-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createFlightReferences(): array
    {
        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'is_active' => true,
        ]);
        $status = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'is_active' => true,
        ]);
        $flightStatusCategory = MasterDataCategory::create([
            'key' => 'flight-status',
            'name' => 'Flight Status',
            'is_active' => true,
        ]);
        $flightStatus = MasterDataItem::create([
            'master_data_category_id' => $flightStatusCategory->id,
            'key' => 'scheduled',
            'value' => 'Scheduled',
            'label' => 'Scheduled',
            'is_active' => true,
        ]);
        $airline = Airline::create([
            'status_id' => $status->id,
            'name' => 'Myanmar Airways International',
            'airline_code' => 'MAI',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->id,
            'status_id' => $status->id,
            'aircraft_code' => 'XY-1234',
            'model' => 'Boeing 737-800',
        ]);
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $departure = $this->createAirport('RGN', 'Yangon International Airport', $status, $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $status, $country);

        return compact('airline', 'aircraft', 'departure', 'arrival', 'status', 'flightStatus');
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
}
