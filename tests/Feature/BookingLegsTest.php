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
use App\Models\User;
use App\Services\BookingLegs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingLegsTest extends TestCase
{
    use RefreshDatabase;

    public function test_itinerary_sync_preserves_outbound_and_return_flight_legs(): void
    {
        $references = $this->createBookingReferences();
        $booking = Booking::create([
            'user_id' => $references['customer']->getKey(),
            'flight_id' => $references['flight']->getKey(),
            'status_id' => $references['pending']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'booking_reference' => 'BK-ROUND-1001',
        ]);
        $returnFlight = Flight::create([
            'airline_id' => $references['flight']->airline_id,
            'aircraft_id' => $references['flight']->aircraft_id,
            'departure_airport_id' => $references['flight']->arrival_airport_id,
            'arrival_airport_id' => $references['flight']->departure_airport_id,
            'status_id' => $references['flight']->status_id,
            'flight_number' => 'TST200',
            'departure_datetime' => '2027-01-11 10:00:00',
            'arrival_datetime' => '2027-01-11 12:00:00',
        ]);

        app(BookingLegs::class)->syncItinerary($booking, [
            [
                'flight_id' => $references['flight']->getKey(),
                'direction' => 'outbound',
                'sequence' => 1,
            ],
            [
                'flight_id' => $returnFlight->getKey(),
                'direction' => 'return',
                'sequence' => 1,
            ],
        ]);

        $this->assertSame($references['flight']->getKey(), $booking->fresh()->flight_id);
        $this->assertSame(
            ['outbound', 'return'],
            $booking->fresh()->legs->pluck('direction')->all()
        );
        $this->assertSame(
            [$references['flight']->getKey(), $returnFlight->getKey()],
            $booking->fresh()->legs->pluck('flight_id')->all()
        );

        app(BookingLegs::class)->syncItinerary($booking, [
            [
                'flight_id' => $references['flight']->getKey(),
                'direction' => 'outbound',
                'sequence' => 1,
            ],
            [
                'flight_id' => $returnFlight->getKey(),
                'direction' => 'return',
                'sequence' => 1,
            ],
        ]);

        $this->assertSame(
            ['outbound', 'return'],
            $booking->fresh()->legs->pluck('direction')->all()
        );
        $this->assertSame(
            [$references['flight']->getKey(), $returnFlight->getKey()],
            $booking->fresh()->legs->pluck('flight_id')->all()
        );
    }

    private function createBookingReferences(): array
    {
        $bookingStatus = $this->createCategory('booking-status', [
            ['pending', 'Pending'],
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
            'pending' => $bookingStatus[0],
            'currency' => $currencyCategory[0],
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
