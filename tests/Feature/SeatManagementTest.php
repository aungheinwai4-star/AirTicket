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
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SeatHold;
use App\Models\SeatLayout;
use App\Models\SeatLayoutMap;
use App\Models\User;
use App\Services\SeatManagement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seat_map_displays_live_flight_seat_statuses(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);

        $this->actingAs($manager)
            ->get(route('role.seats.map', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
                'flight_id' => $fixtures['flight']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('Live flight seat status')
            ->assertSee($fixtures['flight']->flight_number)
            ->assertSee('Live Seat Status')
            ->assertSee('data-seat="1A"', false)
            ->assertSee('data-seat="1B"', false)
            ->assertSee('data-seat="1D"', false)
            ->assertSee('data-seat="1E"', false)
            ->assertSee('data-seat-state="held"', false)
            ->assertSee('data-seat-state="booked"', false)
            ->assertSee('data-seat-state="blocked"', false)
            ->assertSee('data-seat-state="available"', false)
            ->assertSee('@click="currentSeatType = \'Unavailable\'"', false)
            ->assertSee('@click="setSeatType(\'1A\')"', false)
            ->assertSee('@mouseenter="showSeatDetails', false)
            ->assertSee('role="tooltip"', false)
            ->assertSee('name="flight_id" value="'.$fixtures['flight']->getKey().'"', false)
            ->assertSee('name="reset_unavailable" value="0"', false)
            ->assertSee('openResetDialog()', false)
            ->assertSee('role="dialog"', false)
            ->assertSee('Reset unavailable seats?', false)
            ->assertSee('>OK</button>', false)
            ->assertSee('>Cancel</button>', false);
    }

    public function test_one_way_seat_map_save_does_not_change_round_trip_inventory(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $returnFlight = $this->createFutureFlight($fixtures, 'SM102');
        $aircraftSeat = AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_number', '1E')
            ->firstOrFail();
        $returnSeat = FlightSeat::create([
            'flight_id' => $returnFlight->getKey(),
            'aircraft_seat_id' => $aircraftSeat->getKey(),
            'status_id' => $fixtures['seatStatuses']['available']->getKey(),
        ]);
        $outboundSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->where('aircraft_seat_id', $aircraftSeat->getKey())
            ->firstOrFail();
        $seatMap = $fixtures['layout']->seatMap->seat_map;
        $seatMap['1E'] = 'Unavailable';

        $this->actingAs($manager)
            ->put(route('role.seats.map.save', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
            ]), [
                'flight_id' => $fixtures['flight']->getKey(),
                'seat_map' => $seatMap,
            ])
            ->assertRedirect(route('role.seats.show', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
            ]));

        $this->assertSame('blocked', $outboundSeat->fresh()->status->key);
        $this->assertSame('available', $returnSeat->fresh()->status->key);
        $this->assertSame('Economy', $fixtures['layout']->fresh()->seatMap->seat_map['1E']);
        $this->assertSame(
            'available',
            app(SeatManagement::class)->mapData(
                $fixtures['layout']->getKey(),
                $returnFlight->getKey()
            )['seatStates']['1E']
        );
    }

    public function test_round_trip_seat_map_save_does_not_change_outbound_inventory(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $returnFlight = $this->createFutureFlight($fixtures, 'SM103');
        $aircraftSeat = AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_number', '1F')
            ->firstOrFail();
        $returnSeat = FlightSeat::create([
            'flight_id' => $returnFlight->getKey(),
            'aircraft_seat_id' => $aircraftSeat->getKey(),
            'status_id' => $fixtures['seatStatuses']['available']->getKey(),
        ]);
        $outboundSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->where('aircraft_seat_id', $aircraftSeat->getKey())
            ->firstOrFail();
        $seatMap = $fixtures['layout']->seatMap->seat_map;
        $seatMap['1F'] = 'Unavailable';

        $this->actingAs($manager)
            ->put(route('role.seats.map.save', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
            ]), [
                'flight_id' => $returnFlight->getKey(),
                'seat_map' => $seatMap,
            ])
            ->assertRedirect();

        $this->assertSame('blocked', $returnSeat->fresh()->status->key);
        $this->assertSame('available', $outboundSeat->fresh()->status->key);
    }

    public function test_seat_map_save_rejects_flight_from_another_aircraft(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $otherAircraft = Aircraft::create([
            'airline_id' => $fixtures['airline']->getKey(),
            'status_id' => $fixtures['active']->getKey(),
            'aircraft_code' => 'SMT-A2',
            'model' => 'Other Seat Map Aircraft',
        ]);
        $otherFlight = $this->createFutureFlight($fixtures, 'SM104', $otherAircraft);
        $seatMap = $fixtures['layout']->seatMap->seat_map;
        $seatMap['1E'] = 'Unavailable';
        $selectedSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query->where('seat_number', '1E'))
            ->firstOrFail();

        $this->actingAs($manager)
            ->put(route('role.seats.map.save', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
            ]), [
                'flight_id' => $otherFlight->getKey(),
                'seat_map' => $seatMap,
            ])
            ->assertSessionHasErrors('flight_id');

        $this->assertSame('available', $selectedSeat->fresh()->status->key);
    }

    public function test_seat_map_save_does_not_overwrite_reserved_seat(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $seatMap = $fixtures['layout']->seatMap->seat_map;
        $seatMap['1A'] = 'Unavailable';
        $heldSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query->where('seat_number', '1A'))
            ->firstOrFail();

        $this->actingAs($manager)
            ->put(route('role.seats.map.save', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
            ]), [
                'flight_id' => $fixtures['flight']->getKey(),
                'seat_map' => $seatMap,
            ])
            ->assertSessionHasErrors('seat_map');

        $this->assertSame('held', $heldSeat->fresh()->status->key);
    }

    public function test_seat_map_save_can_unblock_selected_flight_seat(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $aircraftSeat = AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_number', '1D')
            ->firstOrFail();
        $selectedSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->where('aircraft_seat_id', $aircraftSeat->getKey())
            ->firstOrFail();
        $seatMap = $fixtures['layout']->seatMap->seat_map;
        $seatMap['1D'] = 'Economy';

        $this->actingAs($manager)
            ->put(route('role.seats.map.save', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
            ]), [
                'flight_id' => $fixtures['flight']->getKey(),
                'seat_map' => $seatMap,
            ])
            ->assertRedirect();

        $this->assertSame('available', $selectedSeat->fresh()->status->key);
    }

    public function test_admin_map_derives_selected_flight_map_when_flight_id_is_omitted(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $seatMap = $fixtures['layout']->seatMap->seat_map;
        $seatMap['1E'] = 'Unavailable';
        $fixtures['layout']->seatMap->update(['seat_map' => $seatMap]);

        $mapData = app(SeatManagement::class)->mapData($fixtures['layout']->getKey());

        $this->assertSame('Economy', $mapData['layout']['seat_map']['1E']);
        $this->assertSame('available', $mapData['seatStates']['1E']);
    }

    public function test_reset_clears_only_selected_flight_admin_unavailable_seats(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $returnFlight = $this->createFutureFlight($fixtures, 'SM105');
        $selectedAircraftSeat = AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_number', '1E')
            ->firstOrFail();
        $selectedSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->where('aircraft_seat_id', $selectedAircraftSeat->getKey())
            ->firstOrFail();
        $returnSeat = FlightSeat::create([
            'flight_id' => $returnFlight->getKey(),
            'aircraft_seat_id' => $selectedAircraftSeat->getKey(),
            'status_id' => $fixtures['seatStatuses']['blocked']->getKey(),
        ]);
        $heldAircraftSeat = AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_number', '1D')
            ->firstOrFail();
        $heldSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->where('aircraft_seat_id', $heldAircraftSeat->getKey())
            ->firstOrFail();
        SeatHold::create([
            'flight_seat_id' => $heldSeat->getKey(),
            'user_id' => $manager->getKey(),
            'expires_at' => now()->addMinutes(2),
        ]);
        $selectedSeat->update(['status_id' => $fixtures['seatStatuses']['blocked']->getKey()]);

        $this->actingAs($manager)
            ->put(route('role.seats.map.save', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
            ]), [
                'flight_id' => $fixtures['flight']->getKey(),
                'reset_unavailable' => '1',
            ])
            ->assertRedirect(route('role.seats.map', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
                'flight_id' => $fixtures['flight']->getKey(),
            ]))
            ->assertSessionHas('status', 'Unavailable seats reset successfully.');

        $this->assertSame('available', $selectedSeat->fresh()->status->key);
        $this->assertSame('blocked', $returnSeat->fresh()->status->key);
        $this->assertSame('blocked', $heldSeat->fresh()->status->key);
        $this->assertDatabaseHas('seat_holds', [
            'flight_seat_id' => $heldSeat->getKey(),
        ]);
    }

    public function test_seat_management_dashboard_and_workflow_sections_are_available_without_a_sidebar_submenu(): void
    {
        $this->actingAs($this->createSeatManager());

        $this->get(route('role.seats.dashboard', ['roleSlug' => 'seat-manager']))
            ->assertOk()
            ->assertSee('Seat Management Dashboard')
            ->assertSee('Quick Actions')
            ->assertSee('Seat Management');

        $this->get(route('role.seats.map', [
            'roleSlug' => 'seat-manager',
            'layout' => 'layout-a320-standard',
        ]))
            ->assertOk()
            ->assertSee('Seat Legend')
            ->assertSee('Row 30', false)
            ->assertSee('class="seat-map-aisle"', false)
            ->assertSee('data-seat-type="First Class"', false)
            ->assertDontSee('Seat Rules')
            ->assertSee('Economy')
            ->assertSee('150')
            ->assertSee('24')
            ->assertSee('6');

        foreach ([
            'role.seats.index' => 'Seat Layout List',
            'role.seats.create' => 'Add Seat Layout',
            'role.seats.rules' => 'Seat Rules',
            'role.seats.rules.create' => 'Add Seat Rule',
            'role.seats.history' => 'Seat History',
            'role.seats.status' => 'Manage Seat Layout Status',
        ] as $routeName => $heading) {
            $this->get(route($routeName, ['roleSlug' => 'seat-manager']))
                ->assertOk()
                ->assertSee($heading);
        }
    }

    public function test_layout_seat_map_rules_and_status_can_be_managed(): void
    {
        $this->actingAs($this->createSeatManager());

        $this->post(route('role.seats.store', ['roleSlug' => 'seat-manager']), [
            'airline' => 'Myanmar Airways International',
            'aircraft_type' => 'Airbus A320',
            'layout_name' => 'A320 Test Layout',
            'total_seats' => 7,
            'cabins' => ['Economy', 'Business'],
            'status' => 'Active',
        ])->assertRedirect();

        $layouts = session('admin_demo_seat_layouts');
        $layoutId = array_key_last($layouts);
        $this->assertSame(7, $layouts[$layoutId]['total_seats']);

        $this->get(route('role.seats.map', [
            'roleSlug' => 'seat-manager',
            'layout' => $layoutId,
        ]))
            ->assertOk()
            ->assertSee('Design and configure seat map');

        $seatMap = $layouts[$layoutId]['seat_map'];
        $invalidSeatMap = $seatMap;
        $invalidSeatMap['1A'] = 'First Class';
        $this->put(route('role.seats.map.save', [
            'roleSlug' => 'seat-manager',
            'layout' => $layoutId,
        ]), ['seat_map' => $invalidSeatMap])
            ->assertSessionHasErrors('seat_map.1A');

        $seatMap['1A'] = 'Unavailable';
        $this->put(route('role.seats.map.save', [
            'roleSlug' => 'seat-manager',
            'layout' => $layoutId,
        ]), ['seat_map' => $seatMap])
            ->assertRedirect(route('role.seats.show', [
                'roleSlug' => 'seat-manager',
                'layout' => $layoutId,
            ]));
        $this->assertSame('Unavailable', session('admin_demo_seat_layouts')[$layoutId]['seat_map']['1A']);

        $ruleId = 'window-seat-preference';
        $this->put(route('role.seats.rules.update', [
            'roleSlug' => 'seat-manager',
            'rule' => $ruleId,
        ]), [
            'name' => 'Window Seat Preference',
            'applicable_class' => 'Economy',
            'buy_type' => 'Allow',
            'description' => 'Window seat options for Economy passengers.',
            'conditions' => ['Window Seats', 'Exit Row Seats'],
        ])->assertRedirect(route('role.seats.rules', ['roleSlug' => 'seat-manager']));

        $this->post(route('role.seats.rules.store', ['roleSlug' => 'seat-manager']), [
            'name' => 'Exit Row Restrictions',
            'applicable_class' => 'Economy',
            'buy_type' => 'Restrict',
            'description' => 'Apply exit row eligibility restrictions.',
            'conditions' => ['Exit Row Seats'],
        ])->assertRedirect(route('role.seats.rules', ['roleSlug' => 'seat-manager']));

        $seatRules = session('admin_demo_seat_rules');
        $newRuleId = array_key_last($seatRules);
        $this->get(route('role.seats.rules.edit', [
            'roleSlug' => 'seat-manager',
            'rule' => $newRuleId,
        ]))
            ->assertOk()
            ->assertSee('Edit Seat Rule')
            ->assertSee('Exit Row Restrictions');

        $this->delete(route('role.seats.rules.destroy', [
            'roleSlug' => 'seat-manager',
            'rule' => $newRuleId,
        ]))->assertRedirect(route('role.seats.rules', ['roleSlug' => 'seat-manager']));

        $this->put(route('role.seats.status.update', ['roleSlug' => 'seat-manager']), [
            'statuses' => [$layoutId => 'Inactive'],
        ])->assertRedirect(route('role.seats.status', ['roleSlug' => 'seat-manager']));
        $this->assertSame('Inactive', session('admin_demo_seat_layouts')[$layoutId]['status']);

        $this->get(route('role.seats.delete.confirm', [
            'roleSlug' => 'seat-manager',
            'layout' => $layoutId,
        ]))
            ->assertOk()
            ->assertSee('Delete Seat Layout?');

        $this->delete(route('role.seats.destroy', [
            'roleSlug' => 'seat-manager',
            'layout' => $layoutId,
        ]))->assertRedirect(route('role.seats.index', ['roleSlug' => 'seat-manager']));

        $this->assertArrayNotHasKey($layoutId, session('admin_demo_seat_layouts'));
        $this->assertNotEmpty(session('admin_demo_seat_history'));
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

    private function createLiveSeatMapFixtures(User $user): array
    {
        $categories = [];
        foreach ([
            'status' => 'Status',
            'flight-status' => 'Flight Status',
            'flight-seat-status' => 'Flight Seat Status',
            'seat-class' => 'Seat Class',
        ] as $key => $name) {
            $categories[$key] = MasterDataCategory::create([
                'key' => $key,
                'name' => $name,
                'is_active' => true,
            ]);
        }

        $item = static function (string $category, string $key, string $value) use ($categories): MasterDataItem {
            return MasterDataItem::create([
                'master_data_category_id' => $categories[$category]->getKey(),
                'key' => $key,
                'value' => $value,
                'label' => $value,
                'is_active' => true,
            ]);
        };

        $active = $item('status', 'active', 'Active');
        $scheduled = $item('flight-status', 'scheduled', 'Scheduled');
        $seatStatuses = [
            'available' => $item('flight-seat-status', 'available', 'Available'),
            'held' => $item('flight-seat-status', 'held', 'Held'),
            'booked' => $item('flight-seat-status', 'booked', 'Booked'),
            'blocked' => $item('flight-seat-status', 'blocked', 'Blocked'),
        ];
        $economy = $item('seat-class', 'economy', 'Economy');
        $airline = Airline::create([
            'status_id' => $active->getKey(),
            'name' => 'Seat Map Test Airline',
            'airline_code' => 'SMT',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->getKey(),
            'status_id' => $active->getKey(),
            'aircraft_code' => 'SMT-A1',
            'model' => 'Seat Map Test Aircraft',
        ]);
        $country = Country::create([
            'iso2' => 'SM',
            'iso3' => 'SMT',
            'name' => 'Seat Map Test Country',
        ]);
        $createAirport = static function (string $code, string $name) use ($country, $active): Airport {
            $address = Address::forceCreate([
                'addressable_type' => Airport::class,
                'addressable_id' => 0,
                'country_id' => $country->getKey(),
                'address_line_1' => 'Test Airport Road',
                'is_default' => false,
            ]);
            $airport = Airport::create([
                'status_id' => $active->getKey(),
                'address_id' => $address->getKey(),
                'airport_code' => $code,
                'name' => $name,
                'timezone' => 'UTC',
            ]);
            $address->forceFill(['addressable_id' => $airport->getKey()])->save();

            return $airport;
        };
        $departureAirport = $createAirport('SMA', 'Seat Map Departure');
        $arrivalAirport = $createAirport('SMB', 'Seat Map Arrival');
        $flight = Flight::create([
            'airline_id' => $airline->getKey(),
            'aircraft_id' => $aircraft->getKey(),
            'departure_airport_id' => $departureAirport->getKey(),
            'arrival_airport_id' => $arrivalAirport->getKey(),
            'status_id' => $scheduled->getKey(),
            'flight_number' => 'SM101',
            'departure_datetime' => now()->addDay(),
            'arrival_datetime' => now()->addDay()->addHours(2),
        ]);
        $layout = SeatLayout::create([
            'aircraft_id' => $aircraft->getKey(),
            'layout_name' => 'Live Status Test Layout',
            'total_seats' => 6,
            'cabins' => [$economy->getKey()],
            'status' => 'Active',
        ]);
        SeatLayoutMap::create([
            'seat_layout_id' => $layout->getKey(),
            'seat_map' => [
                '1A' => 'Economy',
                '1B' => 'Economy',
                '1C' => 'Unavailable',
                '1D' => 'Economy',
                '1E' => 'Economy',
                '1F' => 'Economy',
            ],
        ]);

        foreach ([
            '1A' => 'held',
            '1B' => 'booked',
            '1D' => 'blocked',
            '1E' => 'available',
            '1F' => 'available',
        ] as $seatNumber => $statusKey) {
            $column = substr($seatNumber, -1);
            $aircraftSeat = AircraftSeat::create([
                'aircraft_id' => $aircraft->getKey(),
                'seat_class_id' => $economy->getKey(),
                'seat_number' => $seatNumber,
                'row_number' => 1,
                'seat_column' => $column,
                'is_active' => true,
            ]);
            $flightSeat = FlightSeat::create([
                'flight_id' => $flight->getKey(),
                'aircraft_seat_id' => $aircraftSeat->getKey(),
                'status_id' => $seatStatuses[$statusKey]->getKey(),
            ]);

            if ($statusKey === 'held') {
                SeatHold::create([
                    'flight_seat_id' => $flightSeat->getKey(),
                    'user_id' => $user->getKey(),
                    'expires_at' => now()->addMinutes(2),
                ]);
            }
        }

        return compact(
            'flight',
            'layout',
            'aircraft',
            'airline',
            'active',
            'scheduled',
            'departureAirport',
            'arrivalAirport',
            'seatStatuses'
        );
    }

    private function createFutureFlight(array $fixtures, string $flightNumber, ?Aircraft $aircraft = null): Flight
    {
        return Flight::create([
            'airline_id' => $fixtures['airline']->getKey(),
            'aircraft_id' => ($aircraft ?? $fixtures['aircraft'])->getKey(),
            'departure_airport_id' => $fixtures['departureAirport']->getKey(),
            'arrival_airport_id' => $fixtures['arrivalAirport']->getKey(),
            'status_id' => $fixtures['scheduled']->getKey(),
            'flight_number' => $flightNumber,
            'departure_datetime' => now()->addDays(2),
            'arrival_datetime' => now()->addDays(2)->addHours(2),
        ]);
    }
}
