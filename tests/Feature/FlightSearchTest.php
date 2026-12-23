<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\AddOn;
use App\Models\AddOnPriceRule;
use App\Models\AddOnRule;
use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Airport;
use App\Models\Airline;
use App\Models\Booking;
use App\Models\BookingLeg;
use App\Models\BookingLegFare;
use App\Models\BookingPassenger;
use App\Models\BookingSeat;
use App\Models\Country;
use App\Models\District;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Payment;
use App\Models\SeatHold;
use App\Models\State;
use App\Models\Ticket;
use App\Models\User;
use App\Services\BookingSeats;
use App\Services\CustomerSeatSelection;
use App\Services\StripeCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FlightSearchTest extends TestCase
{
    use RefreshDatabase;

    private MasterDataItem $activeStatus;
    private MasterDataItem $scheduledFlightStatus;
    private MasterDataItem $availableSeatStatus;
    private MasterDataItem $economyClass;
    private MasterDataItem $usdCurrency;
    private MasterDataItem $maleGender;
    private MasterDataItem $femaleGender;

    protected function setUp(): void
    {
        parent::setUp();

        $category = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'is_active' => true,
        ]);
        $this->activeStatus = MasterDataItem::create([
            'master_data_category_id' => $category->getKey(),
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'is_active' => true,
        ]);
        $this->scheduledFlightStatus = $this->createMasterDataItem('flight-status', 'scheduled', 'Scheduled');
        $this->availableSeatStatus = $this->createMasterDataItem('flight-seat-status', 'available', 'Available');
        $this->economyClass = $this->createMasterDataItem('seat-class', 'economy', 'Economy');
        $this->usdCurrency = $this->createMasterDataItem('currency', 'USD', 'USD');
        $this->maleGender = $this->createMasterDataItem('gender', 'male', 'Male');
        $this->femaleGender = $this->createMasterDataItem('gender', 'female', 'Female');
        $this->createMasterDataItem('booking-status', 'pending', 'Pending');
        foreach ([
            'mr' => 'Mr',
            'ms' => 'Ms',
        ] as $key => $value) {
            $this->createMasterDataItem('passenger-title', $key, $value);
        }
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $state = State::create([
            'country_id' => $country->getKey(),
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
            $this->createAirport($this->activeStatus, $country, $code, $name, $state);
        }
    }

    public function test_search_flights_anchor_targets_the_popular_flights_section(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="flights"', false)
            ->assertSee('Popular Destinations from')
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

    public function test_searching_for_flights_displays_database_results_and_fares_for_the_selected_route(): void
    {
        $departureDate = now()->addDay()->toDateString();
        $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departureDate);
        $this->createBookableFlight('RGN', 'NPT', 'K7', 'K7230', $departureDate);

        $this->get(route('home', [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departureDate,
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
        ]))
            ->assertOk()
            ->assertSee('Yangon')
            ->assertSee('(RGN)')
            ->assertSee('Nay Pyi Taw')
            ->assertSee('(NPT)')
            ->assertSee('Select Departure Flight')
            ->assertSee(Carbon::parse($departureDate)->format('d M, D'))
            ->assertSee('Myanmar National Airlines')
            ->assertSee('Air KBZ')
            ->assertSee('Flight UB101')
            ->assertSee('USD 115.00')
            ->assertDontSee('>Home</a>', false)
            ->assertDontSee('>Search Flights</a>', false)
            ->assertDontSee('>About Us</a>', false)
            ->assertDontSee('>Contact</a>', false)
            ->assertDontSee('demo fares');
    }

    public function test_date_navigation_loads_flight_results_for_the_previous_and_next_day(): void
    {
        $departureDate = now()->addDays(2);
        $previousDate = $departureDate->copy()->subDay();
        $nextDate = $departureDate->copy()->addDay();
        $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-PREV', $previousDate->toDateString());
        $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-NEXT', $nextDate->toDateString());
        $search = [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departureDate->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
        ];

        $this->get(route('home', $search))
            ->assertOk()
            ->assertSee('aria-label="Previous day"', false)
            ->assertSee('aria-label="Next day"', false)
            ->assertSee('depart_date='.$previousDate->toDateString(), false)
            ->assertSee('depart_date='.$nextDate->toDateString(), false)
            ->assertSee('date_window_start='.$departureDate->toDateString(), false);

        $this->get(route('home', array_merge($search, [
            'depart_date' => $previousDate->toDateString(),
            'date_window_start' => $previousDate->toDateString(),
        ])))
            ->assertOk()
            ->assertSee('Flight UB-PREV');

        $nextDateResponse = $this->get(route('home', array_merge($search, [
            'depart_date' => $nextDate->toDateString(),
            'date_window_start' => $departureDate->toDateString(),
        ])));

        $nextDateResponse
            ->assertOk()
            ->assertSee('aria-current="date"', false)
            ->assertSee('border-2 border-[#1265d8] bg-sky-100 text-slate-900', false)
            ->assertSee('Flight UB-NEXT');

        $this->assertMatchesRegularExpression(
            '/<a\s+href="[^"]*depart_date='.$nextDate->toDateString().'[^"]*"\s+class="[^"]*border-2[^"]*"\s+aria-current="date"\s*>.*?'
                .preg_quote(Carbon::parse($nextDate)->format('d M, D'), '/')
                .'.*?<\/a>/s',
            $nextDateResponse->getContent()
        );
    }

    public function test_round_trip_date_navigation_keeps_the_return_date_aligned(): void
    {
        $departureDate = now()->addDays(2);
        $returnDate = $departureDate->copy()->addDays(4);

        $this->get(route('home', [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departureDate->toDateString(),
            'return_date' => $returnDate->toDateString(),
            'trip_type' => 'round_trip',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
        ]))
            ->assertOk()
            ->assertSee(
                'depart_date='.$departureDate->copy()->addDay()->toDateString()
                    .'&amp;return_date='.$returnDate->copy()->addDay()->toDateString(),
                false
            );
    }

    public function test_search_shows_scheduled_flights_without_complete_booking_data_as_unavailable(): void
    {
        $departureDate = now()->addDay()->toDateString();
        $missingFareFlight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB102', $departureDate);
        $missingFareFlight->fares()->delete();
        $this->createBookableFlight('RGN', 'NPT', 'K7', 'K7231', $departureDate, 0);

        $this->get(route('home', [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departureDate,
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
        ]))
            ->assertOk()
            ->assertSee('Flight UB102')
            ->assertSee('Flight K7231')
            ->assertSee('Price unavailable')
            ->assertSee('No active fare is configured for this cabin.')
            ->assertSee('Not enough available seats for the selected passengers.')
            ->assertSee('aria-disabled="true"', false)
            ->assertSee('Select Flight');

        try {
            app(\App\Services\Flights::class)->selectedCustomerFlights([
                'from' => 'RGN',
                'to' => 'NPT',
                'depart_date' => $departureDate,
                'trip_type' => 'one_way',
                'adults' => 1,
                'children' => 0,
                'cabin' => 'economy',
                'outbound_flight_id' => $missingFareFlight->getKey(),
            ]);

            $this->fail('A flight without an active fare must not be selectable.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'The selected departure flight is no longer available for booking.',
                $exception->errors()['outbound_flight_id'][0]
            );
        }
    }

    public function test_existing_flights_with_legacy_active_status_remain_searchable(): void
    {
        $departureDate = now()->addDay()->toDateString();
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB103', $departureDate);
        $flight->update(['status_id' => $this->activeStatus->getKey()]);

        $this->get(route('home', [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departureDate,
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
        ]))
            ->assertOk()
            ->assertSee('Flight UB103')
            ->assertSee('USD 115.00');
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
            'cabin' => 'economy',
        ]))
            ->assertOk()
            ->assertSee('Singapore')
            ->assertSee('(SIN)')
            ->assertSee('Yangon')
            ->assertSee('(RGN)')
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
            'cabin' => 'economy',
        ]))
            ->assertOk()
            ->assertSee('Denpasar Bali')
            ->assertSee('(DPS)');
    }

    public function test_frontend_airport_choices_show_database_airport_names_and_codes(): void
    {
        $country = Country::query()->firstOrFail();
        $activeStatus = MasterDataItem::query()->where('key', 'active')->firstOrFail();
        $this->createAirport($activeStatus, $country, 'QXY', 'Custom Regional Airport');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<option value="QXY"', false)
            ->assertSee('Custom Regional Airport')
            ->assertSee('(QXY)');

        $this->get(route('home', [
            'from' => 'QXY',
            'to' => 'RGN',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
        ]))
            ->assertOk()
            ->assertSee('Custom Regional Airport')
            ->assertSee('(QXY)');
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
            'cabin' => 'economy',
        ]))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('to');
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
            'cabin' => 'economy',
        ]))
            ->assertRedirect(route('home'))
            ->assertSessionHasErrors('return_date');
    }

    public function test_selecting_a_flight_opens_the_passenger_details_step(): void
    {
        $user = User::factory()->create();
        $flight = $this->createBookableFlight(
            'RGN',
            'NPT',
            'UB',
            'UB101',
            now()->addDay()->toDateString()
        );

        $this->actingAs($user)->get(route('flights.passenger-details', [
            'outbound_flight_id' => $flight->getKey(),
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => now()->addDay()->toDateString(),
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
        ]))
            ->assertOk()
            ->assertSee('Passenger details')
            ->assertSee('Passenger 1')
            ->assertSee('ADD-ONS')
            ->assertSee('Payment')
            ->assertSee('Confirmation')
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

    public function test_seat_selection_back_link_restores_search_criteria_from_booking(): void
    {
        $departDate = now()->addDays(3)->toDateString();
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departDate);
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $booking = $bookingData['booking'];
        $bookingData['passenger']->update(['passenger_type' => 'adult']);

        $expectedSearch = [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departDate,
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
        ];
        $passengerDetailsUrl = route('flights.passenger-details', array_merge($expectedSearch, [
            'booking_id' => $booking->getKey(),
            'outbound_flight_id' => $flight->getKey(),
        ]));

        $this->actingAs($user)
            ->get(route('flights.seats', ['booking_id' => $booking->getKey()]))
            ->assertOk()
            ->assertSee($passengerDetailsUrl);

        $this->actingAs($user)
            ->get($passengerDetailsUrl)
            ->assertOk()
            ->assertSee('Passenger details');
    }

    public function test_flight_selection_requires_search_criteria_when_only_a_flight_id_is_provided(): void
    {
        $flight = $this->createBookableFlight(
            'RGN',
            'NPT',
            'UB',
            'UB101',
            now()->addDay()->toDateString()
        );

        $this->get(route('flights.passenger-details', [
            'outbound_flight_id' => $flight->getKey(),
        ]))
            ->assertSessionHasErrors([
                'from',
                'to',
                'depart_date',
                'trip_type',
                'adults',
                'children',
                'infants',
                'cabin',
            ]);
    }

    public function test_round_trip_selection_requires_departure_before_return_and_submits_both_flights(): void
    {
        $departDate = now()->addDay()->toDateString();
        $returnDate = now()->addDays(3)->toDateString();
        $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departDate);
        $this->createBookableFlight('NPT', 'RGN', 'UB', 'UB102', $returnDate);

        $this->get(route('home', [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departDate,
            'return_date' => $returnDate,
            'trip_type' => 'round_trip',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
        ]))
            ->assertOk()
            ->assertSee("tripType: 'round_trip'", false)
            ->assertSee('selectOutbound(', false)
            ->assertSee('selectReturn(', false)
            ->assertSee('Please select a departure flight before selecting a return flight.', false)
            ->assertSee('name="outbound_flight_id"', false)
            ->assertSee('name="return_flight_id"', false);
    }

    public function test_round_trip_passenger_details_receives_both_flight_ids(): void
    {
        $departDate = now()->addDay()->toDateString();
        $returnDate = now()->addDays(3)->toDateString();
        $outbound = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departDate);
        $return = $this->createBookableFlight('NPT', 'RGN', 'UB', 'UB102', $returnDate);

        $this->actingAs(User::factory()->create())
            ->get(route('flights.passenger-details', [
                'from' => 'RGN',
                'to' => 'NPT',
                'depart_date' => $departDate,
                'return_date' => $returnDate,
                'trip_type' => 'round_trip',
                'adults' => 1,
                'children' => 0,
                'infants' => 0,
                'cabin' => 'economy',
                'outbound_flight_id' => $outbound->getKey(),
                'return_flight_id' => $return->getKey(),
            ]))
            ->assertOk()
            ->assertSee('UB101')
            ->assertSee('UB102')
            ->assertSee('name="outbound_flight_id" value="'.$outbound->getKey().'"', false)
            ->assertSee('name="return_flight_id" value="'.$return->getKey().'"', false);
    }

    public function test_round_trip_selection_rejects_missing_return_and_same_flight(): void
    {
        $departDate = now()->addDay()->toDateString();
        $returnDate = now()->addDays(3)->toDateString();
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departDate);
        $criteria = [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departDate,
            'return_date' => $returnDate,
            'trip_type' => 'round_trip',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
            'outbound_flight_id' => $flight->getKey(),
        ];

        $this->get(route('flights.passenger-details', $criteria))
            ->assertSessionHasErrors('return_flight_id');

        $this->get(route('flights.passenger-details', [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departDate,
            'return_date' => $returnDate,
            'trip_type' => 'round_trip',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
            'return_flight_id' => $flight->getKey(),
        ]))
            ->assertSessionHasErrors('outbound_flight_id');

        $this->get(route('flights.passenger-details', array_merge($criteria, [
            'return_flight_id' => $flight->getKey(),
        ])))
            ->assertSessionHasErrors('return_flight_id');
    }

    public function test_round_trip_selection_rejects_flights_outside_requested_route_and_dates(): void
    {
        $departDate = now()->addDay()->toDateString();
        $returnDate = now()->addDays(3)->toDateString();
        $outbound = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departDate);
        $wrongRoute = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB103', $returnDate);
        $wrongDate = $this->createBookableFlight('NPT', 'RGN', 'UB', 'UB104', $departDate);

        foreach ([$wrongRoute, $wrongDate] as $invalidReturn) {
            try {
                app(\App\Services\Flights::class)->selectedCustomerFlights([
                    'from' => 'RGN',
                    'to' => 'NPT',
                    'depart_date' => $departDate,
                    'return_date' => $returnDate,
                    'trip_type' => 'round_trip',
                    'adults' => 1,
                    'children' => 0,
                    'cabin' => 'economy',
                    'outbound_flight_id' => $outbound->getKey(),
                    'return_flight_id' => $invalidReturn->getKey(),
                ]);

                $this->fail('A return flight outside the requested route or date must not be selectable.');
            } catch (ValidationException $exception) {
                $this->assertSame(
                    'The selected return flight is no longer available for booking.',
                    $exception->errors()['return_flight_id'][0]
                );
            }
        }
    }

    public function test_customer_submission_persists_round_trip_passengers_and_leg_fares(): void
    {
        $departDate = now()->addDay()->toDateString();
        $returnDate = now()->addDays(3)->toDateString();
        $outbound = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departDate, 2);
        $return = $this->createBookableFlight('NPT', 'RGN', 'UB', 'UB102', $returnDate, 2);
        $user = User::factory()->create();

        $criteria = [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departDate,
            'return_date' => $returnDate,
            'trip_type' => 'round_trip',
            'adults' => 1,
            'children' => 1,
            'infants' => 0,
            'cabin' => 'economy',
            'outbound_flight_id' => $outbound->getKey(),
            'return_flight_id' => $return->getKey(),
        ];

        $response = $this->actingAs($user)
            ->post(route('flights.passenger-details.store'), array_merge($criteria, [
                'passengers' => [
                    [
                        'title' => 'mr',
                        'first_name' => 'Alex',
                        'last_name' => 'Passenger',
                        'date_of_birth' => Carbon::parse($departDate)->subYears(30)->toDateString(),
                        'gender' => 'male',
                        'nationality' => 'MM',
                        'passport_number' => 'P123456',
                        'passport_issue_place' => 'Yangon',
                        'passport_expiry' => now()->addYears(5)->toDateString(),
                    ],
                    [
                        'title' => 'ms',
                        'first_name' => 'Casey',
                        'last_name' => 'Passenger',
                        'date_of_birth' => Carbon::parse($departDate)->subYears(5)->toDateString(),
                        'gender' => 'female',
                        'nationality' => 'MM',
                        'passport_number' => 'P654321',
                        'passport_issue_place' => 'Yangon',
                        'passport_expiry' => now()->addYears(5)->toDateString(),
                    ],
                ],
                'contact' => [
                    'email' => 'contact@example.test',
                    'phone_country_code' => '+95',
                    'phone' => '123456789',
                    'updates' => 'sms',
                    'marketing' => '1',
                ],
            ]));

        $booking = Booking::query()->with(['legs', 'passengers'])->firstOrFail();
        $redirectSearch = array_diff_key($criteria, [
            'outbound_flight_id' => true,
            'return_flight_id' => true,
        ]);
        $response->assertRedirect(route('flights.seats', array_merge($redirectSearch, [
            'booking_id' => $booking->getKey(),
            'flight' => 'UB101',
        ])))->assertSessionHas('status');

        $this->actingAs($user)
            ->get(route('flights.seats', array_merge($redirectSearch, [
                'booking_id' => $booking->getKey(),
                'flight' => 'UB101',
            ])))
            ->assertOk()
            ->assertSee('Outbound · UB101')
            ->assertSee('Return · UB102')
            ->assertSee('1A')
            ->assertSee(route('flights.passenger-details', array_merge($redirectSearch, [
                'booking_id' => $booking->getKey(),
                'outbound_flight_id' => $outbound->getKey(),
                'return_flight_id' => $return->getKey(),
            ])));

        $this->assertSame((int) $user->getKey(), (int) $booking->user_id);
        $this->assertSame('460.00', $booking->total_amount);
        $this->assertSame('contact@example.test', $booking->getAttribute('contact_email'));
        $this->assertCount(2, $booking->legs);
        $this->assertCount(2, $booking->passengers);
        $this->assertDatabaseCount('booking_leg_fares', 4);
        $this->assertDatabaseHas('booking_passengers', [
            'booking_id' => $booking->getKey(),
            'passenger_type' => 'adult',
            'first_name' => 'Alex',
            'passport_issue_place' => 'Yangon',
        ]);
    }

    public function test_invalid_passenger_details_show_inline_errors_and_preserve_input(): void
    {
        $departDate = now()->addDays(3)->toDateString();
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departDate);
        $criteria = [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departDate,
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
            'outbound_flight_id' => $flight->getKey(),
        ];
        $pageUrl = route('flights.passenger-details', $criteria);

        $validPayload = array_merge($criteria, [
            'passengers' => [[
                'first_name' => 'Taylor',
                'last_name' => 'Passenger',
                'date_of_birth' => Carbon::parse($departDate)->subYears(30)->toDateString(),
                'gender' => 'male',
                'nationality' => 'MM',
                'passport_number' => 'P123456',
                'passport_issue_place' => 'Yangon',
                'passport_expiry' => now()->addYears(5)->toDateString(),
            ]],
            'contact' => [
                'phone_country_code' => '+95',
                'phone' => '987654321',
                'updates' => 'sms',
            ],
        ]);
        $invalidPayload = $validPayload;
        $invalidPayload['passengers'][0] = array_merge($invalidPayload['passengers'][0], [
            'first_name' => '',
            'last_name' => '',
            'date_of_birth' => '',
            'gender' => '',
            'nationality' => '',
            'passport_number' => '',
            'passport_issue_place' => '',
            'passport_expiry' => '',
        ]);
        $invalidPayload['contact']['phone'] = '';

        $response = $this->from($pageUrl)->post(route('flights.passenger-details.store'), $invalidPayload);

        $response->assertRedirect($pageUrl)
            ->assertSessionHasErrors([
                'passengers.0.first_name',
                'passengers.0.last_name',
                'passengers.0.date_of_birth',
                'passengers.0.gender',
                'passengers.0.nationality',
                'passengers.0.passport_number',
                'passengers.0.passport_issue_place',
                'passengers.0.passport_expiry',
                'contact.phone',
            ]);

        $this->get($pageUrl)
            ->assertOk()
            ->assertSee('data-validation-for="passengers.0.first_name"', false)
            ->assertSee('data-validation-for="passengers.0.last_name"', false)
            ->assertSee('data-validation-for="passengers.0.date_of_birth"', false)
            ->assertSee('data-validation-for="passengers.0.gender"', false)
            ->assertSee('data-validation-for="passengers.0.nationality"', false)
            ->assertSee('data-validation-for="passengers.0.passport_number"', false)
            ->assertSee('data-validation-for="passengers.0.passport_issue_place"', false)
            ->assertSee('data-validation-for="passengers.0.passport_expiry"', false)
            ->assertSee('data-validation-for="contact.phone"', false)
            ->assertSee('Please enter your first name.')
            ->assertSee('please enter your last name.')
            ->assertSee('Please enter your date of birth.')
            ->assertSee('Please select your nationality.')
            ->assertSee('Please enter your passport number.')
            ->assertSee('Please enter the passport place of issue.')
            ->assertSee('Please enter your passport expiry date.')
            ->assertSee('Please enter your mobile number.')
            ->assertSee('value="+95"', false)
            ->assertSee('Myanmar (+95)');

        $response = $this->post(route('flights.passenger-details.store'), $validPayload);
        $booking = Booking::query()->latest('id')->firstOrFail();
        $redirectSearch = array_diff_key($criteria, ['outbound_flight_id' => true]);
        $response->assertRedirect(route('flights.seats', array_merge($redirectSearch, [
            'booking_id' => $booking->getKey(),
            'flight' => 'UB101',
        ])));
    }

    public function test_invalid_name_phone_and_passport_expiry_are_rejected_independently(): void
    {
        $departDate = now()->addDays(3)->toDateString();
        $returnDate = now()->addDays(6)->toDateString();
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departDate);
        $returnFlight = $this->createBookableFlight('NPT', 'RGN', 'UB', 'UB102', $returnDate);
        $criteria = [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departDate,
            'return_date' => $returnDate,
            'trip_type' => 'round_trip',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
            'outbound_flight_id' => $flight->getKey(),
            'return_flight_id' => $returnFlight->getKey(),
        ];
        $payload = array_merge($criteria, [
            'passengers' => [[
                'first_name' => 'Taylor7',
                'last_name' => 'Passenger',
                'date_of_birth' => Carbon::parse($departDate)->subYears(30)->toDateString(),
                'gender' => 'male',
                'nationality' => 'MM',
                'passport_number' => 'P123456',
                'passport_issue_place' => 'Yangon',
                'passport_expiry' => now()->addDays(4)->toDateString(),
            ]],
            'contact' => [
                'phone_country_code' => '+95',
                'phone' => '123',
                'updates' => 'sms',
            ],
        ]);

        $pageUrl = route('flights.passenger-details', $criteria);
        $this->from($pageUrl)
            ->post(route('flights.passenger-details.store'), $payload)
            ->assertSessionHasErrors([
                'passengers.0.first_name' => 'Please enter a valid first name.',
                'passengers.0.passport_expiry' => 'Passport expiry date must be on or after the last flight date.',
                'contact.phone' => 'Please enter a valid mobile number.',
            ])
            ->assertSessionDoesntHaveErrors([
                'passengers.0.last_name',
                'passengers.0.date_of_birth',
                'passengers.0.nationality',
                'passengers.0.passport_number',
                'passengers.0.passport_issue_place',
            ]);

        $this->get($pageUrl)
            ->assertOk()
            ->assertSee('Please enter a valid first name.')
            ->assertSee('Passport expiry date must be on or after the last flight date.')
            ->assertSee('Please enter a valid mobile number.');
    }

    public function test_passenger_details_preserves_the_no_mobile_option(): void
    {
        $departDate = now()->addDays(3)->toDateString();
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departDate);
        $criteria = [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departDate,
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
            'outbound_flight_id' => $flight->getKey(),
        ];

        $response = $this->post(route('flights.passenger-details.store'), array_merge($criteria, [
            'passengers' => [[
                'first_name' => 'Taylor',
                'last_name' => 'Passenger',
                'date_of_birth' => Carbon::parse($departDate)->subYears(30)->toDateString(),
                'gender' => 'male',
                'nationality' => 'MM',
                'passport_number' => 'P123456',
                'passport_issue_place' => 'Yangon',
                'passport_expiry' => now()->addYears(5)->toDateString(),
            ]],
            'contact' => [
                'no_mobile' => '1',
                'updates' => 'sms',
            ],
        ]));

        $booking = Booking::query()->latest('id')->firstOrFail();
        $response->assertRedirect(route('flights.seats', array_merge(
            array_diff_key($criteria, ['outbound_flight_id' => true]),
            ['booking_id' => $booking->getKey(), 'flight' => 'UB101']
        )));
    }

    public function test_returning_to_passenger_details_restores_and_updates_the_existing_booking(): void
    {
        $departDate = now()->addDays(3)->toDateString();
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departDate);
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $booking = $bookingData['booking'];
        $booking->update([
            'status_id' => MasterDataItem::query()
                ->where('key', 'pending')
                ->whereHas('category', fn ($query) => $query->where('key', 'booking-status'))
                ->firstOrFail()
                ->getKey(),
        ]);
        $booking->update([
            'contact_phone_country_code' => '+95',
            'contact_phone' => '123456789',
            'contact_updates' => 'whatsapp',
            'marketing_opt_in' => true,
        ]);
        $bookingData['passenger']->update([
            'title' => 'mr',
            'has_no_given_name' => false,
            'passenger_type' => 'adult',
            'first_name' => 'Alex',
            'last_name' => 'Passenger',
            'date_of_birth' => '1990-01-01',
            'passport_number' => 'P123456',
            'passport_issue_place' => 'Yangon',
            'passport_expiry' => now()->addYears(5)->toDateString(),
            'nationality' => 'MM',
        ]);
        $criteria = [
            'from' => 'RGN',
            'to' => 'NPT',
            'depart_date' => $departDate,
            'trip_type' => 'one_way',
            'adults' => 1,
            'children' => 0,
            'infants' => 0,
            'cabin' => 'economy',
            'outbound_flight_id' => $flight->getKey(),
            'booking_id' => $booking->getKey(),
        ];

        $this->actingAs(User::factory()->create())
            ->get(route('flights.passenger-details', $criteria))
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('flights.passenger-details', $criteria))
            ->assertOk()
            ->assertSee('value="Alex"', false)
            ->assertSee('value="Passenger"', false)
            ->assertSee('value="mr" selected', false)
            ->assertSee('value="1990-01-01"', false)
            ->assertSee('value="male" checked', false)
            ->assertSee('value="MM" selected', false)
            ->assertSee('value="P123456"', false)
            ->assertSee('value="Yangon"', false)
            ->assertSee('value="+95"', false)
            ->assertSee('name="booking_id" value="'.$booking->getKey().'"', false);

        $this->post(route('flights.passenger-details.store'), array_merge($criteria, [
            'passengers' => [[
                'title' => 'mr',
                'first_name' => 'Taylor',
                'last_name' => 'Passenger',
                'date_of_birth' => '1990-01-01',
                'gender' => 'male',
                'nationality' => 'MM',
                'passport_number' => 'P654321',
                'passport_issue_place' => 'Mandalay',
                'passport_expiry' => now()->addYears(5)->toDateString(),
            ]],
            'contact' => [
                'phone_country_code' => '+95',
                'phone' => '987654321',
                'updates' => 'sms',
            ],
        ]))->assertRedirect(route('flights.seats', array_merge(
            array_diff_key($criteria, ['booking_id' => true, 'outbound_flight_id' => true]),
            ['booking_id' => $booking->getKey(), 'flight' => 'UB101']
        )));

        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseHas('booking_passengers', [
            'id' => $bookingData['passenger']->getKey(),
            'first_name' => 'Taylor',
            'passport_number' => 'P654321',
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->getKey(),
            'contact_phone' => '987654321',
            'contact_updates' => 'sms',
        ]);

        $this->get(route('flights.seats', array_merge($criteria, ['flight' => 'UB101'])))
            ->assertOk()
            ->assertSee(route('flights.passenger-details', $criteria));
    }

    public function test_customer_add_on_flow_uses_database_rules_saves_per_passenger_and_reaches_payment_total(): void
    {
        $departureDate = now()->addDays(2)->toDateString();
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB101', $departureDate);
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $addonType = $this->createMasterDataItem('add-on-type', 'meal', 'Meal');
        $addon = AddOn::create([
            'airline_id' => $flight->airline_id,
            'add_on_type_id' => $addonType->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'status_id' => $this->activeStatus->getKey(),
            'name' => 'Customer Test Meal',
            'code' => 'CUSTOMER-TEST-MEAL',
            'description' => 'Meal selected from the database.',
            'price' => '20.00',
            'is_active' => true,
        ]);
        $availabilityRule = AddOnRule::create(['add_on_id' => $addon->getKey(), 'promo_fares' => false]);
        $availabilityRule->cabins()->attach($this->economyClass->getKey());
        AddOnPriceRule::create([
            'add_on_id' => $addon->getKey(),
            'airline_id' => $flight->airline_id,
            'price' => '12.50',
            'effective_from' => now()->subDay()->toDateString(),
            'effective_to' => $departureDate,
            'status_id' => $this->activeStatus->getKey(),
        ]);
        $bookingId = (int) $bookingData['booking']->getKey();
        $passengerId = (int) $bookingData['passenger']->getKey();

        $this->actingAs($user)
            ->get(route('flights.add-ons', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('Customer Test Meal')
            ->assertSee('12.50')
            ->assertDontSee('37.50')
            ->assertSee('selections['.$passengerId.']['.$addon->getKey().']', false);

        $this->post(route('flights.add-ons.store'), [
            'booking_id' => $bookingId,
            'selections' => [$passengerId => [$addon->getKey() => 1]],
        ])->assertRedirect(route('flights.booking-review', ['booking_id' => $bookingId]));

        $this->assertDatabaseHas('booking_add_ons', [
            'booking_passenger_id' => $passengerId,
            'add_on_id' => $addon->getKey(),
            'quantity' => 1,
            'unit_price' => '12.50',
            'total_price' => '12.50',
        ]);
        $this->assertSame('127.50', $bookingData['booking']->fresh()->total_amount);

        $this->get(route('flights.booking-review', ['booking_id' => $bookingId]))
            ->assertOk()->assertSee('Customer Test Meal')->assertSee('12.50')->assertSee('127.50');
        $this->get(route('payment.select', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('Customer Test Meal')
            ->assertSee('12.50')
            ->assertSee('127.50')
            ->assertSee('Stripe Payment (Test)')
            ->assertSee('KBZ Pay (Test)')
            ->assertDontSee('Credit / debit card details');

        $this->createBookingSeatForPassenger($flight, $bookingData['passenger']);
        $bookingData['booking']->update(['total_amount' => '127.50']);
        $this->createMasterDataItem('payment-status', 'paid', 'Paid');
        $this->createMasterDataItem('payment-method', 'stripe-card', 'Stripe Card');
        $this->createMasterDataItem('booking-status', 'confirmed', 'Confirmed');
        $this->createMasterDataItem('ticket-status', 'issued', 'Issued');

        $stripeCheckout = \Mockery::mock(StripeCheckout::class);
        $createdSession = new \Stripe\Checkout\Session('cs_test_123');
        $createdSession->url = 'https://checkout.stripe.test/session';
        $stripeCheckout->shouldReceive('createSession')
            ->once()
            ->with(\Mockery::on(function (array $parameters): bool {
                return str_contains($parameters['success_url'], 'session_id={CHECKOUT_SESSION_ID}')
                    && ! str_contains($parameters['success_url'], '%7BCHECKOUT_SESSION_ID%7D');
            }))
            ->andReturn($createdSession);
        $completedSession = new \Stripe\Checkout\Session('cs_test_123');
        $completedSession->status = 'complete';
        $completedSession->payment_status = 'paid';
        $completedSession->payment_intent = 'pi_test_123';
        $completedSession->amount_total = 12750;
        $completedSession->currency = 'usd';
        $completedSession->client_reference_id = (string) $bookingId;
        $completedSession->metadata = [
            'booking_id' => (string) $bookingId,
            'customer_id' => (string) $user->getKey(),
        ];
        $stripeCheckout->shouldReceive('retrieveSession')
            ->twice()
            ->with('cs_test_123')
            ->andReturn($completedSession);
        $this->app->instance(StripeCheckout::class, $stripeCheckout);

        $this->post(route('payment.process'), [
            'gateway' => 'stripe',
            'terms' => '1',
            'booking_id' => $bookingId,
        ])
            ->assertRedirect('https://checkout.stripe.test/session');

        $this->withSession([
            'stripe_test_payment' => [
                'booking_id' => $bookingId,
                'session_id' => 'cs_test_123',
            ],
        ])
            ->get(route('payment.success', [
            'gateway' => 'stripe',
            'session_id' => 'cs_test_123',
            ]))
            ->assertRedirect(route('payment.confirmation', ['booking_id' => $bookingId]));

        $this->withSession([
            'stripe_test_payment' => [
                'booking_id' => $bookingId,
                'session_id' => 'cs_test_123',
            ],
        ])
            ->get(route('payment.success', [
                'gateway' => 'stripe',
                'session_id' => 'cs_test_123',
            ]))
            ->assertRedirect(route('payment.confirmation', ['booking_id' => $bookingId]));

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $bookingId,
            'transaction_reference' => 'cs_test_123',
            'gateway_transaction_id' => 'pi_test_123',
            'amount' => '127.50',
            'payment_status_id' => MasterDataItem::query()->where('key', 'paid')->firstOrFail()->getKey(),
        ]);
        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status_id' => MasterDataItem::query()->where('key', 'confirmed')->firstOrFail()->getKey(),
        ]);

        $this->get(route('payment.confirmation', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('Customer Test Meal')
            ->assertSee('127.50')
            ->assertSee('Payment confirmed')
            ->assertSee('pi_test_123')
            ->assertSee('USD')
            ->assertSee('Paid')
            ->assertSee('Your E-Tickets')
            ->assertSee('ETK')
            ->assertSee('Confirmed');
    }

    public function test_customer_booking_list_shows_only_the_signed_in_customers_bookings(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-MY-BOOKINGS', now()->addDays(2)->toDateString());
        $customer = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $customerBooking = $this->createCustomerBooking($flight, $customer)['booking'];
        $otherBooking = $this->createCustomerBooking($flight, $otherCustomer)['booking'];

        $this->actingAs($customer)
            ->get(route('customer.bookings.index'))
            ->assertOk()
            ->assertSee('My Bookings')
            ->assertSee('My bookings')
            ->assertSee($customerBooking->booking_reference)
            ->assertSee('UB-MY-BOOKINGS')
            ->assertDontSee($otherBooking->booking_reference);
    }

    public function test_seat_selection_shows_database_seats_only_to_the_booking_owner(): void
    {
        $flight = $this->createBookableFlight(
            'RGN',
            'NPT',
            'UB',
            'UB101',
            now()->addDay()->toDateString()
        );
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);

        $this->actingAs($user)
            ->get(route('flights.seats', ['booking_id' => $bookingData['booking']->getKey()]))
            ->assertOk()
            ->assertSee('Select your seats')
            ->assertSee('Seat map')
            ->assertSee('1A')
            ->assertSee('Economy')
            ->assertSee('SAVE SEATS &amp; CONTINUE', false);

        $anotherUser = User::factory()->create();
        $this->actingAs($anotherUser)
            ->get(route('flights.seats', ['booking_id' => $bookingData['booking']->getKey()]))
            ->assertForbidden();
    }

    public function test_stripe_payment_rejects_invalid_session_id(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB201', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $this->createBookingSeatForPassenger($flight, $bookingData['passenger']);

        $this->actingAs($user)
            ->withSession([
                'stripe_test_payment' => [
                    'booking_id' => $bookingId,
                    'session_id' => 'cs_different',
                ],
            ])
            ->get(route('payment.success', [
                'gateway' => 'stripe',
                'session_id' => 'cs_test_invalid',
            ]))
            ->assertRedirect(route('payment.select'))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_seat_hold_expired_route_requires_booking_ownership(): void
    {
        $this->get(route('flights.seat-hold-expired', ['booking_id' => 1]))
            ->assertNotFound();
    }

    public function test_guest_can_expire_a_hold_only_with_the_booking_session_token(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-GUEST-EXPIRED-HOLD', now()->addDay()->toDateString());
        $bookingData = $this->createCustomerBooking($flight, User::factory()->create());
        $booking = $bookingData['booking'];
        $bookingId = (int) $booking->getKey();
        $guestToken = 'guest-expiration-access-token';
        $booking->update([
            'user_id' => null,
            'guest_access_token' => hash('sha256', $guestToken),
        ]);
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        $hold = SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => null,
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->subMinute(),
        ]);

        $this->getJson(route('flights.seat-hold-expired', ['booking_id' => $bookingId]))
            ->assertNotFound();

        $this->withSession(['customer_booking_token' => $guestToken])
            ->getJson(route('flights.seat-hold-expired', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertJson(['status' => 'expired']);

        $this->get(route('flights.seats', [
            'booking_id' => $bookingId,
            'seat_hold_expired' => 1,
        ]))
            ->assertOk()
            ->assertViewIs('flights.seat-selection')
            ->assertSee('Seat Hold Expired');

        $this->assertDatabaseMissing('seat_holds', ['id' => $hold->getKey()]);
        $this->assertSame('available', $flightSeat->fresh()->status->key);
    }

    public function test_expired_holds_do_not_supply_countdown_data_to_customer_pages(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-EXPIRED-COUNTDOWN-DATA', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $hold = SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => $user->getKey(),
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'expires_at' => now()->subMinute(),
        ]);
        $expiredTimestamp = $hold->expires_at->getTimestamp() * 1000;

        $this->actingAs($user)
            ->get(route('flights.seats', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('data-hold-expires-at=""', false);

        $this->get(route('flights.add-ons', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('data-hold-expires-at=""', false)
            ->assertDontSee('data-hold-expires-at="'.$expiredTimestamp.'"', false);
    }

    public function test_scheduled_cleanup_releases_only_expired_holds_and_preserves_protected_bookings(): void
    {
        $flight = $this->createBookableFlight(
            'RGN',
            'NPT',
            'UB',
            'UB-SCHEDULED-HOLD-CLEANUP',
            now()->addDay()->toDateString(),
            4
        );
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $booking = $bookingData['booking'];
        $passengerTwo = $this->addPassengerToCustomerBooking($bookingData, $flight, 2);
        $flightSeats = FlightSeat::query()
            ->where('flight_id', $flight->getKey())
            ->orderBy('id')
            ->take(4)
            ->get();
        $this->assertCount(4, $flightSeats);
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        $heldStatus = $this->createMasterDataItem('flight-seat-status', 'held', 'Held');
        $expiredSeat = $flightSeats[0];
        $expiredSeat->update(['status_id' => $heldStatus->getKey()]);
        $expiredHold = SeatHold::create([
            'flight_seat_id' => $expiredSeat->getKey(),
            'user_id' => $user->getKey(),
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->subMinute(),
        ]);
        $activeHold = SeatHold::create([
            'flight_seat_id' => $flightSeats[1]->getKey(),
            'user_id' => $user->getKey(),
            'booking_passenger_id' => $passengerTwo->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->addMinute(),
        ]);

        $protectedBookingData = $this->createCustomerBooking($flight, User::factory()->create());
        $confirmedStatus = $this->createMasterDataItem('booking-status', 'confirmed', 'Confirmed');
        $bookedSeatStatus = $this->createMasterDataItem('flight-seat-status', 'booked', 'Booked');
        $protectedBookingData['booking']->update(['status_id' => $confirmedStatus->getKey()]);
        $protectedSeat = $flightSeats[2];
        $protectedSeat->update(['status_id' => $bookedSeatStatus->getKey()]);
        BookingSeat::create([
            'booking_passenger_id' => $protectedBookingData['passenger']->getKey(),
            'flight_seat_id' => $protectedSeat->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => $fare->total_fare,
        ]);
        $protectedHold = SeatHold::create([
            'flight_seat_id' => $protectedSeat->getKey(),
            'user_id' => $protectedBookingData['booking']->user_id,
            'booking_passenger_id' => $protectedBookingData['passenger']->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->subMinute(),
        ]);
        $paymentProtectedBookingData = $this->createCustomerBooking($flight, User::factory()->create());
        $paymentProtectedHold = SeatHold::create([
            'flight_seat_id' => $flightSeats[3]->getKey(),
            'user_id' => $paymentProtectedBookingData['booking']->user_id,
            'booking_passenger_id' => $paymentProtectedBookingData['passenger']->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->subMinute(),
        ]);
        $pendingPaymentStatus = $this->createMasterDataItem('payment-status', 'pending', 'Pending');
        $paymentMethod = $this->createMasterDataItem('payment-method', 'stripe-card', 'Stripe Card');
        Payment::create([
            'booking_id' => $paymentProtectedBookingData['booking']->getKey(),
            'payment_method_id' => $paymentMethod->getKey(),
            'payment_status_id' => $pendingPaymentStatus->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'transaction_reference' => 'cleanup-payment-'.uniqid(),
            'gateway_name' => 'stripe',
            'amount' => $paymentProtectedBookingData['booking']->total_amount,
        ]);

        $this->assertSame(1, app(CustomerSeatSelection::class)->expireExpiredSeatHolds());

        $this->assertDatabaseMissing('seat_holds', ['id' => $expiredHold->getKey()]);
        $this->assertDatabaseHas('seat_holds', ['id' => $activeHold->getKey()]);
        $this->assertDatabaseHas('seat_holds', ['id' => $protectedHold->getKey()]);
        $this->assertDatabaseHas('seat_holds', ['id' => $paymentProtectedHold->getKey()]);
        $this->assertSame('available', $expiredSeat->fresh()->status->key);
        $this->assertSame('available', $flightSeats[1]->fresh()->status->key);
        $this->assertSame('booked', $protectedSeat->fresh()->status->key);
        $this->assertDatabaseHas('booking_seats', [
            'booking_passenger_id' => $protectedBookingData['passenger']->getKey(),
            'flight_seat_id' => $protectedSeat->getKey(),
        ]);
    }

    public function test_payment_rejects_expired_seat_holds_before_charging(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-EXPIRED-HOLD', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => $user->getKey(),
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($user)
            ->post(route('payment.process'), [
                'gateway' => 'kbz',
                'terms' => '1',
                'booking_id' => $bookingId,
            ])
            ->assertRedirect(route('flights.seat-hold-expired', [
                'booking_id' => $bookingId,
                'seat_hold_expired' => 1,
            ]));

        $this->get(route('flights.seat-hold-expired', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertViewIs('flights.seat-hold-expired')
            ->assertSee('Your Seat Hold Has Expired')
            ->assertSee('Your selected seats are no longer reserved. Please select your seats again to continue your booking.')
            ->assertSee(route('flights.seats', ['booking_id' => $bookingId]), false)
            ->assertSee(route('home'), false);

        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseMissing('seat_holds', [
            'flight_seat_id' => $flightSeat->getKey(),
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
        ]);
        $this->assertSame('available', $flightSeat->fresh()->status->key);
        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status_id' => MasterDataItem::query()
                ->whereHas('category', fn ($query) => $query->where('key', 'booking-status'))
                ->where('key', 'pending')
                ->firstOrFail()
                ->getKey(),
        ]);
    }

    public function test_seat_hold_expires_and_is_released_at_its_two_minute_deadline(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-TWO-MINUTE-HOLD', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $bookingId = (int) $bookingData['booking']->getKey();

        Carbon::setTestNow(now());
        try {
            $this->actingAs($user)
                ->post(route('flights.seats.store'), [
                    'booking_id' => $bookingId,
                    'selections' => [
                        $bookingData['leg']->getKey() => [
                            $bookingData['passenger']->getKey() => $flightSeat->getKey(),
                        ],
                    ],
                ])
                ->assertRedirect(route('flights.add-ons', ['booking_id' => $bookingId]))
                ->assertSessionHasNoErrors();

            $hold = SeatHold::query()->where('flight_seat_id', $flightSeat->getKey())->firstOrFail();
            $this->assertSame(
                2 * 60,
                $hold->expires_at->getTimestamp() - $hold->created_at->getTimestamp()
            );

            Carbon::setTestNow($hold->expires_at);
            $this->get(route('flights.seat-hold-expired', [
                'booking_id' => $bookingId,
                'seat_hold_expired' => 1,
                'return_to_seats' => 1,
            ]))->assertRedirect(route('flights.seats', ['booking_id' => $bookingId]));

            $this->assertDatabaseMissing('seat_holds', ['id' => $hold->getKey()]);
            $this->assertSame('available', $flightSeat->fresh()->status->key);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_seat_hold_expiration_confirmation_does_not_release_an_active_hold(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-ACTIVE-HOLD-GUARD', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $hold = SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => $user->getKey(),
            'expires_at' => now()->addMinute(),
        ]);
        $bookingId = (int) $bookingData['booking']->getKey();

        $this->actingAs($user)
            ->get(route('flights.seat-hold-expired', [
                'booking_id' => $bookingId,
                'seat_hold_expired' => 1,
                'return_to_seats' => 1,
            ]))
            ->assertRedirect(route('flights.seats', ['booking_id' => $bookingId]));

        $this->assertDatabaseHas('seat_holds', ['id' => $hold->getKey()]);
    }

    public function test_an_active_seat_hold_prevents_another_customer_from_reserving_the_same_seat(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-CONCURRENT-HOLD', now()->addDay()->toDateString());
        $firstUser = User::factory()->create();
        $firstBooking = $this->createCustomerBooking($flight, $firstUser);
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $secondUser = User::factory()->create();
        $secondBooking = $this->createCustomerBooking($flight, $secondUser);

        $this->actingAs($firstUser)
            ->post(route('flights.seats.store'), [
                'booking_id' => $firstBooking['booking']->getKey(),
                'selections' => [
                    $firstBooking['leg']->getKey() => [
                        $firstBooking['passenger']->getKey() => $flightSeat->getKey(),
                    ],
                ],
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($secondUser)
            ->from(route('flights.seats', ['booking_id' => $secondBooking['booking']->getKey()]))
            ->post(route('flights.seats.store'), [
                'booking_id' => $secondBooking['booking']->getKey(),
                'selections' => [
                    $secondBooking['leg']->getKey() => [
                        $secondBooking['passenger']->getKey() => $flightSeat->getKey(),
                    ],
                ],
            ])
            ->assertRedirect(route('flights.seats', ['booking_id' => $secondBooking['booking']->getKey()]))
            ->assertSessionHasErrors('selections');

        $this->assertDatabaseCount('seat_holds', 1);
        $this->assertDatabaseHas('seat_holds', [
            'flight_seat_id' => $flightSeat->getKey(),
            'booking_passenger_id' => $firstBooking['passenger']->getKey(),
        ]);
    }

    public function test_unavailable_seat_keeps_existing_payment_error_flow_even_if_its_hold_expired(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-EXPIRED-UNAVAILABLE', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        $bookedStatus = $this->createMasterDataItem('flight-seat-status', 'booked', 'Booked');
        $flightSeat->update(['status_id' => $bookedStatus->getKey()]);
        SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => $user->getKey(),
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->subMinute(),
        ]);

        $this->actingAs($user)
            ->post(route('payment.process'), [
                'gateway' => 'kbz',
                'terms' => '1',
                'booking_id' => $bookingId,
            ])
            ->assertRedirect(route('flights.seats', ['booking_id' => $bookingId]))
            ->assertSessionHasErrors('seats')
            ->assertSessionMissing('seat_hold_expired');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_expired_seat_hold_can_be_selected_by_another_booking(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-REUSE-EXPIRED-HOLD', now()->addDay()->toDateString());
        $firstUser = User::factory()->create();
        $firstBooking = $this->createCustomerBooking($flight, $firstUser);
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => $firstUser->getKey(),
            'booking_passenger_id' => $firstBooking['passenger']->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->subMinute(),
        ]);
        $secondUser = User::factory()->create();
        $secondBooking = $this->createCustomerBooking($flight, $secondUser);

        $this->actingAs($secondUser)
            ->post(route('flights.seats.store'), [
                'booking_id' => $secondBooking['booking']->getKey(),
                'selections' => [
                    $secondBooking['leg']->getKey() => [
                        $secondBooking['passenger']->getKey() => $flightSeat->getKey(),
                    ],
                ],
            ])
            ->assertRedirect(route('flights.add-ons', ['booking_id' => $secondBooking['booking']->getKey()]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('seat_holds', [
            'booking_passenger_id' => $firstBooking['passenger']->getKey(),
        ]);
        $this->assertDatabaseHas('seat_holds', [
            'flight_seat_id' => $flightSeat->getKey(),
            'booking_passenger_id' => $secondBooking['passenger']->getKey(),
        ]);
    }

    public function test_payment_confirmation_keeps_the_two_minute_expiry_and_confirms_the_seat(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-ACTIVE-HOLD', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        $hold = SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => $user->getKey(),
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->addMinutes(2),
        ]);
        $expiresAt = $hold->expires_at->toDateTimeString();

        $this->actingAs($user)
            ->get(route('flights.seat-hold-expired', ['booking_id' => $bookingId]))
            ->assertRedirect(route('flights.seats', ['booking_id' => $bookingId]));

        $this->actingAs($user)
            ->post(route('payment.process'), [
                'gateway' => 'kbz',
                'terms' => '1',
                'booking_id' => $bookingId,
            ])
            ->assertRedirect(route('payment.success', ['gateway' => 'kbz']));

        $this->assertSame($expiresAt, $hold->fresh()->expires_at->toDateTimeString());

        $this->createMasterDataItem('payment-status', 'paid', 'Paid');
        $this->createMasterDataItem('payment-method', 'mobile-wallet', 'Mobile Wallet');
        $this->createMasterDataItem('booking-status', 'confirmed', 'Confirmed');
        $this->createMasterDataItem('ticket-status', 'issued', 'Issued');
        $this->createMasterDataItem('flight-seat-status', 'booked', 'Booked');
        $this->get(route('payment.success', ['gateway' => 'kbz']))
            ->assertRedirect(route('payment.confirmation', ['booking_id' => $bookingId]));

        $this->assertDatabaseMissing('seat_holds', ['id' => $hold->getKey()]);
        $this->assertDatabaseHas('booking_seats', [
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'flight_seat_id' => $flightSeat->getKey(),
            'released_at' => null,
        ]);
        $this->assertSame('booked', $flightSeat->fresh()->status->key);
        $this->assertSame('confirmed', $bookingData['booking']->fresh()->status->key);
        $this->get(route('flights.seat-hold-expired', ['booking_id' => $bookingId]))
            ->assertRedirect(route('payment.confirmation', ['booking_id' => $bookingId]));
    }

    public function test_stripe_payment_after_hold_expiration_is_not_marked_paid(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-PAID-EXPIRED-HOLD', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => $user->getKey(),
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->subMinute(),
        ]);
        $this->createStripePaymentMasterData();
        $this->createMasterDataItem('flight-seat-status', 'booked', 'Booked');

        $stripeSession = $this->createStripeSession(
            $bookingId,
            $user,
            (int) round((float) $bookingData['booking']->total_amount * 100),
            'usd'
        );
        $stripeCheckout = \Mockery::mock(StripeCheckout::class);
        $stripeCheckout->shouldReceive('retrieveSession')
            ->twice()
            ->with('cs_test_123')
            ->andReturn($stripeSession);
        $this->app->instance(StripeCheckout::class, $stripeCheckout);

        $this->actingAs($user)
            ->withSession([
                'stripe_test_payment' => [
                    'booking_id' => $bookingId,
                    'session_id' => 'cs_test_123',
                ],
            ])
            ->get(route('flights.seat-hold-expired', ['booking_id' => $bookingId]))
            ->assertRedirect(route('payment.success', [
                'gateway' => 'stripe',
                'session_id' => 'cs_test_123',
            ]));

        $this->withSession([
            'stripe_test_payment' => [
                'booking_id' => $bookingId,
                'session_id' => 'cs_test_123',
            ],
        ])
            ->get(route('payment.success', [
                'gateway' => 'stripe',
                'session_id' => 'cs_test_123',
            ]))
            ->assertRedirect(route('flights.seat-hold-expired', [
                'booking_id' => $bookingId,
                'seat_hold_expired' => 1,
            ]));

        $this->get(route('flights.seat-hold-expired', [
            'booking_id' => $bookingId,
            'seat_hold_expired' => 1,
        ]))
            ->assertOk()
            ->assertViewIs('flights.seat-hold-expired');

        $this->assertDatabaseMissing('seat_holds', [
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
        ]);
        $this->assertDatabaseMissing('payments', ['booking_id' => $bookingId]);
        $this->assertDatabaseMissing('booking_seats', [
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'flight_seat_id' => $flightSeat->getKey(),
            'released_at' => null,
        ]);
        $this->assertSame('pending', $bookingData['booking']->fresh()->status->key);
    }

    public function test_kbz_test_payment_persists_and_generates_one_ticket_on_repeated_success(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-KBZ', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $this->createBookingSeatForPassenger($flight, $bookingData['passenger']);
        $bookingData['booking']->update(['total_amount' => '230.00']);
        $this->createStripePaymentMasterData();
        $this->createMasterDataItem('payment-method', 'kbz-pay', 'KBZ Pay');

        $this->actingAs($user)
            ->post(route('payment.process'), [
                'gateway' => 'kbz',
                'terms' => '1',
                'booking_id' => $bookingId,
            ])
            ->assertRedirect(route('payment.success', ['gateway' => 'kbz']));

        $this->get(route('payment.success', ['gateway' => 'kbz']))
            ->assertRedirect(route('payment.confirmation', ['booking_id' => $bookingId]));
        $this->get(route('payment.success', ['gateway' => 'kbz']))
            ->assertRedirect(route('payment.confirmation', ['booking_id' => $bookingId]));

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $bookingId,
            'gateway_name' => 'kbz-test',
            'amount' => '230.00',
        ]);
        $payment = \App\Models\Payment::query()->where('booking_id', $bookingId)->firstOrFail();
        $this->assertSame($payment->transaction_reference, $payment->gateway_transaction_id);
        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status_id' => MasterDataItem::query()
                ->where('key', 'confirmed')
                ->firstOrFail()
                ->getKey(),
        ]);

        $this->get(route('payment.confirmation', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('KBZ Pay')
            ->assertDontSee('Mobile Wallet')
            ->assertSee('230.00')
            ->assertSee('UB-KBZ')
            ->assertSee('Seat Passenger')
            ->assertSee('ETK');
    }

    public function test_manual_kbz_payment_shows_pending_confirmation_without_redirect_loop(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-KBZ-PENDING', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $this->createBookingSeatForPassenger($flight, $bookingData['passenger']);
        $bookingData['booking']->update(['total_amount' => '230.00']);
        $this->createStripePaymentMasterData();
        $this->createMasterDataItem('payment-status', 'pending', 'Pending');
        $manualPaymentMethod = $this->createMasterDataItem('payment-method', 'kbz-pay', 'KBZ Pay');

        $this->actingAs($user)
            ->post(route('payment.process'), [
                'gateway' => 'kbz',
                'manual_payment_method_id' => $manualPaymentMethod->getKey(),
                'terms' => '1',
                'booking_id' => $bookingId,
            ])
            ->assertRedirect(route('payment.success', ['gateway' => 'kbz']));

        $this->get(route('payment.success', ['gateway' => 'kbz']))
            ->assertRedirect(route('payment.confirmation', ['booking_id' => $bookingId]));

        $this->get(route('payment.confirmation', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('Your payment is being reviewed')
            ->assertSee('Payment status: Pending')
            ->assertSee('Your booking is not confirmed yet.')
            ->assertDontSee('Your E-Tickets');

        $this->get(route('payment.select', ['booking_id' => $bookingId]))
            ->assertRedirect(route('payment.confirmation', ['booking_id' => $bookingId]));
    }

    public function test_confirmation_and_e_ticket_download_reject_another_customer(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-AUTH', now()->addDay()->toDateString());
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $owner);
        $booking = $bookingData['booking'];
        $bookingId = (int) $booking->getKey();
        $this->createBookingSeatForPassenger($flight, $bookingData['passenger']);
        $this->createStripePaymentMasterData();
        $booking->update([
            'status_id' => MasterDataItem::query()
                ->where('key', 'confirmed')
                ->firstOrFail()
                ->getKey(),
        ]);
        Payment::create([
            'booking_id' => $bookingId,
            'payment_method_id' => MasterDataItem::query()
                ->where('key', 'stripe-card')
                ->firstOrFail()
                ->getKey(),
            'payment_status_id' => MasterDataItem::query()
                ->where('key', 'paid')
                ->firstOrFail()
                ->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'transaction_reference' => 'cs_auth_test',
            'gateway_name' => 'stripe',
            'gateway_transaction_id' => 'pi_auth_test',
            'amount' => '115.00',
            'paid_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('payment.confirmation', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('UB-AUTH')
            ->assertSee('Seat Passenger')
            ->assertSee('Download')
            ->assertSee('Download All E-Tickets');
        $this->actingAs($owner)
            ->get(route('payment.demo-ticket', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertDatabaseCount('tickets', 1);
        $ticket = Ticket::query()->firstOrFail();
        $this->actingAs($owner)
            ->get(route('payment.demo-ticket.passenger', [
                'ticketId' => $ticket->getKey(),
                'booking_id' => $bookingId,
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($otherUser)
            ->get(route('payment.confirmation', ['booking_id' => $bookingId]))
            ->assertRedirect(route('payment.select', ['booking_id' => $bookingId]));

        $this->actingAs($otherUser)
            ->get(route('payment.demo-ticket', ['booking_id' => $bookingId]))
            ->assertRedirect(route('payment.select', ['booking_id' => $bookingId]));
        $this->actingAs($otherUser)
            ->get(route('payment.demo-ticket.passenger', [
                'ticketId' => $ticket->getKey(),
                'booking_id' => $bookingId,
            ]))
            ->assertRedirect(route('payment.select', ['booking_id' => $bookingId]));
    }

    public function test_paid_booking_without_seat_assignments_gets_an_available_seat_and_ticket(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-AUTO-SEAT-TICKET', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $booking = $bookingData['booking'];
        $bookingId = (int) $booking->getKey();
        $this->createStripePaymentMasterData();
        $bookedSeatStatus = $this->ensureActiveFlightSeatStatus('booked', 'Booked');
        $booking->update([
            'status_id' => MasterDataItem::query()->where('key', 'confirmed')->firstOrFail()->getKey(),
        ]);
        Payment::create([
            'booking_id' => $bookingId,
            'payment_method_id' => MasterDataItem::query()->where('key', 'stripe-card')->firstOrFail()->getKey(),
            'payment_status_id' => MasterDataItem::query()->where('key', 'paid')->firstOrFail()->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'transaction_reference' => 'cs_auto_seat_ticket',
            'gateway_name' => 'stripe',
            'gateway_transaction_id' => 'pi_auto_seat_ticket',
            'amount' => $booking->total_amount,
            'paid_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('payment.confirmation', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('Your E-Tickets')
            ->assertSee('Download All E-Tickets');

        $this->assertDatabaseCount('booking_seats', 1);
        $this->assertDatabaseCount('tickets', 1);
        $assignedFlightSeatId = BookingSeat::query()
            ->where('booking_passenger_id', $bookingData['passenger']->getKey())
            ->value('flight_seat_id');
        $this->assertSame(
            'booked',
            FlightSeat::query()->findOrFail($assignedFlightSeatId)->status->key
        );

        $this->actingAs($user)
            ->get(route('payment.demo-ticket', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_booking_without_seat_assignments_and_available_inventory_does_not_download_blank_pdf(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-NO-SEAT-TICKET', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $booking = $bookingData['booking'];
        $bookingId = (int) $booking->getKey();
        $this->createStripePaymentMasterData();
        $booking->update([
            'status_id' => MasterDataItem::query()->where('key', 'confirmed')->firstOrFail()->getKey(),
        ]);
        $bookedSeatStatus = $this->ensureActiveFlightSeatStatus('booked', 'Booked');
        FlightSeat::query()->where('flight_id', $flight->getKey())->update([
            'status_id' => $bookedSeatStatus->getKey(),
        ]);
        Payment::create([
            'booking_id' => $bookingId,
            'payment_method_id' => MasterDataItem::query()->where('key', 'stripe-card')->firstOrFail()->getKey(),
            'payment_status_id' => MasterDataItem::query()->where('key', 'paid')->firstOrFail()->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'transaction_reference' => 'cs_no_seat_ticket',
            'gateway_name' => 'stripe',
            'gateway_transaction_id' => 'pi_no_seat_ticket',
            'amount' => $booking->total_amount,
            'paid_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('payment.confirmation', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('No e-tickets could be issued because no active seat assignments were found')
            ->assertSee('Download All E-Tickets');

        $this->get(route('payment.demo-ticket', ['booking_id' => $bookingId]))
            ->assertRedirect(route('payment.confirmation', ['booking_id' => $bookingId]))
            ->assertSessionHasNoErrors();

        $this->get(route('payment.confirmation', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('No e-tickets could be issued because no active seat assignments were found');

        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('booking_seats', 0);
    }

    public function test_guest_booking_claim_allows_the_customer_to_access_confirmation_and_e_ticket(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-GUEST', now()->addDay()->toDateString());
        $owner = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, User::factory()->create());
        $booking = $bookingData['booking'];
        $bookingId = (int) $booking->getKey();
        $guestToken = 'guest-secure-token';
        $booking->update([
            'user_id' => null,
            'guest_access_token' => hash('sha256', $guestToken),
        ]);
        $this->createBookingSeatForPassenger($flight, $bookingData['passenger']);
        $this->createStripePaymentMasterData();

        $this->withSession([
            'customer_booking_id' => $bookingId,
            'customer_booking_token' => $guestToken,
        ])
            ->get(route('flights.booking-review', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee(route('payment.continue', ['booking_id' => $bookingId]), false);

        $this->get(route('payment.continue', ['booking_id' => $bookingId]))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Sign in to continue to payment. Your guest booking has been saved and will be ready after sign in.');

        $this->post(route('login'), [
            'email' => $owner->email,
            'password' => 'password',
        ])->assertRedirect(route('payment.continue', ['booking_id' => $bookingId]));

        $this->get(route('payment.continue', ['booking_id' => $bookingId]))
            ->assertRedirect(route('flights.booking-review', ['booking_id' => $bookingId]));

        $this->get(route('flights.booking-review', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee(route('payment.select', ['booking_id' => $bookingId]), false);

        $this->get(route('payment.select', ['booking_id' => $bookingId]))
            ->assertOk();

        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'user_id' => $owner->getKey(),
            'guest_access_token' => null,
        ]);

        $booking->update([
            'status_id' => MasterDataItem::query()
                ->where('key', 'confirmed')
                ->firstOrFail()
                ->getKey(),
        ]);
        Payment::create([
            'booking_id' => $bookingId,
            'payment_method_id' => MasterDataItem::query()
                ->where('key', 'stripe-card')
                ->firstOrFail()
                ->getKey(),
            'payment_status_id' => MasterDataItem::query()
                ->where('key', 'paid')
                ->firstOrFail()
                ->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'transaction_reference' => 'cs_guest_test',
            'gateway_name' => 'stripe',
            'gateway_transaction_id' => 'pi_guest_test',
            'amount' => '115.00',
            'paid_at' => now(),
        ]);

        $this->actingAs($owner)
            ->get(route('payment.confirmation', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('UB-GUEST');
        $this->actingAs($owner)
            ->get(route('payment.demo-ticket', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_stripe_payment_rejects_unpaid_incomplete_and_mismatched_sessions(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB202', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $this->createBookingSeatForPassenger($flight, $bookingData['passenger']);
        $this->createStripePaymentMasterData();

        $cases = [
            'unpaid' => $this->createStripeSession($bookingId, $user, 11500, 'usd', 'unpaid'),
            'amount' => $this->createStripeSession($bookingId, $user, 1, 'usd'),
            'currency' => $this->createStripeSession($bookingId, $user, 11500, 'eur'),
        ];

        foreach ($cases as $case => $session) {
            $stripeCheckout = \Mockery::mock(StripeCheckout::class);
            $stripeCheckout->shouldReceive('retrieveSession')
                ->once()
                ->with('cs_test_123')
                ->andReturn($session);
            $this->app->instance(StripeCheckout::class, $stripeCheckout);

            $this->actingAs($user)
                ->withSession([
                    'stripe_test_payment' => [
                        'booking_id' => $bookingId,
                        'session_id' => 'cs_test_123',
                    ],
                ])
                ->get(route('payment.success', [
                    'gateway' => 'stripe',
                    'session_id' => 'cs_test_123',
                ]))
                ->assertRedirect($case === 'unpaid'
                    ? route('payment.select')
                    : route('payment.select', ['booking_id' => $bookingId]))
                ->assertSessionHasErrors($case === 'unpaid' ? 'payment' : $case);

            $this->assertDatabaseCount('payments', 0);
            $this->assertDatabaseCount('tickets', 0);
        }
    }

    public function test_stripe_callback_cannot_confirm_an_existing_pending_payment(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-PENDING', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $this->createBookingSeatForPassenger($flight, $bookingData['passenger']);
        $this->createStripePaymentMasterData();
        $pendingStatus = $this->createMasterDataItem('payment-status', 'pending', 'Pending');
        Payment::create([
            'booking_id' => $bookingId,
            'payment_method_id' => MasterDataItem::query()
                ->where('key', 'stripe-card')
                ->firstOrFail()
                ->getKey(),
            'payment_status_id' => $pendingStatus->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'transaction_reference' => 'cs_test_123',
            'gateway_name' => 'stripe',
            'gateway_transaction_id' => 'pi_test_123',
            'amount' => '115.00',
        ]);
        $session = $this->createStripeSession($bookingId, $user, 11500, 'usd');
        $stripeCheckout = \Mockery::mock(StripeCheckout::class);
        $stripeCheckout->shouldReceive('retrieveSession')
            ->once()
            ->with('cs_test_123')
            ->andReturn($session);
        $this->app->instance(StripeCheckout::class, $stripeCheckout);

        $this->actingAs($user)
            ->withSession([
                'stripe_test_payment' => [
                    'booking_id' => $bookingId,
                    'session_id' => 'cs_test_123',
                ],
            ])
            ->get(route('payment.success', [
                'gateway' => 'stripe',
                'session_id' => 'cs_test_123',
            ]))
            ->assertRedirect(route('payment.select', ['booking_id' => $bookingId]))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseHas('bookings', [
            'id' => $bookingId,
            'status_id' => MasterDataItem::query()
                ->whereHas('category', fn ($query) => $query->where('key', 'booking-status'))
                ->where('key', 'pending')
                ->firstOrFail()
                ->getKey(),
        ]);
    }

    public function test_stripe_webhook_signature_and_repeated_event_are_safe(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB203', now()->addDay()->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();
        $this->createBookingSeatForPassenger($flight, $bookingData['passenger']);
        $this->createStripePaymentMasterData();
        config(['services.stripe.webhook_secret' => 'whsec_test']);

        $payload = [
            'id' => 'evt_test',
            'type' => 'checkout.session.completed',
            'data' => ['object' => ['id' => 'cs_test_123']],
        ];
        $encodedPayload = json_encode($payload);
        $timestamp = time();
        $signature = 't='.$timestamp.',v1='.hash_hmac('sha256', $timestamp.'.'.$encodedPayload, 'whsec_test');

        $this->postJson(route('payment.stripe.webhook'), $payload, [
            'Stripe-Signature' => 't='.$timestamp.',v1=invalid',
        ])->assertStatus(400);

        $session = $this->createStripeSession($bookingId, $user, 11500, 'usd');
        $stripeCheckout = \Mockery::mock(StripeCheckout::class)->makePartial();
        $stripeCheckout->shouldReceive('retrieveSession')
            ->twice()
            ->with('cs_test_123')
            ->andReturn($session);
        $this->app->instance(StripeCheckout::class, $stripeCheckout);

        $this->postJson(route('payment.stripe.webhook'), $payload, [
            'Stripe-Signature' => $signature,
        ])->assertOk()->assertJson(['received' => true]);
        $this->postJson(route('payment.stripe.webhook'), $payload, [
            'Stripe-Signature' => $signature,
        ])->assertOk()->assertJson(['received' => true]);

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $bookingId,
            'transaction_reference' => 'cs_test_123',
            'gateway_transaction_id' => 'pi_test_123',
        ]);
    }

    public function test_customer_seat_hold_persists_the_fare_upgrade_and_requires_exact_seats(): void
    {
        $flight = $this->createBookableFlight(
            'RGN',
            'NPT',
            'UB',
            'UB101',
            now()->addDay()->toDateString()
        );
        $businessClass = $this->createMasterDataItem('seat-class', 'business', 'Business');
        $businessSeat = AircraftSeat::create([
            'aircraft_id' => $flight->aircraft_id,
            'seat_class_id' => $businessClass->getKey(),
            'seat_number' => '6C',
            'row_number' => 6,
            'seat_column' => 'C',
            'is_active' => true,
        ]);
        $businessFlightSeat = FlightSeat::create([
            'flight_id' => $flight->getKey(),
            'aircraft_seat_id' => $businessSeat->getKey(),
            'status_id' => $this->availableSeatStatus->getKey(),
        ]);
        $businessFare = Fare::create([
            'flight_id' => $flight->getKey(),
            'seat_class_id' => $businessClass->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'base_fare' => '140.00',
            'tax_amount' => '15.00',
            'service_fee' => '5.00',
            'total_fare' => '160.00',
            'is_active' => true,
        ]);
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        SeatHold::create([
            'flight_seat_id' => $businessFlightSeat->getKey(),
            'user_id' => User::factory()->create()->getKey(),
            'expires_at' => now()->subMinute(),
        ]);
        $bookingId = $bookingData['booking']->getKey();
        $passengerId = $bookingData['passenger']->getKey();
        $legId = $bookingData['leg']->getKey();

        $response = $this->actingAs($user)->post(route('flights.seats.store'), [
            'booking_id' => $bookingId,
            'selections' => [
                $legId => [
                    $passengerId => $businessFlightSeat->getKey(),
                ],
            ],
        ]);

        $response->assertRedirect(route('flights.add-ons', ['booking_id' => $bookingId]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Your seat selections have been saved for 10 minutes.');
        $this->assertDatabaseHas('seat_holds', [
            'flight_seat_id' => $businessFlightSeat->getKey(),
            'user_id' => $user->getKey(),
            'booking_passenger_id' => $passengerId,
            'fare_id' => $businessFare->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'seat_price' => '45.00',
        ]);
        $this->assertSame('160.00', $bookingData['booking']->fresh()->total_amount);
        $hold = SeatHold::query()
            ->where('flight_seat_id', $businessFlightSeat->getKey())
            ->firstOrFail();
        $this->assertTrue($hold->expires_at->between(now()->addMinutes(9), now()->addMinutes(10)));
        $countdownAttribute = 'data-hold-expires-at="'.($hold->expires_at->getTimestamp() * 1000).'"';
        $seatSelectionAttribute = 'data-seat-selection-url="'.e(route('flights.seats', [
            'booking_id' => $bookingId,
            'seat_hold_expired' => 1,
        ], false)).'"';

        $this->get(route('flights.add-ons', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('data-seat-hold-countdown', false)
            ->assertSee($countdownAttribute, false)
            ->assertSee($seatSelectionAttribute, false)
            ->assertSee('10:00')
            ->assertSee('data-seat-hold-expired-modal', false)
            ->assertSee('Your 10-minute seat reservation has expired. Your selected seat is now available for other customers.')
            ->assertSee('OK – Back to Seat Selection');
        $this->get(route('flights.add-ons', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee($countdownAttribute, false)
            ->assertSee('data-seat-hold-expired-modal', false);
        $this->get(route('flights.booking-review', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('data-seat-hold-countdown', false)
            ->assertSee($countdownAttribute, false)
            ->assertSee($seatSelectionAttribute, false)
            ->assertSee('Seat 6C')
            ->assertSee('10:00')
            ->assertSee('data-seat-hold-expired-modal', false);
        $this->get(route('payment.select', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('data-seat-hold-countdown', false)
            ->assertSee($countdownAttribute, false)
            ->assertSee($seatSelectionAttribute, false)
            ->assertSee('data-expired-url=', false)
            ->assertSee('data-seat-hold-expired-modal', false);
        $this->get(route('flights.seats', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('data-seat-hold-countdown', false)
            ->assertSee($countdownAttribute, false)
            ->assertSee($seatSelectionAttribute, false)
            ->assertSee('data-seat-hold-expired-modal', false);
        $this->get(route('flights.seats', [
            'booking_id' => $bookingId,
            'seat_hold_expired' => '1',
        ]))
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('Seat Hold Expired')
            ->assertSee('If your original seat is still available, you can choose it again.');

        $this->post(route('flights.seats.store'), [
            'booking_id' => $bookingId,
            'selections' => [],
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('selections');
        $this->assertDatabaseHas('seat_holds', [
            'flight_seat_id' => $businessFlightSeat->getKey(),
        ]);
        $this->assertSame('160.00', $bookingData['booking']->fresh()->total_amount);
    }

    public function test_first_class_seat_map_has_fifteen_seat_positions(): void
    {
        $flight = $this->createBookableFlight(
            'RGN',
            'NPT',
            'UB',
            'UB101',
            now()->addDay()->toDateString(),
            0
        );

        $firstClass = $this->createMasterDataItem('seat-class', 'first', 'First Class');
        $firstFare = Fare::create([
            'flight_id' => $flight->getKey(),
            'seat_class_id' => $firstClass->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'base_fare' => '200.00',
            'tax_amount' => '20.00',
            'service_fee' => '5.00',
            'total_fare' => '225.00',
            'is_active' => true,
        ]);
        $blockedStatus = $this->createMasterDataItem(
            'flight-seat-status',
            'blocked',
            'Blocked'
        );

        foreach ([1, 2, 3, 4, 5] as $rowNumber) {
            foreach (['A', 'B', 'C'] as $column) {
                $aircraftSeat = AircraftSeat::create([
                    'aircraft_id' => $flight->aircraft_id,
                    'seat_class_id' => $firstClass->getKey(),
                    'seat_number' => $rowNumber.$column,
                    'row_number' => $rowNumber,
                    'seat_column' => $column,
                    'is_active' => true,
                ]);
                FlightSeat::create([
                    'flight_id' => $flight->getKey(),
                    'aircraft_seat_id' => $aircraftSeat->getKey(),
                    'status_id' => $rowNumber === 4 && $column === 'A'
                        ? $blockedStatus->getKey()
                        : $this->availableSeatStatus->getKey(),
                ]);
            }
        }

        $economySeat = AircraftSeat::create([
            'aircraft_id' => $flight->aircraft_id,
            'seat_class_id' => $this->economyClass->getKey(),
            'seat_number' => '11A',
            'row_number' => 11,
            'seat_column' => 'A',
            'is_active' => true,
        ]);
        FlightSeat::create([
            'flight_id' => $flight->getKey(),
            'aircraft_seat_id' => $economySeat->getKey(),
            'status_id' => $this->availableSeatStatus->getKey(),
        ]);

        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        BookingLegFare::query()
            ->where('booking_leg_id', $bookingData['leg']->getKey())
            ->update([
                'fare_id' => $firstFare->getKey(),
                'base_fare' => $firstFare->base_fare,
                'tax_amount' => $firstFare->tax_amount,
                'service_fee' => $firstFare->service_fee,
                'total_fare' => $firstFare->total_fare,
            ]);
        $data = app(CustomerSeatSelection::class)->pageData(
            $user,
            $bookingData['booking']->getKey()
        );
        $seatMap = $data['seatMaps'][$bookingData['leg']->getKey()];

        $this->assertSame(['A', 'B', 'C'], $seatMap['columns']);
        $this->assertSame([1, 2, 3, 4, 5], $seatMap['rows']->pluck('number')->all());
        $this->assertTrue($seatMap['is_first_class']);
        $this->assertSame(
            15,
            $seatMap['rows']->sum(fn (array $row): int => $row['seats']->count())
        );
        $blockedSeat = $seatMap['rows'][3]['seats'][0]['seat'];
        $this->assertFalse($blockedSeat->customer_selectable);

        $this->actingAs($user)
            ->get(route('flights.seats', ['booking_id' => $bookingData['booking']->getKey()]))
            ->assertOk()
            ->assertSee('Blocked (Unavailable)')
            ->assertSee('grid-template-columns: 2rem repeat(2, minmax(0, 1fr)) 1.5rem repeat(1, minmax(0, 1fr))', false)
            ->assertSee('color: #b45309', false)
            ->assertSee('background: linear-gradient(180deg, #38bdf8 0%, #2563eb 100%)', false)
            ->assertSee('repeating-linear-gradient(135deg, #dbeafe', false);
        $this->assertSame('2A', $seatMap['rows'][1]['seats'][0]['seat']->aircraftSeat->seat_number);
        $this->assertSame('4A', $seatMap['rows'][3]['seats'][0]['seat']->aircraftSeat->seat_number);
    }

    public function test_business_seat_map_has_twenty_seat_positions(): void
    {
        $flight = $this->createBookableFlight(
            'RGN',
            'NPT',
            'UB',
            'UB102',
            now()->addDay()->toDateString(),
            0
        );
        $firstClass = $this->createMasterDataItem('seat-class', 'first', 'First Class');
        $businessClass = $this->createMasterDataItem('seat-class', 'business', 'Business');
        $businessFare = Fare::create([
            'flight_id' => $flight->getKey(),
            'seat_class_id' => $businessClass->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'base_fare' => '140.00',
            'tax_amount' => '15.00',
            'service_fee' => '5.00',
            'total_fare' => '160.00',
            'is_active' => true,
        ]);

        foreach ([1, 2, 3, 4, 5] as $rowNumber) {
            foreach (['A', 'B', 'C'] as $column) {
                $aircraftSeat = AircraftSeat::create([
                    'aircraft_id' => $flight->aircraft_id,
                    'seat_class_id' => $firstClass->getKey(),
                    'seat_number' => $rowNumber.$column,
                    'row_number' => $rowNumber,
                    'seat_column' => $column,
                    'is_active' => true,
                ]);
                FlightSeat::create([
                    'flight_id' => $flight->getKey(),
                    'aircraft_seat_id' => $aircraftSeat->getKey(),
                    'status_id' => $this->availableSeatStatus->getKey(),
                ]);
            }
        }

        foreach ([1, 2, 3, 4, 5] as $rowNumber) {
            foreach (['A', 'B', 'C', 'D'] as $column) {
                $aircraftSeat = AircraftSeat::create([
                    'aircraft_id' => $flight->aircraft_id,
                    'seat_class_id' => $businessClass->getKey(),
                    'seat_number' => $rowNumber.$column,
                    'row_number' => $rowNumber,
                    'seat_column' => $column,
                    'is_active' => true,
                ]);
                FlightSeat::create([
                    'flight_id' => $flight->getKey(),
                    'aircraft_seat_id' => $aircraftSeat->getKey(),
                    'status_id' => $this->availableSeatStatus->getKey(),
                ]);
            }
        }

        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        BookingLegFare::query()
            ->where('booking_leg_id', $bookingData['leg']->getKey())
            ->update([
                'fare_id' => $businessFare->getKey(),
                'base_fare' => $businessFare->base_fare,
                'tax_amount' => $businessFare->tax_amount,
                'service_fee' => $businessFare->service_fee,
                'total_fare' => $businessFare->total_fare,
            ]);

        $data = app(CustomerSeatSelection::class)->pageData(
            $user,
            $bookingData['booking']->getKey()
        );
        $seatMap = $data['seatMaps'][$bookingData['leg']->getKey()];

        $this->assertTrue($seatMap['is_business_class']);
        $this->assertSame(['A', 'B', 'C', 'D'], $seatMap['columns']);
        $this->assertSame([1, 2, 3, 4, 5], $seatMap['rows']->pluck('number')->all());
        $this->assertSame(
            20,
            $seatMap['rows']->sum(fn (array $row): int => $row['seats']->count())
        );
        $this->assertSame(
            ['business'],
            $seatMap['rows']
                ->flatMap(fn (array $row) => $row['seats']
                    ->map(fn (array $entry) => $entry['seat']?->aircraftSeat->seatClass->key))
                ->unique()
                ->values()
                ->all()
        );
        $firstClassFlightSeat = FlightSeat::query()
            ->where('flight_id', $flight->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query
                ->where('seat_class_id', $firstClass->getKey())
                ->where('seat_number', '1A'))
            ->firstOrFail();

        $this->actingAs($user)
            ->post(route('flights.seats.store'), [
                'booking_id' => $bookingData['booking']->getKey(),
                'selections' => [
                    $bookingData['leg']->getKey() => [
                        $bookingData['passenger']->getKey() => $firstClassFlightSeat->getKey(),
                    ],
                ],
            ])
            ->assertSessionHasErrors('selections');

        $this->actingAs($user)
            ->get(route('flights.seats', ['booking_id' => $bookingData['booking']->getKey()]))
            ->assertOk()
            ->assertSee('grid-template-columns: 2rem repeat(2, minmax(0, 1fr)) 1.5rem repeat(2, minmax(0, 1fr))', false)
            ->assertSee('color: #0B4F9F', false);
    }

    public function test_economy_fare_seat_map_shows_only_economy_rows(): void
    {
        $flight = $this->createBookableFlight(
            'RGN',
            'NPT',
            'UB',
            'UB103',
            now()->addDay()->toDateString(),
            0
        );
        $businessClass = $this->createMasterDataItem('seat-class', 'business', 'Business');
        $economyFare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        $businessSeat = AircraftSeat::create([
            'aircraft_id' => $flight->aircraft_id,
            'seat_class_id' => $businessClass->getKey(),
            'seat_number' => '1A',
            'row_number' => 1,
            'seat_column' => 'A',
            'is_active' => true,
        ]);
        FlightSeat::create([
            'flight_id' => $flight->getKey(),
            'aircraft_seat_id' => $businessSeat->getKey(),
            'status_id' => $this->availableSeatStatus->getKey(),
        ]);

        foreach (range(1, 30) as $rowNumber) {
            foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $column) {
                $seat = AircraftSeat::create([
                    'aircraft_id' => $flight->aircraft_id,
                    'seat_class_id' => $this->economyClass->getKey(),
                    'seat_number' => $rowNumber.$column,
                    'row_number' => $rowNumber,
                    'seat_column' => $column,
                    'is_active' => true,
                ]);
                FlightSeat::create([
                    'flight_id' => $flight->getKey(),
                    'aircraft_seat_id' => $seat->getKey(),
                    'status_id' => $this->availableSeatStatus->getKey(),
                ]);
            }
        }

        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        BookingLegFare::query()
            ->where('booking_leg_id', $bookingData['leg']->getKey())
            ->update([
                'fare_id' => $economyFare->getKey(),
                'base_fare' => $economyFare->base_fare,
                'tax_amount' => $economyFare->tax_amount,
                'service_fee' => $economyFare->service_fee,
                'total_fare' => $economyFare->total_fare,
            ]);

        $data = app(CustomerSeatSelection::class)->pageData(
            $user,
            $bookingData['booking']->getKey()
        );
        $seatMap = $data['seatMaps'][$bookingData['leg']->getKey()];

        $this->assertSame(['A', 'B', 'C', 'D', 'E', 'F'], $seatMap['columns']);
        $this->assertSame(range(1, 30), $seatMap['rows']->pluck('number')->all());
        $this->assertSame(
            180,
            $seatMap['rows']->sum(fn (array $row): int => $row['seats']->count())
        );
        $this->assertSame(
            ['economy'],
            $seatMap['rows']
                ->flatMap(fn (array $row) => $row['seats']
                    ->map(fn (array $entry) => $entry['seat']?->aircraftSeat->seatClass->key))
                ->unique()
                ->values()
                ->all()
        );

        $this->actingAs($user)
            ->get(route('flights.seats', ['booking_id' => $bookingData['booking']->getKey()]))
            ->assertOk()
            ->assertSee('grid-template-columns: 2rem repeat(3, minmax(0, 1fr)) 1.5rem repeat(3, minmax(0, 1fr))', false);
    }

    public function test_seat_selection_requires_exact_passenger_count_for_two_through_four_passengers(): void
    {
        foreach ([2, 3, 4] as $passengerCount) {
            $flight = $this->createBookableFlight(
                'RGN',
                'NPT',
                'UB',
                'UB'.(100 + $passengerCount),
                now()->addDay()->toDateString(),
                $passengerCount
            );
            $user = User::factory()->create();
            $bookingData = $this->createCustomerBooking($flight, $user);

            for ($index = 1; $index < $passengerCount; $index++) {
                $this->addPassengerToCustomerBooking($bookingData, $flight, $index);
            }

            $bookingId = (int) $bookingData['booking']->getKey();
            $legId = (int) $bookingData['leg']->getKey();
            $passengerIds = BookingPassenger::query()
                ->where('booking_id', $bookingId)
                ->orderBy('id')
                ->pluck('id')
                ->all();
            $flightSeatIds = FlightSeat::query()
                ->where('flight_id', $flight->getKey())
                ->orderBy('id')
                ->limit($passengerCount)
                ->pluck('id')
                ->all();

            $response = $this->actingAs($user)
                ->get(route('flights.seats', ['booking_id' => $bookingId]))
                ->assertOk()
                ->assertSee('requiredSeats: '.$passengerCount, false)
                ->assertSee('seats selected', false)
                ->assertSee('aria-live="polite"', false)
                ->assertSee("border-blue-300 bg-blue-50 text-blue-800", false);
            $response->assertSee('currentSelections(activeLeg)', false)
                ->assertSee('x-for="selection in currentSelections(activeLeg)"', false)
                ->assertSee('x-text="selection.label"', false)
                ->assertSee('passengerIds:', false)
                ->assertSee('nextPassengerId(legId)', false)
                ->assertSee('isSeatSelected(legId, seatId)', false)
                ->assertSee('border-blue-700 bg-blue-600', false)
                ->assertSee('data-current-selection', false);

            $partialSelections = [];
            foreach (array_slice($passengerIds, 0, $passengerCount - 1) as $index => $passengerId) {
                $partialSelections[$passengerId] = $flightSeatIds[$index];
            }

            $this->post(route('flights.seats.store'), [
                'booking_id' => $bookingId,
                'selections' => [$legId => $partialSelections],
            ])
                ->assertRedirect()
                ->assertSessionHasErrors('selections');

            $exactSelections = [];
            foreach ($passengerIds as $index => $passengerId) {
                $exactSelections[$passengerId] = $flightSeatIds[$index];
            }

            $this->post(route('flights.seats.store'), [
                'booking_id' => $bookingId,
                'selections' => [$legId => $exactSelections],
            ])
                ->assertRedirect(route('flights.add-ons', ['booking_id' => $bookingId]))
                ->assertSessionHasNoErrors();

            $this->assertSame(
                $passengerCount,
                SeatHold::query()->whereIn('booking_passenger_id', $passengerIds)->count()
            );
        }
    }

    public function test_customer_booking_seat_records_charge_only_the_fare_upgrade(): void
    {
        $flight = $this->createBookableFlight(
            'RGN',
            'NPT',
            'UB',
            'UB101',
            now()->addDay()->toDateString()
        );
        $businessClass = $this->createMasterDataItem('seat-class', 'business', 'Business');
        $businessSeat = AircraftSeat::create([
            'aircraft_id' => $flight->aircraft_id,
            'seat_class_id' => $businessClass->getKey(),
            'seat_number' => '6C',
            'row_number' => 6,
            'seat_column' => 'C',
            'is_active' => true,
        ]);
        $flightSeat = FlightSeat::create([
            'flight_id' => $flight->getKey(),
            'aircraft_seat_id' => $businessSeat->getKey(),
            'status_id' => $this->availableSeatStatus->getKey(),
        ]);
        $fare = Fare::create([
            'flight_id' => $flight->getKey(),
            'seat_class_id' => $businessClass->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'base_fare' => '140.00',
            'tax_amount' => '15.00',
            'service_fee' => '5.00',
            'total_fare' => '160.00',
            'is_active' => true,
        ]);
        $this->createMasterDataItem('flight-seat-status', 'booked', 'Booked');
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);

        /** @var BookingSeat $bookingSeat */
        $bookingSeat = app(BookingSeats::class)->create([
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'flight_seat_id' => $flightSeat->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'base_fare' => '0.00',
            'tax_amount' => '0.00',
            'service_fee' => '0.00',
            'seat_price' => '0.00',
        ]);

        $this->assertSame('45.00', $bookingSeat->fresh()->seat_price);
        $this->assertSame('160.00', $bookingData['booking']->fresh()->total_amount);
    }

    public function test_customer_add_ons_page_requires_an_owned_booking_and_shows_database_add_ons(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-ADDON', now()->addDays(2)->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $addon = $this->createCustomerAddOn($flight, 'Owned booking add-on');
        $bookingId = (int) $bookingData['booking']->getKey();

        $this->get(route('flights.add-ons', ['booking_id' => $bookingId]))
            ->assertRedirect(route('login'));

        $this->actingAs($user)
            ->get(route('flights.add-ons', ['booking_id' => $bookingId]))
            ->assertOk()
            ->assertSee('Add-ons')
            ->assertSee('Owned booking add-on')
            ->assertSee('20.00')
            ->assertSee('selections['.$bookingData['passenger']->getKey().']['.$addon->getKey().']', false)
            ->assertDontSee('15 kg')
            ->assertDontSee('20 kg');

        $this->actingAs(User::factory()->create())
            ->get(route('flights.add-ons', ['booking_id' => $bookingId]))
            ->assertNotFound();
    }

    public function test_customer_add_on_selections_are_saved_per_passenger_and_included_in_payment(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-ADDON-PAX', now()->addDays(2)->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $booking = $bookingData['booking'];
        $secondPassenger = BookingPassenger::create([
            'booking_id' => $booking->getKey(), 'gender_id' => $this->femaleGender->getKey(),
            'first_name' => 'Second', 'last_name' => 'Passenger', 'date_of_birth' => '1992-01-01',
        ]);
        $legFare = $bookingData['leg']->fares()->firstOrFail();
        BookingLegFare::create([
            'booking_leg_id' => $bookingData['leg']->getKey(), 'booking_passenger_id' => $secondPassenger->getKey(),
            'fare_id' => $legFare->fare_id, 'currency_id' => $legFare->currency_id,
            'base_fare' => $legFare->base_fare, 'tax_amount' => $legFare->tax_amount,
            'service_fee' => $legFare->service_fee, 'total_fare' => $legFare->total_fare,
        ]);
        app(\App\Services\Bookings::class)->refreshTotalAmount($booking);
        $addon = $this->createCustomerAddOn($flight, 'Passenger specific add-on');
        $bookingId = (int) $booking->getKey();

        $this->actingAs($user)->post(route('flights.add-ons.store'), [
            'booking_id' => $bookingId,
            'selections' => [
                $bookingData['passenger']->getKey() => [$addon->getKey() => 1],
                $secondPassenger->getKey() => [$addon->getKey() => 2],
            ],
        ])->assertRedirect(route('flights.booking-review', ['booking_id' => $bookingId]));

        $this->assertDatabaseHas('booking_add_ons', [
            'booking_passenger_id' => $bookingData['passenger']->getKey(), 'add_on_id' => $addon->getKey(),
            'quantity' => 1, 'unit_price' => '20.00', 'total_price' => '20.00',
        ]);
        $this->assertDatabaseHas('booking_add_ons', [
            'booking_passenger_id' => $secondPassenger->getKey(), 'add_on_id' => $addon->getKey(),
            'quantity' => 2, 'unit_price' => '20.00', 'total_price' => '40.00',
        ]);
        $this->assertSame('290.00', $booking->fresh()->total_amount);

        $this->get(route('flights.booking-review', ['booking_id' => $bookingId]))
            ->assertOk()->assertSee('Passenger specific add-on')->assertSee('60.00')->assertSee('290.00');
        $this->get(route('payment.select', ['booking_id' => $bookingId]))
            ->assertOk()->assertSee('Passenger specific add-on')->assertSee('290.00');
    }

    public function test_skipping_add_ons_saves_an_empty_selection_and_keeps_the_flight_total(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-ADDON-SKIP', now()->addDays(2)->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $addon = $this->createCustomerAddOn($flight, 'Skipped add-on');
        $bookingId = (int) $bookingData['booking']->getKey();
        $this->actingAs($user)->post(route('flights.add-ons.store'), [
            'booking_id' => $bookingId,
            'skip_addons' => '1',
            'selections' => [$bookingData['passenger']->getKey() => [$addon->getKey() => 1]],
        ])->assertRedirect(route('flights.booking-review', ['booking_id' => $bookingId]));

        $this->assertDatabaseMissing('booking_add_ons', [
            'booking_passenger_id' => $bookingData['passenger']->getKey(), 'add_on_id' => $addon->getKey(),
        ]);
        $this->assertSame('115.00', $bookingData['booking']->fresh()->total_amount);
    }

    public function test_booking_review_requires_an_authenticated_booking_owner_and_valid_booking_id(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-REVIEW-OWNER', now()->addDays(2)->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $bookingId = (int) $bookingData['booking']->getKey();

        $this->get(route('flights.booking-review', ['booking_id' => $bookingId]))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('flights.booking-review', ['booking_id' => $bookingId]))->assertOk();
        $this->get(route('flights.booking-review', ['booking_id' => 999999]))->assertNotFound();
    }

    public function test_customer_can_cancel_an_unpaid_booking_from_review_and_release_held_seats(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-REVIEW-CANCEL', now()->addDays(2)->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $booking = $bookingData['booking'];
        $flightSeat = FlightSeat::query()->where('flight_id', $flight->getKey())->firstOrFail();
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        $heldStatus = $this->createMasterDataItem('flight-seat-status', 'held', 'Held');
        $cancelledStatus = $this->createMasterDataItem('booking-status', 'cancelled', 'Cancelled');
        $flightSeat->update(['status_id' => $heldStatus->getKey()]);
        $hold = SeatHold::create([
            'flight_seat_id' => $flightSeat->getKey(),
            'user_id' => $user->getKey(),
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => '0.00',
            'expires_at' => now()->addMinute(),
        ]);

        $this->actingAs($user)
            ->get(route('flights.booking-review', ['booking_id' => $booking->getKey()]))
            ->assertOk()
            ->assertSee('CANCEL BOOKING')
            ->assertSee(route('flights.booking-review.cancel'), false);

        $this->post(route('flights.booking-review.cancel'), ['booking_id' => $booking->getKey()])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success', 'Your unpaid booking was cancelled.');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->getKey(),
            'status_id' => $cancelledStatus->getKey(),
        ]);
        $this->assertNotNull($booking->fresh()->cancelled_at);
        $this->assertDatabaseMissing('seat_holds', ['id' => $hold->getKey()]);
        $this->assertSame('available', $flightSeat->fresh()->status->key);
    }

    public function test_guest_can_cancel_own_unpaid_booking_with_the_booking_session_token(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-GUEST-REVIEW-CANCEL', now()->addDays(2)->toDateString());
        $bookingData = $this->createCustomerBooking($flight, User::factory()->create());
        $booking = $bookingData['booking'];
        $guestToken = 'guest-review-cancellation-token';
        $cancelledStatus = $this->createMasterDataItem('booking-status', 'cancelled', 'Cancelled');
        $booking->update([
            'user_id' => null,
            'guest_access_token' => hash('sha256', $guestToken),
        ]);

        $this->withSession(['customer_booking_token' => $guestToken])
            ->post(route('flights.booking-review.cancel'), ['booking_id' => $booking->getKey()])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');

        $this->assertSame($cancelledStatus->getKey(), $booking->fresh()->status_id);
    }

    public function test_customer_cannot_cancel_another_customers_booking_from_review(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-REVIEW-CANCEL-OWNER', now()->addDays(2)->toDateString());
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $owner);

        $this->actingAs($otherCustomer)
            ->post(route('flights.booking-review.cancel'), [
                'booking_id' => $bookingData['booking']->getKey(),
            ])
            ->assertNotFound();

        $this->assertSame('pending', $bookingData['booking']->fresh()->status->key);
    }

    public function test_booking_review_cancellation_rejects_bookings_that_are_confirmed_or_have_payments(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-REVIEW-CANCEL-ELIGIBILITY', now()->addDays(2)->toDateString());
        $user = User::factory()->create();
        $confirmedBookingData = $this->createCustomerBooking($flight, $user);
        $confirmedStatus = $this->createMasterDataItem('booking-status', 'confirmed', 'Confirmed');
        $confirmedBookingData['booking']->update(['status_id' => $confirmedStatus->getKey()]);

        $this->actingAs($user)
            ->post(route('flights.booking-review.cancel'), [
                'booking_id' => $confirmedBookingData['booking']->getKey(),
            ])
            ->assertSessionHasErrors('booking');
        $this->assertSame($confirmedStatus->getKey(), $confirmedBookingData['booking']->fresh()->status_id);

        $paymentBookingData = $this->createCustomerBooking($flight, $user);
        $pendingPaymentStatus = $this->createMasterDataItem('payment-status', 'pending', 'Pending');
        $paymentMethod = $this->createMasterDataItem('payment-method', 'stripe-card', 'Stripe Card');
        Payment::create([
            'booking_id' => $paymentBookingData['booking']->getKey(),
            'payment_method_id' => $paymentMethod->getKey(),
            'payment_status_id' => $pendingPaymentStatus->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'transaction_reference' => 'review-cancel-payment-'.uniqid(),
            'gateway_name' => 'stripe',
            'amount' => $paymentBookingData['booking']->total_amount,
        ]);

        $this->post(route('flights.booking-review.cancel'), [
            'booking_id' => $paymentBookingData['booking']->getKey(),
        ])->assertSessionHasErrors('booking');
        $this->assertSame('pending', $paymentBookingData['booking']->fresh()->status->key);
    }

    public function test_booking_review_displays_actual_round_trip_flights_and_passenger_name(): void
    {
        $departDate = now()->addDay()->toDateString();
        $returnDate = now()->addDays(3)->toDateString();
        $outbound = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-REVIEW-OUT', $departDate);
        $return = $this->createBookableFlight('NPT', 'RGN', 'UB', 'UB-REVIEW-RETURN', $returnDate);
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($outbound, $user);
        $returnFare = Fare::query()
            ->where('flight_id', $return->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        $returnLeg = BookingLeg::create([
            'booking_id' => $bookingData['booking']->getKey(),
            'flight_id' => $return->getKey(),
            'direction' => 'return',
            'sequence' => 2,
        ]);
        BookingLegFare::create([
            'booking_leg_id' => $returnLeg->getKey(),
            'booking_passenger_id' => $bookingData['passenger']->getKey(),
            'fare_id' => $returnFare->getKey(),
            'currency_id' => $returnFare->currency_id,
            'base_fare' => $returnFare->base_fare,
            'tax_amount' => $returnFare->tax_amount,
            'service_fee' => $returnFare->service_fee,
            'total_fare' => $returnFare->total_fare,
        ]);
        $bookingData['booking']->update(['total_amount' => '230.00']);
        $this->createBookingSeatForPassenger($outbound, $bookingData['passenger']);
        $this->createBookingSeatForPassenger($return, $bookingData['passenger']);
        $this->createStripePaymentMasterData();

        $this->actingAs($user)
            ->get(route('flights.booking-review', [
                'booking_id' => $bookingData['booking']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('UB-REVIEW-OUT')
            ->assertSee('UB-REVIEW-RETURN')
            ->assertSee('Seat Passenger')
            ->assertSee('Yangon')
            ->assertSee('Nay Pyi Taw');

        $bookingData['booking']->update([
            'status_id' => MasterDataItem::query()
                ->where('key', 'confirmed')
                ->firstOrFail()
                ->getKey(),
        ]);
        Payment::create([
            'booking_id' => $bookingData['booking']->getKey(),
            'payment_method_id' => MasterDataItem::query()
                ->where('key', 'stripe-card')
                ->firstOrFail()
                ->getKey(),
            'payment_status_id' => MasterDataItem::query()
                ->where('key', 'paid')
                ->firstOrFail()
                ->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'transaction_reference' => 'cs_round_trip_review',
            'gateway_name' => 'stripe',
            'gateway_transaction_id' => 'pi_round_trip_review',
            'amount' => '230.00',
            'paid_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('payment.confirmation', [
                'booking_id' => $bookingData['booking']->getKey(),
            ]))
            ->assertOk()
            ->assertSee('UB-REVIEW-OUT')
            ->assertSee('UB-REVIEW-RETURN')
            ->assertSee('Seat Passenger')
            ->assertSee('pi_round_trip_review')
            ->assertSee('230.00');
    }

    public function test_customer_cannot_save_an_add_on_that_is_not_in_database_for_the_booking(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-ADDON-INVALID', now()->addDays(2)->toDateString());
        $user = User::factory()->create();
        $bookingData = $this->createCustomerBooking($flight, $user);
        $this->actingAs($user)->post(route('flights.add-ons.store'), [
            'booking_id' => $bookingData['booking']->getKey(),
            'selections' => [$bookingData['passenger']->getKey() => [999999 => 1]],
        ])->assertSessionHasErrors('addons');
        $this->assertDatabaseCount('booking_add_ons', 0);
    }

    public function test_promotional_fare_add_on_rule_distinguishes_standard_and_promotional_bookings(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-PROMO-RULE', now()->addDays(2)->toDateString());
        $addon = $this->createCustomerAddOn($flight, 'Promo-restricted add-on', false);
        $standardUser = User::factory()->create();
        $standardBooking = $this->createCustomerBooking($flight, $standardUser);
        $this->actingAs($standardUser)
            ->get(route('flights.add-ons', ['booking_id' => $standardBooking['booking']->getKey()]))
            ->assertOk()->assertSee('Promo-restricted add-on');

        $flight->fares()->update(['is_promotional' => true]);
        $promoUser = User::factory()->create();
        $promoBooking = $this->createCustomerBooking($flight, $promoUser);
        $this->actingAs($promoUser)
            ->get(route('flights.add-ons', ['booking_id' => $promoBooking['booking']->getKey()]))
            ->assertOk()->assertDontSee('Promo-restricted add-on');
        $this->post(route('flights.add-ons.store'), [
            'booking_id' => $promoBooking['booking']->getKey(),
            'selections' => [$promoBooking['passenger']->getKey() => [$addon->getKey() => 1]],
        ])->assertSessionHasErrors('addons');
    }

    public function test_add_on_can_be_enabled_for_promotional_fares_without_changing_standard_fare_access(): void
    {
        $flight = $this->createBookableFlight('RGN', 'NPT', 'UB', 'UB-PROMO-ALLOW', now()->addDays(2)->toDateString());
        $addon = $this->createCustomerAddOn($flight, 'Promo-enabled add-on', true);
        $standardUser = User::factory()->create();
        $standardBooking = $this->createCustomerBooking($flight, $standardUser);
        $this->actingAs($standardUser)
            ->get(route('flights.add-ons', ['booking_id' => $standardBooking['booking']->getKey()]))
            ->assertOk()->assertSee('Promo-enabled add-on');

        $flight->fares()->update(['is_promotional' => true]);
        $promoUser = User::factory()->create();
        $promoBooking = $this->createCustomerBooking($flight, $promoUser);
        $this->actingAs($promoUser)
            ->get(route('flights.add-ons', ['booking_id' => $promoBooking['booking']->getKey()]))
            ->assertOk()->assertSee('Promo-enabled add-on');
    }

    private function createCustomerAddOn(Flight $flight, string $name, bool $allowPromoFares = false): AddOn
    {
        $type = $this->createMasterDataItem('add-on-type', 'test-'.uniqid(), 'Test add-on');
        $addon = AddOn::create([
            'airline_id' => $flight->airline_id,
            'add_on_type_id' => $type->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'status_id' => $this->activeStatus->getKey(),
            'name' => $name,
            'code' => 'TEST-'.strtoupper(uniqid()),
            'description' => 'Database-backed test add-on.',
            'price' => '20.00',
            'is_active' => true,
        ]);
        $rule = AddOnRule::create([
            'add_on_id' => $addon->getKey(),
            'promo_fares' => $allowPromoFares,
        ]);
        $rule->cabins()->attach($this->economyClass->getKey());

        return $addon;
    }

    private function createCustomerBooking(Flight $flight, User $user): array
    {
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        $booking = Booking::create([
            'user_id' => $user->getKey(),
            'flight_id' => $flight->getKey(),
            'status_id' => MasterDataItem::query()
                ->whereHas('category', fn ($query) => $query->where('key', 'booking-status'))
                ->where('key', 'pending')
                ->firstOrFail()
                ->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'booking_reference' => 'BK-'.uniqid(),
            'total_amount' => $fare->total_fare,
        ]);
        $leg = BookingLeg::create([
            'booking_id' => $booking->getKey(),
            'flight_id' => $flight->getKey(),
            'direction' => 'outbound',
            'sequence' => 1,
        ]);
        $passenger = BookingPassenger::create([
            'booking_id' => $booking->getKey(),
            'gender_id' => $this->maleGender->getKey(),
            'first_name' => 'Seat',
            'last_name' => 'Passenger',
            'date_of_birth' => '1990-01-01',
        ]);
        BookingLegFare::create([
            'booking_leg_id' => $leg->getKey(),
            'booking_passenger_id' => $passenger->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'total_fare' => $fare->total_fare,
        ]);

        return compact('booking', 'leg', 'passenger');
    }

    private function createBookingSeatForPassenger(
        Flight $flight,
        BookingPassenger $passenger
    ): BookingSeat {
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        $flightSeat = FlightSeat::query()
            ->where('flight_id', $flight->getKey())
            ->firstOrFail();

        return BookingSeat::create([
            'booking_passenger_id' => $passenger->getKey(),
            'flight_seat_id' => $flightSeat->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'seat_price' => $fare->total_fare,
        ]);
    }

    private function addPassengerToCustomerBooking(
        array $bookingData,
        Flight $flight,
        int $index
    ): BookingPassenger
    {
        $fare = Fare::query()
            ->where('flight_id', $flight->getKey())
            ->where('seat_class_id', $this->economyClass->getKey())
            ->firstOrFail();
        $passenger = BookingPassenger::create([
            'booking_id' => $bookingData['booking']->getKey(),
            'gender_id' => $this->maleGender->getKey(),
            'first_name' => 'Passenger '.$index,
            'last_name' => 'Seat',
            'date_of_birth' => '1990-01-01',
        ]);
        BookingLegFare::create([
            'booking_leg_id' => $bookingData['leg']->getKey(),
            'booking_passenger_id' => $passenger->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'total_fare' => $fare->total_fare,
        ]);

        return $passenger;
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
            'state_id' => $state->getKey(),
            'source_id' => 'flight-search-'.$code,
            'name' => $name,
        ]) : null;
        $address = Address::forceCreate([
            'addressable_type' => Airport::class,
            'addressable_id' => 0,
            'country_id' => $country->getKey(),
            'state_id' => $state?->getKey(),
            'district_id' => $district?->getKey(),
            'address_line_1' => 'Airport Road',
            'is_default' => false,
        ]);
        $airport = Airport::create([
            'status_id' => $status->getKey(),
            'address_id' => $address->getKey(),
            'airport_code' => $code,
            'name' => $name,
            'timezone' => 'Asia/Yangon',
        ]);
        $address->forceFill(['addressable_id' => $airport->getKey()])->save();

        return $airport;
    }

    private function createMasterDataItem(string $categoryKey, string $key, string $value): MasterDataItem
    {
        $category = MasterDataCategory::query()->firstOrCreate(
            ['key' => $categoryKey],
            [
                'name' => ucfirst(str_replace('-', ' ', $categoryKey)),
                'is_active' => true,
            ]
        );

        return MasterDataItem::create([
            'master_data_category_id' => $category->getKey(),
            'key' => $key,
            'value' => $value,
            'label' => $value,
            'is_active' => true,
        ]);
    }

    private function ensureActiveFlightSeatStatus(string $key, string $value): MasterDataItem
    {
        $status = MasterDataItem::query()
            ->where('key', $key)
            ->whereHas('category', fn ($query) => $query->where('key', 'flight-seat-status'))
            ->first();

        if ($status === null) {
            return $this->createMasterDataItem('flight-seat-status', $key, $value);
        }

        $status->forceFill(['is_active' => true])->save();

        return $status;
    }

    private function createStripePaymentMasterData(): void
    {
        $this->createMasterDataItem('payment-status', 'paid', 'Paid');
        $this->createMasterDataItem('payment-method', 'stripe-card', 'Stripe Card');
        $this->createMasterDataItem('booking-status', 'confirmed', 'Confirmed');
        $this->createMasterDataItem('ticket-status', 'issued', 'Issued');
    }

    private function createStripeSession(
        int $bookingId,
        User $user,
        int $amountTotal,
        string $currency,
        string $paymentStatus = 'paid'
    ): \Stripe\Checkout\Session {
        $session = new \Stripe\Checkout\Session('cs_test_123');
        $session->status = 'complete';
        $session->payment_status = $paymentStatus;
        $session->payment_intent = 'pi_test_123';
        $session->amount_total = $amountTotal;
        $session->currency = $currency;
        $session->client_reference_id = (string) $bookingId;
        $session->metadata = [
            'booking_id' => (string) $bookingId,
            'customer_id' => (string) $user->getKey(),
        ];

        return $session;
    }

    private function createBookableFlight(
        string $from,
        string $to,
        string $airlineCode,
        string $flightNumber,
        string $departureDate,
        int $availableSeats = 2
    ): Flight {
        $airline = Airline::query()->firstOrCreate(
            ['airline_code' => $airlineCode],
            [
                'status_id' => $this->activeStatus->getKey(),
                'name' => $airlineCode === 'UB' ? 'Myanmar National Airlines' : 'Air KBZ',
            ]
        );
        $aircraft = Aircraft::create([
            'airline_id' => $airline->getKey(),
            'status_id' => $this->activeStatus->getKey(),
            'aircraft_code' => str_replace(' ', '', $flightNumber).'-'.uniqid(),
            'model' => 'Test Aircraft',
        ]);
        $departureAirport = Airport::query()->where('airport_code', $from)->firstOrFail();
        $arrivalAirport = Airport::query()->where('airport_code', $to)->firstOrFail();
        $departure = Carbon::parse($departureDate.' 08:00:00');
        $flight = Flight::create([
            'airline_id' => $airline->getKey(),
            'aircraft_id' => $aircraft->getKey(),
            'departure_airport_id' => $departureAirport->getKey(),
            'arrival_airport_id' => $arrivalAirport->getKey(),
            'status_id' => $this->scheduledFlightStatus->getKey(),
            'flight_number' => $flightNumber,
            'departure_datetime' => $departure,
            'arrival_datetime' => $departure->copy()->addHour(),
        ]);

        for ($seatIndex = 0; $seatIndex < $availableSeats; $seatIndex++) {
            $column = \chr(\ord('A') + $seatIndex);
            $aircraftSeat = AircraftSeat::create([
                'aircraft_id' => $aircraft->getKey(),
                'seat_class_id' => $this->economyClass->getKey(),
                'seat_number' => '11'.$column,
                'row_number' => 11,
                'seat_column' => $column,
                'is_active' => true,
            ]);
            FlightSeat::create([
                'flight_id' => $flight->getKey(),
                'aircraft_seat_id' => $aircraftSeat->getKey(),
                'status_id' => $this->availableSeatStatus->getKey(),
            ]);
        }

        Fare::create([
            'flight_id' => $flight->getKey(),
            'seat_class_id' => $this->economyClass->getKey(),
            'currency_id' => $this->usdCurrency->getKey(),
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '5.00',
            'total_fare' => '115.00',
            'is_active' => true,
        ]);

        return $flight;
    }
}
