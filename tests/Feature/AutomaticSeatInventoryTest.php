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
use App\Models\SeatHold;
use App\Models\SeatLayout;
use App\Models\SeatLayoutMap;
use App\Models\User;
use App\Services\AircraftSeats;
use App\Services\Flights;
use App\Services\SeatManagement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AutomaticSeatInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_layout_class_generates_inventory_for_compatible_flights_and_preserves_existing_statuses(): void
    {
        $fixtures = $this->createFixtures();
        $secondFlight = $this->createFlight($fixtures, 'AUTO102', $fixtures['aircraft']);
        $otherAircraft = Aircraft::create([
            'airline_id' => $fixtures['airline']->getKey(),
            'status_id' => $fixtures['active']->getKey(),
            'aircraft_code' => 'AUTO-B',
            'model' => 'Other Aircraft',
        ]);
        $otherFlight = $this->createFlight($fixtures, 'AUTO201', $otherAircraft);
        $business = $this->createMasterDataItem('seat-class', 'business', 'Business Class');
        $holdUser = User::factory()->create();

        foreach ([
            '1A' => 'available',
            '1B' => 'held',
            '1C' => 'booked',
            '1D' => 'blocked',
        ] as $seatNumber => $statusKey) {
            $seat = $this->createAircraftSeat($fixtures['aircraft'], $business, $seatNumber);
            $flightSeat = FlightSeat::create([
                'flight_id' => $fixtures['flight']->getKey(),
                'aircraft_seat_id' => $seat->getKey(),
                'status_id' => $fixtures['seatStatuses'][$statusKey]->getKey(),
            ]);

            if ($statusKey === 'held') {
                SeatHold::create([
                    'flight_seat_id' => $flightSeat->getKey(),
                    'user_id' => $holdUser->getKey(),
                    'expires_at' => now()->addMinutes(10),
                ]);
            }
        }

        $layout = app(SeatManagement::class)->createLayout([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'layout_name' => 'Business Cabin',
            'total_seats' => 20,
            'cabins' => [$business->getKey()],
            'status' => 'Active',
        ]);

        $this->assertSame(2, $layout->getAttribute('inventory_generation_report')['applicable_flight_count']);
        $this->assertSame(
            ['AUTO101', 'AUTO102'],
            $layout->getAttribute('inventory_generation_report')['flights']
        );
        $this->assertSame(48, $layout->getAttribute('inventory_generation_report')['generated_count']);
        $this->assertSame(4, $layout->getAttribute('inventory_generation_report')['preserved_count']);
        $this->assertSame(20, $this->flightSeatCountForClass($fixtures['flight'], $business));
        $this->assertSame(20, $this->flightSeatCountForClass($secondFlight, $business));
        $this->assertSame(0, FlightSeat::query()
            ->where('flight_id', $otherFlight->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query->where('seat_class_id', $business->getKey()))
            ->count());

        foreach ([
            '1A' => 'available',
            '1B' => 'held',
            '1C' => 'booked',
            '1D' => 'blocked',
        ] as $seatNumber => $statusKey) {
            $this->assertSame(
                $statusKey,
                $this->flightSeatFor($fixtures['flight'], $business, $seatNumber)->status->key
            );
        }

        $this->assertSame('available', $this->flightSeatFor($secondFlight, $business, '2A')->status->key);

        $report = app(SeatManagement::class)->generateInventoryForAircraft(
            (int) $fixtures['aircraft']->getKey()
        );

        $this->assertSame(0, $report['generated_count']);
        $this->assertSame(52, $report['preserved_count']);
        $this->assertSame(20, $this->flightSeatCountForClass($fixtures['flight'], $business));
        $this->assertSame(20, $this->flightSeatCountForClass($secondFlight, $business));
    }

    public function test_adding_aircraft_seat_generates_only_missing_inventory_for_its_aircraft_flights(): void
    {
        $fixtures = $this->createFixtures();
        $secondFlight = $this->createFlight($fixtures, 'AUTO102', $fixtures['aircraft']);
        $otherAircraft = Aircraft::create([
            'airline_id' => $fixtures['airline']->getKey(),
            'status_id' => $fixtures['active']->getKey(),
            'aircraft_code' => 'AUTO-B',
            'model' => 'Other Aircraft',
        ]);
        $otherFlight = $this->createFlight($fixtures, 'AUTO201', $otherAircraft);
        $existingSeat = $this->createAircraftSeat($fixtures['aircraft'], $fixtures['economy'], '1A');
        $existingFlightSeat = FlightSeat::create([
            'flight_id' => $fixtures['flight']->getKey(),
            'aircraft_seat_id' => $existingSeat->getKey(),
            'status_id' => $fixtures['seatStatuses']['booked']->getKey(),
        ]);

        app(AircraftSeats::class)->create([
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'seat_class_id' => $fixtures['economy']->getKey(),
            'seat_number' => '2A',
            'is_active' => true,
        ]);

        $newSeat = AircraftSeat::query()
            ->where('aircraft_id', $fixtures['aircraft']->getKey())
            ->where('seat_class_id', $fixtures['economy']->getKey())
            ->where('seat_number', '2A')
            ->firstOrFail();
        foreach ([$fixtures['flight'], $secondFlight] as $flight) {
            $this->assertSame(
                'available',
                FlightSeat::query()
                    ->where('flight_id', $flight->getKey())
                    ->where('aircraft_seat_id', $newSeat->getKey())
                    ->firstOrFail()
                    ->status
                    ->key
            );
        }

        $this->assertSame('booked', $existingFlightSeat->fresh()->status->key);
        $this->assertSame(2, FlightSeat::query()
            ->where('aircraft_seat_id', $existingSeat->getKey())
            ->count());
        $this->assertSame(0, FlightSeat::query()->where('flight_id', $otherFlight->getKey())->count());
        foreach ([$fixtures['flight'], $secondFlight] as $flight) {
            $this->assertSame(7, FlightSeat::query()->where('flight_id', $flight->getKey())->count());
        }

        $report = app(SeatManagement::class)->generateInventoryForAircraft(
            (int) $fixtures['aircraft']->getKey()
        );
        $this->assertSame(0, $report['generated_count']);
    }

    public function test_new_flight_gets_available_inventory_from_its_aircraft_layout(): void
    {
        $fixtures = $this->createFixtures();
        $fixtures['layout']->seatMap()->update([
            'seat_map' => ['1A' => 'Economy Class', '1B' => 'Economy Class', '1C' => 'Economy Class'],
        ]);

        $flight = app(Flights::class)->create([
            'airline_id' => $fixtures['airline']->getKey(),
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'departure_airport_id' => $fixtures['departure']->getKey(),
            'arrival_airport_id' => $fixtures['arrival']->getKey(),
            'status_id' => $fixtures['scheduled']->getKey(),
            'flight_number' => 'AUTO103',
            'departure_datetime' => now()->addDays(3),
            'arrival_datetime' => now()->addDays(3)->addHours(2),
        ]);

        $this->assertSame(3, FlightSeat::query()->where('flight_id', $flight->getKey())->count());
        $this->assertSame(
            3,
            FlightSeat::query()
                ->where('flight_id', $flight->getKey())
                ->whereHas('status', fn ($query) => $query->where('key', 'available'))
                ->count()
        );

        $report = app(SeatManagement::class)->generateInventoryForAircraft(
            (int) $fixtures['aircraft']->getKey(),
            (int) $flight->getKey()
        );
        $this->assertSame(0, $report['generated_count']);
        $this->assertSame(3, $report['preserved_count']);
    }

    public function test_updating_an_active_layout_generates_new_seats_for_all_same_aircraft_flights(): void
    {
        $fixtures = $this->createFixtures();
        $secondFlight = $this->createFlight($fixtures, 'AUTO102', $fixtures['aircraft']);
        $fixtures['layout']->update(['status' => 'Inactive']);

        $updatedLayout = app(SeatManagement::class)->updateLayout(
            (int) $fixtures['layout']->getKey(),
            [
                'aircraft_id' => $fixtures['aircraft']->getKey(),
                'layout_name' => 'Economy Cabin',
                'total_seats' => 180,
                'cabins' => [$fixtures['economy']->getKey()],
                'status' => 'Active',
            ]
        );

        $this->assertSame(2, $updatedLayout->getAttribute('inventory_generation_report')['applicable_flight_count']);
        $this->assertSame(360, $updatedLayout->getAttribute('inventory_generation_report')['generated_count']);
        $this->assertSame(180, FlightSeat::query()->where('flight_id', $fixtures['flight']->getKey())->count());
        $this->assertSame(180, FlightSeat::query()->where('flight_id', $secondFlight->getKey())->count());
        $this->assertSame(0, $updatedLayout->getAttribute('inventory_generation_report')['preserved_count']);
    }

    public function test_class_changes_are_rejected_for_booked_or_held_aircraft_seats(): void
    {
        $fixtures = $this->createFixtures();
        $business = $this->createMasterDataItem('seat-class', 'business', 'Business Class');

        foreach (['booked', 'held'] as $index => $statusKey) {
            $seatNumber = '1'.($index === 0 ? 'A' : 'B');
            $seat = $this->createAircraftSeat($fixtures['aircraft'], $fixtures['economy'], $seatNumber);
            $flightSeat = FlightSeat::create([
                'flight_id' => $fixtures['flight']->getKey(),
                'aircraft_seat_id' => $seat->getKey(),
                'status_id' => $fixtures['seatStatuses'][$statusKey]->getKey(),
            ]);
            if ($statusKey === 'held') {
                $holdUser = User::factory()->create();
                SeatHold::create([
                    'flight_seat_id' => $flightSeat->getKey(),
                    'user_id' => $holdUser->getKey(),
                    'expires_at' => now()->addMinutes(10),
                ]);
            }

            try {
                app(AircraftSeats::class)->update($seat->getKey(), [
                    'aircraft_id' => $fixtures['aircraft']->getKey(),
                    'seat_class_id' => $business->getKey(),
                    'seat_number' => $seatNumber,
                    'is_active' => true,
                ]);
                $this->fail('A booked or held seat class change should be rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('seat_class_id', $exception->errors());
            }

            $this->assertSame($fixtures['economy']->getKey(), $seat->fresh()->seat_class_id);
            $this->assertSame($statusKey, $flightSeat->fresh()->status->key);
        }
    }

    public function test_layout_class_cannot_be_changed_while_its_seat_is_booked_or_held(): void
    {
        $fixtures = $this->createFixtures();
        $business = $this->createMasterDataItem('seat-class', 'business', 'Business Class');
        $seat = $this->createAircraftSeat($fixtures['aircraft'], $fixtures['economy'], '1A');
        $flightSeat = FlightSeat::create([
            'flight_id' => $fixtures['flight']->getKey(),
            'aircraft_seat_id' => $seat->getKey(),
            'status_id' => $fixtures['seatStatuses']['booked']->getKey(),
        ]);

        try {
            app(SeatManagement::class)->updateLayout(
                (int) $fixtures['layout']->getKey(),
                [
                    'aircraft_id' => $fixtures['aircraft']->getKey(),
                    'layout_name' => 'Business Cabin',
                    'total_seats' => 20,
                    'cabins' => [$business->getKey()],
                    'status' => 'Active',
                ]
            );
            $this->fail('A booked seat must not be reclassified by changing its layout class.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('cabins', $exception->errors());
        }

        $this->assertSame([$fixtures['economy']->getKey()], $fixtures['layout']->fresh()->cabins);
        $this->assertSame('booked', $flightSeat->fresh()->status->key);
    }

    public function test_seat_type_from_another_master_data_category_cannot_be_used_as_a_seat_class(): void
    {
        $fixtures = $this->createFixtures();
        $windowSeatType = $this->createMasterDataItem('seat-type', 'window', 'Window');

        try {
            app(AircraftSeats::class)->create([
                'aircraft_id' => $fixtures['aircraft']->getKey(),
                'seat_class_id' => $windowSeatType->getKey(),
                'seat_number' => '2A',
                'is_active' => true,
            ]);
            $this->fail('A seat type must not be accepted as a cabin class.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('seat_class_id', $exception->errors());
        }

        $this->assertDatabaseMissing('aircraft_seats', [
            'aircraft_id' => $fixtures['aircraft']->getKey(),
            'seat_number' => '2A',
        ]);
        $this->assertDatabaseCount('flight_seats', 0);
    }

    private function createFixtures(): array
    {
        $active = $this->createMasterDataItem('status', 'active', 'Active');
        $scheduled = $this->createMasterDataItem('flight-status', 'scheduled', 'Scheduled');
        $seatStatuses = [];
        foreach (['available', 'held', 'booked', 'blocked'] as $key) {
            $seatStatuses[$key] = $this->createMasterDataItem('flight-seat-status', $key, ucfirst($key));
        }
        $economy = $this->createMasterDataItem('seat-class', 'economy', 'Economy Class');
        $airline = Airline::create([
            'status_id' => $active->getKey(),
            'name' => 'Automatic Inventory Airline',
            'airline_code' => 'AIA',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->getKey(),
            'status_id' => $active->getKey(),
            'aircraft_code' => 'AUTO-A',
            'model' => 'Inventory Test Aircraft',
        ]);
        $country = Country::create([
            'iso2' => 'AI',
            'iso3' => 'AIA',
            'name' => 'Inventory Test Country',
        ]);
        $departure = $this->createAirport('AIA', 'Inventory Departure', $country, $active);
        $arrival = $this->createAirport('AIB', 'Inventory Arrival', $country, $active);
        $flight = $this->createFlight([
            'airline' => $airline,
            'departure' => $departure,
            'arrival' => $arrival,
            'scheduled' => $scheduled,
        ], 'AUTO101', $aircraft);
        $layout = SeatLayout::create([
            'aircraft_id' => $aircraft->getKey(),
            'layout_name' => 'Economy Cabin',
            'total_seats' => 6,
            'cabins' => [$economy->getKey()],
            'status' => 'Active',
        ]);
        SeatLayoutMap::create([
            'seat_layout_id' => $layout->getKey(),
            'seat_map' => [
                '1A' => 'Economy Class',
                '1B' => 'Economy Class',
                '1C' => 'Economy Class',
                '1D' => 'Economy Class',
                '1E' => 'Economy Class',
                '1F' => 'Economy Class',
            ],
        ]);

        return compact(
            'active',
            'scheduled',
            'seatStatuses',
            'economy',
            'airline',
            'aircraft',
            'departure',
            'arrival',
            'flight',
            'layout'
        );
    }

    private function createMasterDataItem(string $categoryKey, string $key, string $label): MasterDataItem
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => $categoryKey],
            ['name' => ucfirst($categoryKey), 'is_active' => true]
        );

        return MasterDataItem::create([
            'master_data_category_id' => $category->getKey(),
            'key' => $key,
            'value' => $label,
            'label' => $label,
            'is_active' => true,
        ]);
    }

    private function createAirport(
        string $code,
        string $name,
        Country $country,
        MasterDataItem $active
    ): Airport {
        $address = Address::forceCreate([
            'addressable_type' => Airport::class,
            'addressable_id' => 0,
            'country_id' => $country->getKey(),
            'address_line_1' => 'Inventory Test Road',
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
    }

    private function createFlight(array $fixtures, string $flightNumber, Aircraft $aircraft): Flight
    {
        $airline = $fixtures['airline'] ?? $fixtures['aircraft']->airline;

        return Flight::create([
            'airline_id' => $airline->getKey(),
            'aircraft_id' => $aircraft->getKey(),
            'departure_airport_id' => $fixtures['departure']->getKey(),
            'arrival_airport_id' => $fixtures['arrival']->getKey(),
            'status_id' => $fixtures['scheduled']->getKey(),
            'flight_number' => $flightNumber,
            'departure_datetime' => now()->addDays(2),
            'arrival_datetime' => now()->addDays(2)->addHours(2),
        ]);
    }

    private function createAircraftSeat(Aircraft $aircraft, MasterDataItem $seatClass, string $seatNumber): AircraftSeat
    {
        return AircraftSeat::create([
            'aircraft_id' => $aircraft->getKey(),
            'seat_class_id' => $seatClass->getKey(),
            'seat_number' => $seatNumber,
            'row_number' => (int) substr($seatNumber, 0, -1),
            'seat_column' => substr($seatNumber, -1),
            'is_active' => true,
        ]);
    }

    private function flightSeatCountForClass(Flight $flight, MasterDataItem $seatClass): int
    {
        return FlightSeat::query()
            ->where('flight_id', $flight->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query->where('seat_class_id', $seatClass->getKey()))
            ->count();
    }

    private function flightSeatFor(Flight $flight, MasterDataItem $seatClass, string $seatNumber): FlightSeat
    {
        return FlightSeat::query()
            ->where('flight_id', $flight->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query
                ->where('seat_class_id', $seatClass->getKey())
                ->where('seat_number', $seatNumber))
            ->firstOrFail();
    }
}
