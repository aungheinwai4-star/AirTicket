<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\BookingSeat;
use App\Models\Country;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SeatHold;
use App\Models\SeatLayout;
use App\Models\SeatLayoutCabin;
use App\Models\SeatLayoutMap;
use App\Models\User;
use App\Services\SeatManagement;
use App\Support\SeatClassColors;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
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
            ->assertSee('color: #93C5FD', false)
            ->assertSee('color: #ffffff', false)
            ->assertSee('color: #475569', false)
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

    public function test_shared_seat_class_colors_match_the_required_palette(): void
    {
        $this->assertSame('#b45309', SeatClassColors::forKey('first'));
        $this->assertSame('#0B4F9F', SeatClassColors::forKey('business'));
        $this->assertSame('#93C5FD', SeatClassColors::forKey('economy'));
        $this->assertSame('#b45309', SeatClassColors::forKey('First Class'));
        $this->assertSame('#0B4F9F', SeatClassColors::forKey('Business Class'));
        $this->assertSame('#93C5FD', SeatClassColors::forKey('Economy Class'));
    }

    public function test_customer_hold_is_visible_as_held_on_admin_seat_map(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $heldSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query->where('seat_number', '1A'))
            ->firstOrFail();
        $heldSeat->update(['status_id' => $fixtures['seatStatuses']['available']->getKey()]);
        $expiresAt = now()->addMinutes(5);
        SeatHold::query()
            ->where('flight_seat_id', $heldSeat->getKey())
            ->update(['expires_at' => $expiresAt]);

        $data = app(SeatManagement::class)->mapData(
            $fixtures['layout']->getKey(),
            $fixtures['flight']->getKey()
        );

        $this->assertSame('held', $data['seatStates']['1A']);

        $this->actingAs($manager)
            ->get(route('role.seats.map', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
                'flight_id' => $fixtures['flight']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('data-seat-state="held"', false)
            ->assertSee('x-show="seatState(\'1A\') === \'held\'"', false)
            ->assertSee(':disabled="[\'held\', \'booked\'].includes(seatState(\'1A\'))"', false)
            ->assertSee('@mouseenter="showSeatDetails(\'1A\', $event)"', false)
            ->assertSee('Hold time remaining');

        $this->getJson(route('role.seats.map.seat-details', [
            'roleSlug' => 'seat-manager',
            'layout' => $fixtures['layout']->getKey(),
            'seat' => '1A',
            'flight_id' => $fixtures['flight']->getKey(),
        ]))
            ->assertOk()
            ->assertJsonPath('status', 'held')
            ->assertJsonPath('hold_expires_at', $expiresAt->getTimestamp() * 1000);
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
            ->assertRedirect(route('role.seats.map', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
                'flight_id' => $fixtures['flight']->getKey(),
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

    public function test_new_seat_added_to_selected_flight_is_available(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $seatMap = $fixtures['layout']->seatMap->seat_map;
        $seatMap['1C'] = 'Economy';

        $this->actingAs($manager)
            ->put(route('role.seats.map.save', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
            ]), [
                'flight_id' => $fixtures['flight']->getKey(),
                'seat_map' => $seatMap,
            ])
            ->assertRedirect(route('role.seats.map', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
                'flight_id' => $fixtures['flight']->getKey(),
            ]))
            ->assertSessionHas('inventory_generation.applicable_flight_count', 1)
            ->assertSessionHas('inventory_generation.generated_count', 1)
            ->assertSessionHas('inventory_generation.preserved_count', 5)
            ->assertSessionHas('inventory_generation.flights', [$fixtures['flight']->flight_number]);

        $aircraftSeat = AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_number', '1C')
            ->firstOrFail();
        $flightSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->where('aircraft_seat_id', $aircraftSeat->getKey())
            ->firstOrFail();

        $this->assertSame('available', $flightSeat->status->key);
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

    public function test_seat_map_save_does_not_overwrite_booked_seat(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $seatMap = $fixtures['layout']->seatMap->seat_map;
        $seatMap['1B'] = 'Unavailable';
        $bookedSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query->where('seat_number', '1B'))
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

        $this->assertSame('booked', $bookedSeat->fresh()->status->key);
    }

    public function test_seat_map_save_preserves_existing_blocked_flight_seat(): void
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

        $this->assertSame('blocked', $selectedSeat->fresh()->status->key);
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

    public function test_seat_layout_list_is_ordered_by_creation_date_descending(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $oldLayout = $fixtures['layout'];
        $oldLayout->forceFill(['created_at' => now()->subDay()])->save();
        $newLayout = SeatLayout::create([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'layout_name' => 'ZZZ Newest Layout',
            'total_seats' => 180,
            'cabins' => [$fixtures['economy']->getKey()],
            'status' => 'Active',
        ]);

        $this->actingAs($manager)
            ->get(route('role.seats.index', ['roleSlug' => 'seat-manager']))
            ->assertOk()
            ->assertViewHas('layouts', fn ($layouts): bool => $layouts->pluck('layout_name')->all() === [
                $newLayout->layout_name,
                $oldLayout->layout_name,
            ]);
    }

    public function test_layout_with_paid_booking_seats_cannot_be_deleted(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $createMasterDataItem = function (
            string $categoryKey,
            string $categoryName,
            string $key,
            string $value
        ): MasterDataItem {
            $category = MasterDataCategory::firstOrCreate(
                ['key' => $categoryKey],
                ['name' => $categoryName, 'is_active' => true]
            );

            return MasterDataItem::create([
                'master_data_category_id' => $category->getKey(),
                'key' => $key,
                'value' => $value,
                'label' => $value,
                'is_active' => true,
            ]);
        };

        $currency = $createMasterDataItem('currency', 'Currency', 'USD', 'US Dollar');
        $bookingStatus = $createMasterDataItem('booking-status', 'Booking Status', 'confirmed', 'Confirmed');
        $paymentMethod = $createMasterDataItem('payment-method', 'Payment Method', 'stripe', 'Stripe');
        $paidStatus = $createMasterDataItem('payment-status', 'Payment Status', 'paid', 'Paid');
        $pendingStatus = $createMasterDataItem('payment-status', 'Payment Status', 'pending', 'Pending');
        $booking = Booking::create([
            'user_id' => $manager->getKey(),
            'flight_id' => $fixtures['flight']->getKey(),
            'status_id' => $bookingStatus->getKey(),
            'currency_id' => $currency->getKey(),
            'booking_reference' => 'SEAT-LAYOUT-PAID-01',
            'contact_email' => $manager->email,
            'booked_at' => now(),
        ]);
        $passenger = BookingPassenger::create([
            'booking_id' => $booking->getKey(),
            'first_name' => 'Test',
            'last_name' => 'Passenger',
        ]);
        $flightSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query->where('seat_number', '1B'))
            ->firstOrFail();
        $fare = Fare::create([
            'flight_id' => $fixtures['flight']->getKey(),
            'seat_class_id' => $fixtures['economy']->getKey(),
            'currency_id' => $currency->getKey(),
            'base_fare' => 100,
            'tax_amount' => 0,
            'service_fee' => 0,
            'total_fare' => 100,
            'is_active' => true,
        ]);
        BookingSeat::create([
            'booking_passenger_id' => $passenger->getKey(),
            'flight_seat_id' => $flightSeat->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $currency->getKey(),
            'base_fare' => 100,
            'tax_amount' => 0,
            'service_fee' => 0,
            'seat_price' => 100,
        ]);
        $payment = Payment::create([
            'booking_id' => $booking->getKey(),
            'payment_method_id' => $paymentMethod->getKey(),
            'payment_status_id' => $paidStatus->getKey(),
            'currency_id' => $currency->getKey(),
            'transaction_reference' => 'SEAT-LAYOUT-PAYMENT-01',
            'gateway_name' => 'stripe',
            'amount' => 100,
            'paid_at' => now(),
        ]);
        $routeParameters = [
            'roleSlug' => 'seat-manager',
            'layout' => $fixtures['layout']->getKey(),
        ];
        $fixtures['flight']->delete();

        $this->actingAs($manager)
            ->delete(route('role.seats.destroy', $routeParameters))
            ->assertRedirect(route('role.seats.index', ['roleSlug' => 'seat-manager']))
            ->assertSessionHas(
                'error',
                'This seat layout cannot be deleted because it has seats assigned to paid bookings.'
            );

        $this->assertDatabaseHas('seat_layouts', ['id' => $fixtures['layout']->getKey()]);

        $payment->update(['payment_status_id' => $pendingStatus->getKey()]);

        $this->delete(route('role.seats.destroy', $routeParameters))
            ->assertRedirect(route('role.seats.index', ['roleSlug' => 'seat-manager']))
            ->assertSessionHas('status', 'Seat layout deleted.');

        $this->assertDatabaseMissing('seat_layouts', ['id' => $fixtures['layout']->getKey()]);
    }

    public function test_first_class_layout_is_limited_to_fifteen_seats(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $firstClass = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'first',
            'value' => 'First Class',
            'label' => 'First Class',
            'is_active' => true,
        ]);
        $this->actingAs($manager)
            ->post(route('role.seats.store', ['roleSlug' => 'seat-manager']), [
                'aircraft_id' => $fixtures['aircraft']->getKey(),
                'layout_name' => 'First Class 15 Seat Layout',
                'total_seats' => 16,
                'cabins' => [$firstClass->getKey()],
                'status' => 'Active',
            ])
            ->assertSessionHasErrors('total_seats');

        $this->actingAs($manager)
            ->post(route('role.seats.store', ['roleSlug' => 'seat-manager']), [
                'aircraft_id' => $fixtures['aircraft']->getKey(),
                'layout_name' => 'First Class 15 Seat Layout',
                'total_seats' => 15,
                'cabins' => [$firstClass->getKey()],
                'status' => 'Active',
            ])
            ->assertRedirect();

        $layout = SeatLayout::query()
            ->where('layout_name', 'First Class 15 Seat Layout')
            ->firstOrFail();
        $legacyMap = [];
        foreach (range(1, 7) as $row) {
            foreach (['A', 'B', 'C'] as $column) {
                $legacyMap[$row.$column] = 'First Class';
            }

        }
        $layout->forceFill(['total_seats' => 21])->save();
        $layout->seatMap()->update(['seat_map' => $legacyMap]);
        $data = app(SeatManagement::class)->mapData($layout->getKey());

        $this->assertSame(15, $data['layout']['total_seats']);
        $this->assertCount(15, $data['layout']['seat_map']);
        $this->assertTrue($data['is_first_class']);
        $this->assertSame(['A', 'B', 'C'], $data['seatColumns']);
        $this->assertCount(5, $data['seatRows']);
        $this->assertCount(3, $data['seatRows'][0]['seats']);
        $this->assertSame('2A', $data['seatRows'][1]['seats'][0]);
        $this->assertSame('2B', $data['seatRows'][1]['seats'][1]);
        $this->assertSame('2C', $data['seatRows'][1]['seats'][2]);
        $this->assertCount(21, $layout->seatMap->seat_map);
        $this->assertSame('First Class', $layout->seatMap->seat_map['2A']);
        $this->assertSame('First Class', $data['layout']['seat_map']['2A']);
        $this->assertSame('First Class', $data['layout']['seat_map']['4A']);

        $this->actingAs($manager)
            ->get(route('role.seats.map', [
                'roleSlug' => 'seat-manager',
                'layout' => $layout->getKey(),
            ]))
            ->assertOk()
            ->assertSee('grid-template-columns: 2rem repeat(2, minmax(0, 1fr)) 1.25rem repeat(1, minmax(0, 1fr))', false)
            ->assertSee('column-gap: 0', false)
            ->assertSee('height: 2.25rem; width: 2.5rem', false)
            ->assertSee('data-seat="2A"', false)
            ->assertSee('data-seat="4A"', false)
            ->assertSee('>15</span> Seats', false)
            ->assertDontSee('data-seat="6A"', false)
            ->assertSee('color: #b45309', false);
    }

    public function test_business_layout_uses_twenty_seats_in_five_rows_and_four_columns(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $business = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'business',
            'value' => 'Business',
            'label' => 'Business Class',
            'is_active' => true,
        ]);
        $layout = SeatLayout::create([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'layout_name' => 'Business 20 Seat Layout',
            'total_seats' => 20,
            'cabins' => [$business->getKey()],
            'status' => 'Active',
        ]);
        $businessMap = [];
        foreach (range(1, 5) as $row) {
            foreach (['A', 'B', 'C', 'D'] as $column) {
                $businessMap[$row.$column] = 'Business Class';
            }
        }
        SeatLayoutMap::create([
            'seat_layout_id' => $layout->getKey(),
            'seat_map' => $businessMap,
        ]);

        $data = app(SeatManagement::class)->mapData($layout->getKey());

        $this->assertTrue($data['is_business_class']);
        $this->assertSame(['A', 'B', 'C', 'D'], $data['seatColumns']);
        $this->assertCount(5, $data['seatRows']);
        $this->assertCount(4, $data['seatRows'][0]['seats']);
        $this->assertCount(20, $data['layout']['seat_map']);
        $this->assertArrayHasKey('5D', $data['layout']['seat_map']);
        $this->assertArrayNotHasKey('10D', $data['layout']['seat_map']);
        $this->assertSame('Business Class', $data['layout']['seat_map']['5D']);

        $this->actingAs($manager)
            ->get(route('role.seats.map', [
                'roleSlug' => 'seat-manager',
                'layout' => $layout->getKey(),
            ]))
            ->assertOk()
            ->assertSee('grid-template-columns: 2rem repeat(2, minmax(0, 1fr)) 1.25rem repeat(2, minmax(0, 1fr))', false)
            ->assertSee('data-seat="5D"', false)
            ->assertDontSee('data-seat="10D"', false);
    }

    public function test_standard_cabin_layouts_keep_independent_rows_and_inventory_statuses(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $first = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'first',
            'value' => 'First',
            'label' => 'First Class',
            'is_active' => true,
        ]);
        $business = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'business',
            'value' => 'Business',
            'label' => 'Business Class',
            'is_active' => true,
        ]);

        $economyMap = [];
        foreach (range(1, 30) as $row) {
            foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $column) {
                $economyMap[$row.$column] = 'Economy';
            }
        }
        $fixtures['layout']->forceFill(['total_seats' => 180])->save();
        $fixtures['layout']->seatMap()->update(['seat_map' => $economyMap]);
        SeatLayoutCabin::create([
            'seat_layout_id' => $fixtures['layout']->getKey(),
            'airline_id' => $fixtures['airline']->getKey(),
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'cabin_id' => $fixtures['economy']->getKey(),
        ]);

        $seatManagement = app(SeatManagement::class);
        $firstLayout = $seatManagement->createLayout([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'layout_name' => 'Legacy First Class Layout',
            'total_seats' => 15,
            'cabins' => [$first->getKey()],
            'status' => 'Active',
        ]);
        $businessLayout = $seatManagement->createLayout([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'layout_name' => 'Legacy Business Class Layout',
            'total_seats' => 20,
            'cabins' => [$business->getKey()],
            'status' => 'Active',
        ]);
        $businessLegacyMap = [];
        foreach (range(1, 5) as $row) {
            foreach (['A', 'B', 'C', 'D'] as $column) {
                $businessLegacyMap[$row.$column] = 'Business Class';
            }
        }
        $businessLayout->seatMap()->update(['seat_map' => $businessLegacyMap]);

        foreach ([
            $first->getKey() => ['rows' => range(1, 5), 'columns' => ['A', 'B', 'C']],
            $business->getKey() => ['rows' => range(1, 5), 'columns' => ['A', 'B', 'C', 'D']],
            $fixtures['economy']->getKey() => ['rows' => range(1, 30), 'columns' => ['A', 'B', 'C', 'D', 'E', 'F']],
        ] as $classId => $layout) {
            foreach ($layout['rows'] as $row) {
                foreach ($layout['columns'] as $column) {
                    $aircraftSeat = AircraftSeat::query()->firstOrCreate(
                        [
                            'aircraft_id' => $fixtures['aircraft']->getKey(),
                            'seat_class_id' => $classId,
                            'seat_number' => $row.$column,
                        ],
                        [
                            'row_number' => $row,
                            'seat_column' => $column,
                            'is_active' => true,
                        ]
                    );
                    FlightSeat::query()->firstOrCreate(
                        [
                            'flight_id' => $fixtures['flight']->getKey(),
                            'aircraft_seat_id' => $aircraftSeat->getKey(),
                        ],
                        ['status_id' => $fixtures['seatStatuses']['available']->getKey()]
                    );
                }
            }
        }

        $protectedStatusSeats = [];
        foreach ([
            '1A' => 'held',
            '1B' => 'booked',
            '1C' => 'blocked',
        ] as $seatNumber => $statusKey) {
            $aircraftSeat = AircraftSeat::query()
                ->where('aircraft_id', $fixtures['aircraft']->getKey())
                ->where('seat_class_id', $business->getKey())
                ->where('seat_number', $seatNumber)
                ->firstOrFail();
            $flightSeat = FlightSeat::query()
                ->where('flight_id', $fixtures['flight']->getKey())
                ->where('aircraft_seat_id', $aircraftSeat->getKey())
                ->firstOrFail();
            $flightSeat->update(['status_id' => $fixtures['seatStatuses'][$statusKey]->getKey()]);
            $protectedStatusSeats[$seatNumber] = $flightSeat;

            if ($statusKey === 'held') {
                SeatHold::create([
                    'flight_seat_id' => $flightSeat->getKey(),
                    'user_id' => $manager->getKey(),
                    'expires_at' => now()->addMinutes(10),
                ]);
            }
        }

        $seatCountBefore = AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->count();
        $flightSeatCountBefore = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->count();

        $this->assertSame(215, $seatCountBefore);
        $this->assertSame(215, $flightSeatCountBefore);
        $this->assertSame($seatCountBefore, AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->count());
        $this->assertSame($flightSeatCountBefore, FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->count());
        $this->assertSame(15, AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_class_id', $first->getKey())
            ->count());
        $this->assertSame(20, AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_class_id', $business->getKey())
            ->count());
        $this->assertSame(
            collect(range(1, 5))
                ->flatMap(fn (int $row) => collect(['A', 'B', 'C', 'D'])
                    ->map(fn (string $column) => $row.$column))
                ->all(),
            AircraftSeat::query()
                ->where('aircraft_id', $fixtures['aircraft']->getKey())
                ->where('seat_class_id', $business->getKey())
                ->orderBy('row_number')
                ->orderBy('seat_column')
                ->pluck('seat_number')
                ->all()
        );
        $this->assertSame(180, AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_class_id', $fixtures['economy']->getKey())
            ->count());
        $this->assertSame(
            collect(range(1, 30))
                ->flatMap(fn (int $row) => collect(['A', 'B', 'C', 'D', 'E', 'F'])
                    ->map(fn (string $column) => $row.$column))
                ->all(),
            AircraftSeat::query()
                ->where('aircraft_id', $fixtures['aircraft']->getKey())
                ->where('seat_class_id', $fixtures['economy']->getKey())
                ->orderBy('row_number')
                ->orderBy('seat_column')
                ->pluck('seat_number')
                ->all()
        );
        $this->assertDatabaseHas('aircraft_seats', [
            'id' => $protectedStatusSeats['1A']->aircraft_seat_id,
            'seat_number' => '1A',
            'row_number' => 1,
        ]);
        $this->assertDatabaseHas('aircraft_seats', [
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'seat_class_id' => $fixtures['economy']->getKey(),
            'seat_number' => '30F',
            'row_number' => 30,
        ]);
        foreach ([
            '1A' => 'held',
            '1B' => 'booked',
            '1C' => 'blocked',
        ] as $seatNumber => $statusKey) {
            $this->assertSame($statusKey, $protectedStatusSeats[$seatNumber]->fresh()->status->key);
        }
        $this->assertDatabaseHas('seat_holds', [
            'flight_seat_id' => $protectedStatusSeats['1A']->getKey(),
        ]);
        $this->assertSame(20, count($businessLayout->fresh()->seatMap->seat_map));
        $this->assertArrayHasKey('1A', $businessLayout->fresh()->seatMap->seat_map);
        $this->assertSame(180, count($fixtures['layout']->fresh()->seatMap->seat_map));
        $this->assertArrayHasKey('30F', $fixtures['layout']->fresh()->seatMap->seat_map);

        $firstData = $seatManagement->mapData($firstLayout->getKey(), $fixtures['flight']->getKey());
        $businessData = $seatManagement->mapData($businessLayout->getKey(), $fixtures['flight']->getKey());
        $economyData = $seatManagement->mapData($fixtures['layout']->getKey(), $fixtures['flight']->getKey());
        $this->assertCount(15, $firstData['layout']['seat_map']);
        $this->assertCount(20, $businessData['layout']['seat_map']);
        $this->assertCount(180, $economyData['layout']['seat_map']);
        $this->assertSame(range(1, 5), array_column($firstData['seatRows'], 'number'));
        $this->assertSame(range(1, 5), array_column($businessData['seatRows'], 'number'));
        $this->assertSame(range(1, 30), array_column($economyData['seatRows'], 'number'));
        $this->assertSame(2, $firstData['seatSections'][0]['aisle_after']);
        $this->assertSame(2, $businessData['seatSections'][0]['aisle_after']);
        $this->assertSame(3, $economyData['seatSections'][0]['aisle_after']);
        $this->assertSame('held', $businessData['seatStates']['1A']);
        $this->assertSame('booked', $businessData['seatStates']['1B']);
        $this->assertSame('blocked', $businessData['seatStates']['1C']);

        foreach ([
            [$firstLayout->getKey(), $firstData['layout']['seat_map']],
            [$businessLayout->getKey(), $businessData['layout']['seat_map']],
            [$fixtures['layout']->getKey(), $economyData['layout']['seat_map']],
        ] as [$layoutId, $seatMap]) {
            $seatManagement->saveMap($layoutId, $seatMap, $fixtures['flight']->getKey());
            $seatManagement->saveMap($layoutId, $seatMap, $fixtures['flight']->getKey());
        }

        $this->assertSame($seatCountBefore, AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->count());
        $this->assertSame($flightSeatCountBefore, FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->count());
        foreach ([
            '1A' => 'held',
            '1B' => 'booked',
            '1C' => 'blocked',
        ] as $seatNumber => $statusKey) {
            $this->assertSame($statusKey, $protectedStatusSeats[$seatNumber]->fresh()->status->key);
        }
    }

    public function test_business_map_sync_creates_all_twenty_cabin_scoped_flight_seats_without_overwriting_statuses(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $firstClass = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'first',
            'value' => 'First',
            'label' => 'First Class',
            'is_active' => true,
        ]);
        $business = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'business',
            'value' => 'Business',
            'label' => 'Business Class',
            'is_active' => true,
        ]);

        foreach (range(1, 5) as $row) {
            foreach (['A', 'B', 'C'] as $column) {
                $aircraftSeat = AircraftSeat::create([
                    'aircraft_id' => $fixtures['aircraft']->getKey(),
                    'seat_class_id' => $firstClass->getKey(),
                    'seat_number' => $row.$column,
                    'row_number' => $row,
                    'seat_column' => $column,
                    'is_active' => true,
                ]);
                FlightSeat::create([
                    'flight_id' => $fixtures['flight']->getKey(),
                    'aircraft_seat_id' => $aircraftSeat->getKey(),
                    'status_id' => $fixtures['seatStatuses']['available']->getKey(),
                ]);
            }
        }

        $layout = app(SeatManagement::class)->createLayout([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'layout_name' => 'Business Cabin Inventory Layout',
            'total_seats' => 20,
            'cabins' => [$business->getKey()],
            'status' => 'Active',
        ]);

        foreach ([
            '1A' => 'available',
            '1B' => 'booked',
            '1C' => 'blocked',
        ] as $seatNumber => $statusKey) {
            $aircraftSeat = AircraftSeat::query()
                ->where('aircraft_id', $fixtures['aircraft']->getKey())
                ->where('seat_class_id', $business->getKey())
                ->where('seat_number', $seatNumber)
                ->firstOrFail();
            $flightSeat = FlightSeat::query()
                ->where('flight_id', $fixtures['flight']->getKey())
                ->where('aircraft_seat_id', $aircraftSeat->getKey())
                ->firstOrFail();
            $flightSeat->update(['status_id' => $fixtures['seatStatuses'][$statusKey]->getKey()]);

            if ($seatNumber === '1A') {
                SeatHold::create([
                    'flight_seat_id' => $flightSeat->getKey(),
                    'user_id' => $manager->getKey(),
                    'expires_at' => now()->addMinutes(10),
                ]);
            }
        }

        $seatMap = $layout->seatMap->seat_map;
        $seatManagement = app(SeatManagement::class);
        $seatManagement->saveMap($layout->getKey(), $seatMap, $fixtures['flight']->getKey());
        $seatManagement->saveMap($layout->getKey(), $seatMap, $fixtures['flight']->getKey());

        $businessSeats = AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_class_id', $business->getKey())
            ->orderBy('row_number')
            ->orderBy('seat_column')
            ->get();
        $this->assertCount(20, $businessSeats);
        $this->assertSame(
            collect(range(1, 5))
                ->flatMap(fn (int $row) => collect(['A', 'B', 'C', 'D'])
                    ->map(fn (string $column) => $row.$column))
                ->all(),
            $businessSeats->pluck('seat_number')->all()
        );
        $this->assertSame(
            20,
            FlightSeat::query()
                ->where('flight_id', $fixtures['flight']->getKey())
                ->whereHas('aircraftSeat', fn ($query) => $query
                    ->where('seat_class_id', $business->getKey()))
                ->count()
        );
        $this->assertSame(
            15,
            AircraftSeat::query()
                ->where('aircraft_id', $fixtures['aircraft']->getKey())
                ->where('seat_class_id', $firstClass->getKey())
                ->count()
        );
        $heldBusinessSeat = FlightSeat::query()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query
                ->where('seat_class_id', $business->getKey())
                ->where('seat_number', '1A'))
            ->firstOrFail();
        $this->assertSame('available', $heldBusinessSeat->status->key);
        $this->assertTrue($heldBusinessSeat->seatHold->expires_at->isFuture());
        $this->assertSame('booked', $businessSeats->firstWhere('seat_number', '1B')
            ->flightSeats()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->firstOrFail()
            ->status
            ->key);
        $this->assertSame('blocked', $businessSeats->firstWhere('seat_number', '1C')
            ->flightSeats()
            ->where('flight_id', $fixtures['flight']->getKey())
            ->firstOrFail()
            ->status
            ->key);

        $mapData = $seatManagement->mapData($layout->getKey(), $fixtures['flight']->getKey());
        $this->assertSame('available', $mapData['seatStates']['1D']);
        $this->assertSame('available', $mapData['seatStates']['5D']);
        $this->assertSame('held', $mapData['seatStates']['1A']);
        $this->assertSame('booked', $mapData['seatStates']['1B']);
        $this->assertSame('blocked', $mapData['seatStates']['1C']);

        $this->actingAs($manager)
            ->get(route('role.seats.map', [
                'roleSlug' => 'seat-manager',
                'layout' => $layout->getKey(),
                'flight_id' => $fixtures['flight']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('data-seat="1D"', false)
            ->assertSee('data-seat="5D"', false)
            ->assertSee('data-seat-state="available"', false);
    }

    public function test_standard_cabin_maps_are_not_merged_across_active_layouts(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $firstClass = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'first',
            'value' => 'First Class',
            'label' => 'First Class',
            'is_active' => true,
        ]);
        $business = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'business',
            'value' => 'Business',
            'label' => 'Business Class',
            'is_active' => true,
        ]);
        $layout = SeatLayout::create([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'layout_name' => 'First Cabin Layout',
            'total_seats' => 15,
            'cabins' => [$firstClass->getKey()],
            'status' => 'Active',
        ]);
        $businessLayout = SeatLayout::create([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'layout_name' => 'Business Cabin Layout',
            'total_seats' => 20,
            'cabins' => [$business->getKey()],
            'status' => 'Active',
        ]);
        foreach ([
            [$layout, 'First Class', ['A', 'B', 'C']],
            [$businessLayout, 'Business Class', ['A', 'B', 'C', 'D']],
        ] as [$cabinLayout, $classLabel, $columns]) {
            $map = [];
            foreach (range(1, 5) as $row) {
                foreach ($columns as $column) {
                    $map[$row.$column] = $classLabel;
                }
            }
            SeatLayoutMap::create([
                'seat_layout_id' => $cabinLayout->getKey(),
                'seat_map' => $map,
            ]);
        }

        $data = app(SeatManagement::class)->mapData($businessLayout->getKey());

        $this->assertSame(20, $data['layout']['total_seats']);
        $this->assertCount(20, $data['layout']['seat_map']);
        $this->assertSame(range(1, 5), array_column($data['seatRows'], 'number'));
        $this->assertCount(1, $data['seatSections']);
        $this->assertSame(20, $data['seatSections'][0]['seat_count']);
        $this->assertSame(2, $data['seatSections'][0]['aisle_after']);
        $this->assertArrayHasKey('5D', $data['layout']['seat_map']);
        $this->assertArrayNotHasKey('10D', $data['layout']['seat_map']);
        $this->assertSame('Business Class', $data['layout']['seat_map']['1A']);
        $this->assertSame('Business Class', $data['layout']['seat_map']['5D']);

        $this->actingAs($manager)
            ->get(route('role.seats.map', [
                'roleSlug' => 'seat-manager',
                'layout' => $businessLayout->getKey(),
            ]))
            ->assertOk()
            ->assertSee('>20</span> Seats', false)
            ->assertSee('data-seat="1A"', false)
            ->assertSee('data-seat="5D"', false)
            ->assertDontSee('data-seat="10D"', false)
            ->assertDontSee('data-seat="40F"', false);
    }

    public function test_existing_continuous_seat_labels_are_not_renumbered(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $business = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'business',
            'value' => 'Business',
            'label' => 'Business Class',
            'is_active' => true,
        ]);
        $layout = SeatLayout::create([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'layout_name' => 'Existing Business Layout',
            'total_seats' => 20,
            'cabins' => [$business->getKey()],
            'status' => 'Active',
        ]);
        $existingMap = [];
        foreach (range(6, 10) as $row) {
            foreach (['A', 'B', 'C', 'D'] as $column) {
                $existingMap[$row.$column] = 'Business Class';
            }
        }
        $layout->seatMap()->create(['seat_map' => $existingMap]);

        $data = app(SeatManagement::class)->mapData(
            $layout->getKey(),
            $fixtures['flight']->getKey()
        );

        $this->assertSame($existingMap, $data['layout']['seat_map']);
        $this->assertSame(range(6, 10), array_column($data['seatRows'], 'number'));
        $this->assertArrayNotHasKey('1A', $data['layout']['seat_map']);
        $this->assertArrayHasKey('10D', $data['layout']['seat_map']);
    }

    public function test_standard_cabins_require_separate_seat_layouts(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $firstClass = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'first',
            'value' => 'First',
            'label' => 'First Class',
            'is_active' => true,
        ]);
        $business = MasterDataItem::create([
            'master_data_category_id' => $fixtures['economy']->master_data_category_id,
            'key' => 'business',
            'value' => 'Business',
            'label' => 'Business Class',
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->post(route('role.seats.store', ['roleSlug' => 'seat-manager']), [
                'aircraft_id' => $fixtures['aircraft']->getKey(),
                'layout_name' => 'Combined Standard Cabins',
                'total_seats' => 35,
                'cabins' => [$firstClass->getKey(), $business->getKey()],
                'status' => 'Active',
            ])
            ->assertSessionHasErrors('cabins');

        $this->assertDatabaseMissing('seat_layouts', [
            'layout_name' => 'Combined Standard Cabins',
        ]);
    }

    public function test_seat_layout_duplicate_combinations_are_rejected(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);
        $economy = $fixtures['economy'];
        $aircraft = $fixtures['aircraft'];
        $message = 'A seat layout already exists for this airline, aircraft, and cabin class.';

        $this->actingAs($manager)
            ->post(route('role.seats.store', ['roleSlug' => 'seat-manager']), [
                'aircraft_id' => $aircraft->getKey(),
                'layout_name' => 'Duplicate Economy Layout',
                'total_seats' => 180,
                'cabins' => [$economy->getKey()],
                'status' => 'Active',
            ])
            ->assertSessionHasErrors(['cabins' => $message]);

        $business = MasterDataItem::create([
            'master_data_category_id' => $economy->master_data_category_id,
            'key' => 'business',
            'value' => 'Business',
            'label' => 'Business Class',
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->post(route('role.seats.store', ['roleSlug' => 'seat-manager']), [
                'aircraft_id' => $aircraft->getKey(),
                'layout_name' => 'Business Layout',
                'total_seats' => 12,
                'cabins' => [$business->getKey()],
                'status' => 'Active',
            ])
            ->assertRedirect();

        $otherAirline = Airline::create([
            'status_id' => $fixtures['active']->getKey(),
            'name' => 'Other Seat Layout Airline',
            'airline_code' => 'OSA',
        ]);
        $otherAircraft = Aircraft::create([
            'airline_id' => $otherAirline->getKey(),
            'status_id' => $fixtures['active']->getKey(),
            'aircraft_code' => 'OSA-A1',
            'model' => 'Other Seat Layout Aircraft',
        ]);

        $this->actingAs($manager)
            ->post(route('role.seats.store', ['roleSlug' => 'seat-manager']), [
                'aircraft_id' => $otherAircraft->getKey(),
                'layout_name' => 'Other Airline Economy',
                'total_seats' => 180,
                'cabins' => [$economy->getKey()],
                'status' => 'Active',
            ])
            ->assertRedirect();

        $this->actingAs($manager)
            ->put(route('role.seats.update', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
            ]), [
                'aircraft_id' => $aircraft->getKey(),
                'layout_name' => 'Updated Economy Layout',
                'total_seats' => 180,
                'cabins' => [$economy->getKey()],
                'status' => 'Active',
            ])
            ->assertRedirect();

        $existingAircraft = Aircraft::create([
            'airline_id' => $fixtures['airline']->getKey(),
            'status_id' => $fixtures['active']->getKey(),
            'aircraft_code' => 'SMT-A2',
            'model' => 'Existing Economy Aircraft',
        ]);
        SeatLayout::create([
            'aircraft_id' => $existingAircraft->getKey(),
            'layout_name' => 'Existing Economy',
            'total_seats' => 180,
            'cabins' => [$economy->getKey()],
            'status' => 'Active',
        ]);

        $this->actingAs($manager)
            ->put(route('role.seats.update', [
                'roleSlug' => 'seat-manager',
                'layout' => $fixtures['layout']->getKey(),
            ]), [
                'aircraft_id' => $existingAircraft->getKey(),
                'layout_name' => 'Changed Into Duplicate',
                'total_seats' => 180,
                'cabins' => [$economy->getKey()],
                'status' => 'Active',
            ])
            ->assertSessionHasErrors(['cabins' => $message]);
    }

    public function test_database_rejects_duplicate_seat_layout_cabin_assignments(): void
    {
        $manager = $this->createSeatManager();
        $fixtures = $this->createLiveSeatMapFixtures($manager);

        SeatLayoutCabin::create([
            'seat_layout_id' => $fixtures['layout']->getKey(),
            'airline_id' => $fixtures['airline']->getKey(),
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'cabin_id' => $fixtures['economy']->getKey(),
        ]);

        $duplicateLayout = SeatLayout::create([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'layout_name' => 'Concurrent Duplicate',
            'total_seats' => 180,
            'cabins' => [$fixtures['economy']->getKey()],
            'status' => 'Active',
        ]);

        $this->expectException(QueryException::class);

        SeatLayoutCabin::create([
            'seat_layout_id' => $duplicateLayout->getKey(),
            'airline_id' => $fixtures['airline']->getKey(),
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'cabin_id' => $fixtures['economy']->getKey(),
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
            'economy',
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
