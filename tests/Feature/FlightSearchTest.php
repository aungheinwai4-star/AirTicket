<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Airport;
use App\Models\Country;
use App\Models\District;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\State;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlightSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $category = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'is_active' => true,
        ]);
        $activeStatus = MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'is_active' => true,
        ]);
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'flight-search-region',
            'name' => 'Yangon Region',
        ]);

        foreach ([
            'RGN' => 'Yangon',
            'MDL' => 'Mandalay',
            'NPT' => 'Nay Pyi Taw',
            'BKK' => 'Bangkok',
            'SIN' => 'Singapore',
            'KUL' => 'Kuala Lumpur',
            'DPS' => 'Denpasar Bali',
            'PEN' => 'Penang',
            'CGK' => 'Jakarta',
            'MNL' => 'Manila',
            'HKT' => 'Phuket',
        ] as $code => $name) {
            $this->createAirport($activeStatus, $country, $code, $name, $state);
        }
    }

    public function test_search_flights_anchor_targets_the_popular_flights_section(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="flights"', false)
            ->assertSee('Popular Flights from Yangon')
            ->assertSee('>Home</a>', false)
            ->assertSee('>Search Flights</a>', false)
            ->assertSee('>About Us</a>', false)
            ->assertSee('>Contact</a>', false);
    }

    public function test_popular_destination_image_returns_home_with_destination_selected(): void
    {
        $this->get(route('home', ['destination' => 'SIN']))
            ->assertOk()
            ->assertSee('flight-search')
            ->assertSee('roundTrip: true', false)
            ->assertSee('<option value="SIN" selected>', false);
    }

    public function test_searching_for_flights_displays_demo_results_for_the_selected_route(): void
    {
        $this->get(route('home', [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]))
            ->assertOk()
            ->assertSee('Yangon (RGN)')
            ->assertSee('Nay Pyi Taw (NPT)')
            ->assertSee('Select Departure Flight')
            ->assertSee(now()->addDay()->format('d M, D'))
            ->assertSee('Myanmar National Airlines')
            ->assertSee('Air KBZ')
            ->assertSee('No live airline inventory or payments are connected.');
    }

    public function test_search_accepts_a_swapped_route_between_supported_airports(): void
    {
        $this->get(route('home', [
            'from' => 'SIN',
            'to' => 'RGN',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]))
            ->assertOk()
            ->assertSee('Singapore (SIN)')
            ->assertSee('Yangon (RGN)')
            ->assertSee('Select Departure Flight');
    }

    public function test_search_accepts_a_popular_destination_card_route(): void
    {
        $this->get(route('home', [
            'from' => 'RGN',
            'to' => 'DPS',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]))
            ->assertOk()
            ->assertSee('Denpasar Bali (DPS)');
    }

    public function test_frontend_airport_choices_show_database_airport_names_and_codes(): void
    {
        $country = Country::query()->firstOrFail();
        $activeStatus = MasterDataItem::query()->where('key', 'active')->firstOrFail();
        $this->createAirport($activeStatus, $country, 'QXY', 'Custom Regional Airport');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<option value="QXY"', false)
            ->assertSee('Custom Regional Airport (QXY)');

        $this->get(route('home', [
            'from' => 'QXY',
            'to' => 'RGN',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]))
            ->assertOk()
            ->assertSee('Custom Regional Airport (QXY)');
    }

    public function test_search_rejects_a_route_with_matching_departure_and_destination(): void
    {
        $this->get(route('home', [
            'from' => 'RGN',
            'to' => 'RGN',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]))
            ->assertOk()
            ->assertSee('Please check your flight details:')
            ->assertDontSee('Select Departure Flight');
    }

    public function test_round_trip_search_requires_a_return_date(): void
    {
        $this->get(route('home', [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'round_trip',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]))
            ->assertOk()
            ->assertSee('Please check your flight details:')
            ->assertDontSee('Select Departure Flight');
    }

    public function test_selecting_a_flight_opens_the_passenger_details_step(): void
    {
        $this->get(route('flights.passenger-details', [
            'flight' => 'UB101',
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]))
            ->assertOk()
            ->assertSee('Passenger details')
            ->assertSee('Passenger 1')
            ->assertSee('ADD-ONS')
            ->assertSee('Payment')
            ->assertDontSee('Confirmation')
            ->assertSee('Passport details')
            ->assertDontSee('Frequent flyer details')
            ->assertDontSee('Log in to enjoy AIRNOVA benefits')
            ->assertDontSee('Enable two-factor authentication')
            ->assertSee('Contact details')
            ->assertDontSee('>Home</a>', false)
            ->assertDontSee('>Search Flights</a>', false)
            ->assertDontSee('>About Us</a>', false)
            ->assertDontSee('>Contact</a>', false)
            ->assertSee('Confirm passengers')
            ->assertSee('Email Address:')
            ->assertSee('Please review the passenger details before continuing to seat selection.')
            ->assertSee('EDIT')
            ->assertSee('NEXT: SEAT SELECTION');
    }

    public function test_seat_selection_shows_the_cabin_map_for_the_selected_flight(): void
    {
        $this->get(route('flights.seats', [
            'flight' => 'UB101',
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]))
            ->assertOk()
            ->assertSee('Select your seats')
            ->assertSee('Seat map')
            ->assertSee('Seat 41A')
            ->assertSee('Forward zone')
            ->assertSee('NEXT: ADD-ONS')
            ->assertSee(route('flights.add-ons'), false);
    }

    public function test_add_ons_step_displays_baggage_options_and_booking_summary(): void
    {
        $this->get(route('flights.add-ons', [
            'flight' => 'UB101',
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]))
            ->assertOk()
            ->assertSee('Add-ons')
            ->assertSee('Additional Baggage')
            ->assertSee('View Travel Benefits')
            ->assertSee('USD 37.50')
            ->assertSee('VIEW OPTIONS')
            ->assertSee('Cancel')
            ->assertSee('Confirm')
            ->assertSee('SKIP THIS STEP')
            ->assertSee('Next: Booking Review')
            ->assertDontSee('Your add-ons are ready')
            ->assertSee('baggage[0]', false)
            ->assertSee('No extra baggage');
    }

    public function test_baggage_is_selected_per_passenger_and_shown_in_the_payment_summary(): void
    {
        $bookingQuery = [
            'flight' => 'UB101',
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 2,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ];

        $this->post(route('flights.add-ons.store', $bookingQuery), [
            'baggage' => ['15kg', '20kg'],
        ])
            ->assertRedirect(route('flights.booking-review'))
            ->assertSessionHas('flight_checkout.baggageSelections', ['15kg', '20kg'])
            ->assertSessionHas('flight_checkout.baggageTotal', 87.5)
            ->assertSessionHas('flight_checkout.total', 231.5);

        $this->get(route('flights.booking-review'))
            ->assertOk()
            ->assertSee('Review your booking')
            ->assertSee('Booking Review')
            ->assertSee('Itinerary')
            ->assertSee('Passengers and flight-related add-ons')
            ->assertSee('Cost breakdown by passenger')
            ->assertSee('15 kg')
            ->assertSee('20 kg')
            ->assertSee('USD 231.50')
            ->assertSee('CONTINUE TO PAYMENT');

        $this->get(route('payment.select'))
            ->assertOk()
            ->assertSee('Booking summary')
            ->assertSee('Confirmation')
            ->assertSee('Credit / Debit card details')
            ->assertSee('Billing address')
            ->assertSee('Demo preview only')
            ->assertSee('CONFIRM PAYMENT')
            ->assertSee('15 kg')
            ->assertSee('20 kg')
            ->assertSee('USD 231.50');

        $this->post(route('payment.demo-confirmation'), ['terms' => '1'])
            ->assertRedirect(route('payment.confirmation'));

        $this->get(route('payment.confirmation'))
            ->assertOk()
            ->assertSee('Demo booking confirmation')
            ->assertSee('no payment was processed')
            ->assertSee('UB101')
            ->assertSee('Passenger 1')
            ->assertSee('Download E-Ticket')
            ->assertSee('USD 231.50');

        $this->get(route('payment.demo-ticket'))
            ->assertOk()
            ->assertDownload()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_skipping_add_ons_clears_baggage_selection_and_keeps_base_fare(): void
    {
        $this->post(route('flights.add-ons.store', [
            'flight' => 'UB101',
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]), [
            'skip_addons' => '1',
            'baggage' => ['15kg'],
        ])
            ->assertRedirect(route('flights.booking-review'))
            ->assertSessionHas('flight_checkout.baggageSelections', ['none'])
            ->assertSessionHas('flight_checkout.baggageTotal', 0)
            ->assertSessionHas('flight_checkout.total', 72);
    }

    public function test_booking_review_requires_add_ons_to_be_completed(): void
    {
        $this->get(route('flights.booking-review'))->assertNotFound();
    }

    public function test_add_ons_rejects_an_unknown_baggage_option(): void
    {
        $this->post(route('flights.add-ons.store', [
            'flight' => 'UB101',
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]), [
            'baggage' => ['unlisted-option'],
        ])->assertSessionHasErrors('baggage.0');
    }

    public function test_add_ons_step_rejects_an_invalid_flight(): void
    {
        $this->get(route('flights.add-ons', [
            'flight' => 'UNKNOWN',
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'Economy',
        ]))->assertNotFound();
    }

    public function test_first_class_seat_selection_shows_complimentary_suites(): void
    {
        $this->get(route('flights.seats', [
            'flight' => 'UB101',
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => date('Y-m-d'),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'First Class',
        ]))
            ->assertOk()
            ->assertSee('First Class cabin')
            ->assertSee('Each suite is complimentary.')
            ->assertSee('First Class suite 14A, complimentary')
            ->assertSee('First Class suite with console on the left')
            ->assertSee('Seat selection is optional.')
            ->assertDontSee('Seat 41A');
    }

    private function createAirport(
        MasterDataItem $status,
        Country $country,
        string $code,
        string $name,
        ?State $state = null
    ): Airport
    {
        $district = $state ? District::create([
            'state_id' => $state->id,
            'source_id' => 'flight-search-'.$code,
            'name' => $name,
        ]) : null;
        $address = Address::forceCreate([
            'addressable_type' => Airport::class,
            'addressable_id' => 0,
            'country_id' => $country->id,
            'state_id' => $state?->id,
            'district_id' => $district?->id,
            'address_line_1' => 'Airport Road',
            'is_default' => false,
        ]);
        $airport = Airport::create([
            'status_id' => $status->id,
            'address_id' => $address->id,
            'airport_code' => $code,
            'name' => $name,
            'timezone' => 'Asia/Yangon',
        ]);
        $address->forceFill(['addressable_id' => $airport->id])->save();

        return $airport;
    }
}
