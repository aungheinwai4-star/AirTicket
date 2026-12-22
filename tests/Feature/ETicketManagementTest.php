<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\BookingLeg;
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
use App\Models\Ticket;
use App\Models\User;
use App\Services\Tickets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ETicketManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_e_ticket_workflow_pages_render_and_sidebar_links_are_active(): void
    {
        $references = $this->createTicketReferences();
        $this->createTicket($references['bookingSeat1'], $references['issued'], 'SJ2026117001');
        $this->createTicket($references['bookingSeat2'], $references['issued'], 'SJ2026117002');
        $role = ['roleSlug' => 'ticket-manager'];
        $this->actingAs($this->createTicketManager());

        $this->get(route('role.etickets.index', $role))
            ->assertOk()
            ->assertSee('E-Ticket List')
            ->assertSee('SJ2026117001')
            ->assertDontSee('Edit')
            ->assertDontSee('Delete')
            ->assertSee('Ticket Status')
            ->assertDontSee('Create E-Ticket')
            ->assertSee(route('role.etickets.index', $role), false);

        foreach ([
            'role.etickets.search' => 'Search &amp; Filter E-Tickets',
            'role.etickets.lookup' => 'Find Ticket Details',
            'role.etickets.status' => 'Manage Ticket Status',
        ] as $routeName => $heading) {
            $this->get(route($routeName, $role))
                ->assertOk()
                ->assertSee($heading, false);
        }
    }

    public function test_tickets_can_be_searched_viewed_downloaded_printed_and_statused(): void
    {
        $references = $this->createTicketReferences();
        $this->createTicket($references['bookingSeat1'], $references['issued'], 'SJ2026117001');
        $this->createTicket($references['bookingSeat2'], $references['issued'], 'SJ2026117002');
        $role = ['roleSlug' => 'ticket-manager'];
        $this->actingAs($this->createTicketManager());

        $this->get(route('role.etickets.index', $role + ['search' => 'May']))
            ->assertOk()
            ->assertSee('May Thazin')
            ->assertDontSee('Aung Hein Wai');

        $this->get(route('role.etickets.search', $role + ['pnr' => '7002', 'status' => 'Active']))
            ->assertOk()
            ->assertSee('Search Results (1 found)')
            ->assertSee('SJ2026117002')
            ->assertDontSee('SJ2026117001');

        $ticketRoute = $role + ['ticket' => 'SJ2026117001'];
        $this->get(route('role.etickets.show', $ticketRoute))
            ->assertOk()
            ->assertSee('E-Ticket Details')
            ->assertDontSee('Edit E-Ticket')
            ->assertSee('Aung Hein Wai')
            ->assertSee('TST100')
            ->assertSee('12A');

        $this->post(route('role.etickets.lookup.submit', $role), ['pnr' => 'sj2026117001'])
            ->assertRedirect(route('role.etickets.show', $ticketRoute));

        $this->get(route('role.etickets.print', $ticketRoute))
            ->assertOk()
            ->assertSee('Download / Print E-Ticket');

        $this->get(route('role.etickets.download', $ticketRoute))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->put(route('role.etickets.status.update', $role), [
            'pnr' => 'SJ2026117001',
            'status' => 'Used',
            'remarks' => 'Passenger boarded.',
        ])->assertRedirect(route('role.etickets.status', $role + ['pnr' => 'SJ2026117001']))
            ->assertSessionHas('status', 'E-ticket status updated successfully.');

        $this->assertDatabaseHas('tickets', [
            'ticket_number' => 'SJ2026117001',
            'ticket_status_id' => $references['used']->id,
        ]);
        $this->assertSame('Passenger boarded.', session('admin_e_ticket_history')[0]['remarks']);
        $this->get(route('role.etickets.status', $role + ['pnr' => 'SJ2026117001']))
            ->assertOk()
            ->assertSee('Current: Used');
    }

    public function test_booking_references_find_all_passenger_tickets_without_ambiguously_updating_status(): void
    {
        $references = $this->createTicketReferences();
        $this->createTicket($references['bookingSeat1'], $references['issued'], 'SJ2026117001');
        $this->createTicket($references['bookingSeat2'], $references['issued'], 'SJ2026117002');
        $role = ['roleSlug' => 'ticket-manager'];
        $this->actingAs($this->createTicketManager());

        foreach (['pnr-ticket-1001', 'bk-ticket-1001'] as $bookingReference) {
            $this->post(route('role.etickets.lookup.submit', $role), ['pnr' => $bookingReference])
                ->assertRedirect(route('role.etickets.index', $role + ['search' => strtoupper($bookingReference)]))
                ->assertSessionHas('status', 'Multiple e-tickets were found for this booking. Select a passenger ticket from the list.');
        }

        $this->get(route('role.etickets.index', $role + ['search' => 'PNR-TICKET-1001']))
            ->assertOk()
            ->assertSee('SJ2026117001')
            ->assertSee('SJ2026117002');

        $this->get(route('role.etickets.search', $role + ['pnr' => 'PNR-TICKET-1001']))
            ->assertOk()
            ->assertSee('Search Results (2 found)')
            ->assertSee('SJ2026117001')
            ->assertSee('SJ2026117002');

        $this->get(route('role.etickets.status', $role + ['pnr' => 'PNR-TICKET-1001']))
            ->assertOk()
            ->assertSee('Multiple e-tickets match this booking.')
            ->assertSee('SJ2026117001')
            ->assertSee('SJ2026117002');

        $this->put(route('role.etickets.status.update', $role), [
            'pnr' => 'PNR-TICKET-1001',
            'status' => 'Used',
        ])->assertRedirect(route('role.etickets.status', $role + ['pnr' => 'PNR-TICKET-1001']))
            ->assertSessionHasErrors('pnr');

        $this->assertDatabaseHas('tickets', [
            'ticket_number' => 'SJ2026117001',
            'ticket_status_id' => $references['issued']->id,
        ]);
        $this->assertDatabaseHas('tickets', [
            'ticket_number' => 'SJ2026117002',
            'ticket_status_id' => $references['issued']->id,
        ]);

        $this->put(route('role.etickets.status.update', $role), [
            'pnr' => 'sj2026117001',
            'status' => 'Used',
        ])->assertRedirect(route('role.etickets.status', $role + ['pnr' => 'SJ2026117001']))
            ->assertSessionHas('status', 'E-ticket status updated successfully.');

        $this->assertDatabaseHas('tickets', [
            'ticket_number' => 'SJ2026117001',
            'ticket_status_id' => $references['used']->id,
        ]);
        $this->assertDatabaseHas('tickets', [
            'ticket_number' => 'SJ2026117002',
            'ticket_status_id' => $references['issued']->id,
        ]);
    }

    public function test_automatic_ticket_generation_is_unique_for_multiple_passengers(): void
    {
        $references = $this->createTicketReferences();
        $tickets = app(Tickets::class)->generateForBooking($references['booking']->id);

        $this->assertCount(2, $tickets);
        $this->assertCount(2, $tickets->pluck('ticket_number')->unique());
        $this->assertEqualsCanonicalizing(
            [$references['bookingSeat1']->id, $references['bookingSeat2']->id],
            $tickets->pluck('booking_seat_id')->all()
        );
        $this->assertDatabaseCount('tickets', 2);

        $repeated = app(Tickets::class)->generateForBooking($references['booking']->id);
        $this->assertCount(2, $repeated);
        $this->assertEqualsCanonicalizing(
            $tickets->pluck('id')->all(),
            $repeated->pluck('id')->all()
        );
        $this->assertDatabaseCount('tickets', 2);
        $this->assertFalse(Route::has('role.etickets.create'));
        $this->assertFalse(Route::has('role.etickets.store'));
    }

    public function test_round_trip_generation_creates_one_ticket_per_booking_seat_and_maps_return_flight(): void
    {
        $references = $this->createTicketReferences();
        $booking = $references['booking'];
        $outbound = $booking->flight;
        $returnFlight = Flight::create([
            'airline_id' => $outbound->airline_id,
            'aircraft_id' => $outbound->aircraft_id,
            'departure_airport_id' => $outbound->arrival_airport_id,
            'arrival_airport_id' => $outbound->departure_airport_id,
            'status_id' => $outbound->status_id,
            'flight_number' => 'TST101',
            'departure_datetime' => '2026-11-18 10:30:00',
            'arrival_datetime' => '2026-11-18 13:30:00',
        ]);
        $returnFare = Fare::create([
            'flight_id' => $returnFlight->id,
            'seat_class_id' => $references['bookingSeat1']->fare->seat_class_id,
            'currency_id' => $booking->currency_id,
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '5.00',
            'total_fare' => '115.00',
            'is_active' => true,
        ]);
        BookingLeg::create([
            'booking_id' => $booking->id,
            'flight_id' => $returnFlight->id,
            'direction' => 'return',
            'sequence' => 2,
        ]);
        $returnSeat = $this->createBookingSeat(
            $references['passenger1'],
            $outbound->aircraft,
            $returnFlight,
            $returnFare,
            $booking->currency,
            $references['bookingSeat1']->fare->seatClass,
            $references['bookingSeat1']->flightSeat->status,
            '14C'
        );

        $generated = app(Tickets::class)->generateForBooking($booking->id);

        $this->assertCount(3, $generated);
        $this->assertEqualsCanonicalizing(
            [
                $references['bookingSeat1']->id,
                $references['bookingSeat2']->id,
                $returnSeat->id,
            ],
            $generated->pluck('booking_seat_id')->all()
        );
        $returnTicket = $generated->firstWhere('booking_seat_id', $returnSeat->id);
        $record = app(Tickets::class)->adminRecord($returnTicket->fresh());
        $this->assertSame('TST101', $record['flight']);
        $this->assertSame('SIN → RGN', $record['route']);
        $this->assertSame('14C', $record['seat']);
        $this->assertSame('Aung Hein Wai', $record['passenger']);
        $this->assertSame(115.0, $record['total_amount']);
        $this->assertSame(100.0, $record['base_fare']);
        $this->assertSame(10.0, $record['tax_amount']);
        $this->assertSame(5.0, $record['service_fee']);

        $repeated = app(Tickets::class)->generateForBooking($booking->id);
        $this->assertCount(3, $repeated);
        $this->assertDatabaseCount('tickets', 3);
    }

    public function test_ticket_total_uses_fare_components_not_seat_upgrade_amount(): void
    {
        $references = $this->createTicketReferences();
        $references['bookingSeat1']->update([
            'base_fare' => '140.00',
            'tax_amount' => '15.00',
            'service_fee' => '5.00',
            'seat_price' => '45.00',
        ]);

        $ticket = app(Tickets::class)
            ->generateForBooking($references['booking']->id)
            ->firstOrFail();
        $record = app(Tickets::class)->adminRecord($ticket->fresh());

        $this->assertSame(140.0, $record['base_fare']);
        $this->assertSame(15.0, $record['tax_amount']);
        $this->assertSame(5.0, $record['service_fee']);
        $this->assertSame(160.0, $record['total_amount']);
        $this->assertSame(160.0, $record['amount']);
    }

    public function test_ticket_record_includes_passenger_passport_gender_and_phone(): void
    {
        $references = $this->createTicketReferences();
        $gender = $this->createMasterItem('gender', 'female', 'Female');
        $references['passenger1']->update([
            'gender_id' => $gender->getKey(),
            'passport_number' => 'MM1234567',
            'phone' => '+959 777 123 456',
        ]);

        $ticket = app(Tickets::class)
            ->generateForBooking($references['booking']->id)
            ->firstOrFail();
        $record = app(Tickets::class)->adminRecord($ticket->fresh());

        $this->assertSame('MM1234567', $record['passport_number']);
        $this->assertSame('Female', $record['gender']);
        $this->assertSame('+959 777 123 456', $record['phone']);
    }

    public function test_automatic_generation_converts_seat_holds_to_booking_seats(): void
    {
        $references = $this->createTicketReferences();
        $bookingSeat1 = $references['bookingSeat1'];
        $bookingSeat2 = $references['bookingSeat2'];
        $bookingSeat1->delete();
        $bookingSeat2->delete();

        $this->createSeatHold($references['passenger1'], $bookingSeat1);
        $this->createSeatHold($references['passenger2'], $bookingSeat2);

        $generated = app(Tickets::class)->generateForBooking($references['booking']->id);

        $this->assertCount(2, $generated);
        $this->assertDatabaseCount('booking_seats', 2);
        $this->assertDatabaseCount('tickets', 2);
        $this->assertDatabaseCount('seat_holds', 0);
        $this->assertSame(
            'booked',
            $bookingSeat1->flightSeat->fresh()->status->key
        );
        $this->assertSame(
            'booked',
            $bookingSeat2->flightSeat->fresh()->status->key
        );
    }

    public function test_round_trip_generation_converts_both_seat_holds_without_duplicates(): void
    {
        $references = $this->createTicketReferences();
        $booking = $references['booking'];
        $passenger = $references['passenger1'];
        $outboundSeat = $references['bookingSeat1'];
        $outboundSeat->delete();
        $references['bookingSeat2']->delete();

        $outboundFlight = $booking->flight;
        BookingLeg::create([
            'booking_id' => $booking->id,
            'flight_id' => $outboundFlight->id,
            'direction' => 'outbound',
            'sequence' => 1,
        ]);

        $returnFlight = Flight::create([
            'airline_id' => $outboundFlight->airline_id,
            'aircraft_id' => $outboundFlight->aircraft_id,
            'departure_airport_id' => $outboundFlight->arrival_airport_id,
            'arrival_airport_id' => $outboundFlight->departure_airport_id,
            'status_id' => $outboundFlight->status_id,
            'flight_number' => 'TST101',
            'departure_datetime' => '2026-11-18 10:30:00',
            'arrival_datetime' => '2026-11-18 13:30:00',
        ]);
        BookingLeg::create([
            'booking_id' => $booking->id,
            'flight_id' => $returnFlight->id,
            'direction' => 'return',
            'sequence' => 2,
        ]);

        $returnFare = Fare::create([
            'flight_id' => $returnFlight->id,
            'seat_class_id' => $outboundSeat->fare->seat_class_id,
            'currency_id' => $booking->currency_id,
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '5.00',
            'total_fare' => '115.00',
            'is_active' => true,
        ]);
        $returnAircraftSeat = AircraftSeat::create([
            'aircraft_id' => $outboundFlight->aircraft_id,
            'seat_class_id' => $outboundSeat->fare->seat_class_id,
            'seat_number' => '14C',
            'row_number' => 14,
            'seat_column' => 'C',
            'is_active' => true,
        ]);
        $returnFlightSeat = FlightSeat::create([
            'flight_id' => $returnFlight->id,
            'aircraft_seat_id' => $returnAircraftSeat->id,
            'status_id' => $outboundSeat->flightSeat->status_id,
        ]);

        $this->createSeatHold($passenger, $outboundSeat);
        SeatHold::create([
            'flight_seat_id' => $returnFlightSeat->id,
            'user_id' => $passenger->booking->user_id,
            'booking_passenger_id' => $passenger->id,
            'fare_id' => $returnFare->id,
            'currency_id' => $booking->currency_id,
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '5.00',
            'seat_price' => '115.00',
            'expires_at' => now()->addMinutes(15),
        ]);

        $generated = app(Tickets::class)->generateForBooking($booking->id);
        $repeated = app(Tickets::class)->generateForBooking($booking->id);

        $this->assertCount(2, $generated);
        $this->assertCount(2, $repeated);
        $this->assertDatabaseCount('booking_seats', 2);
        $this->assertDatabaseCount('seat_holds', 0);
        $this->assertSame('booked', $outboundSeat->flightSeat->fresh()->status->key);
        $this->assertSame('booked', $returnFlightSeat->fresh()->status->key);
    }

    public function test_expired_seat_hold_is_released_during_ticket_generation(): void
    {
        $references = $this->createTicketReferences();
        $bookingSeat = $references['bookingSeat1'];
        $bookingSeat->delete();
        $this->createSeatHold(
            $references['passenger1'],
            $bookingSeat,
            now()->subMinute()->toDateTimeString()
        );

        app(Tickets::class)->generateForBooking($references['booking']->id);

        $this->assertDatabaseCount('seat_holds', 0);
        $this->assertDatabaseCount('booking_seats', 1);
        $this->assertSame('available', $bookingSeat->flightSeat->fresh()->status->key);
    }

    public function test_failed_payment_does_not_generate_tickets(): void
    {
        $references = $this->createTicketReferences();
        Payment::query()
            ->where('booking_id', $references['booking']->id)
            ->update([
                'payment_status_id' => $references['failed']->id,
                'paid_at' => null,
            ]);

        $this->assertTicketGenerationFails($references['booking']->id);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_unpaid_booking_does_not_generate_tickets(): void
    {
        $references = $this->createTicketReferences();
        $references['booking']->update(['status_id' => $references['pending']->id]);

        $this->assertTicketGenerationFails($references['booking']->id);
        $this->assertDatabaseCount('tickets', 0);
    }

    public function test_unknown_pnr_is_reported_as_a_validation_error(): void
    {
        $this->createTicketReferences();
        $this->actingAs($this->createTicketManager())
            ->from(route('role.etickets.lookup', ['roleSlug' => 'ticket-manager']))
            ->post(route('role.etickets.lookup.submit', ['roleSlug' => 'ticket-manager']), [
                'pnr' => 'UNKNOWN123',
            ])
            ->assertRedirect(route('role.etickets.lookup', ['roleSlug' => 'ticket-manager']))
            ->assertSessionHasErrors('pnr');
    }

    public function test_e_ticket_management_requires_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'ticket-manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.etickets.index', ['roleSlug' => 'ticket-manager']))
            ->assertForbidden();
    }

    private function createTicket(BookingSeat $bookingSeat, MasterDataItem $status, string $number): Ticket
    {
        return Ticket::create([
            'booking_seat_id' => $bookingSeat->id,
            'ticket_status_id' => $status->id,
            'ticket_number' => $number,
            'issued_at' => '2026-11-17 10:00:00',
        ]);
    }

    private function createTicketReferences(): array
    {
        $generalStatus = $this->createMasterItem('status', 'active', 'Active');
        $flightStatus = $this->createMasterItem('flight-status', 'scheduled', 'Scheduled');
        $pending = $this->createMasterItem('booking-status', 'pending', 'Pending');
        $confirmed = $this->createMasterItem('booking-status', 'confirmed', 'Confirmed');
        $seatClass = $this->createMasterItem('seat-class', 'economy', 'Economy');
        $seatStatus = $this->createMasterItem('flight-seat-status', 'available', 'Available');
        $this->createMasterItem('flight-seat-status', 'booked', 'Booked');
        $currency = $this->createMasterItem('currency', 'USD', 'US Dollar');
        $paymentStatus = $this->createMasterItem('payment-status', 'paid', 'Paid');
        $failed = $this->createMasterItem('payment-status', 'failed', 'Failed');
        $paymentMethod = $this->createMasterItem('payment-method', 'stripe-card', 'Credit / Debit Card');
        $issued = $this->createMasterItem('ticket-status', 'issued', 'Issued');
        $used = $this->createMasterItem('ticket-status', 'used', 'Used');
        $cancelled = $this->createMasterItem('ticket-status', 'cancelled', 'Cancelled');
        $refunded = $this->createMasterItem('ticket-status', 'refunded', 'Refunded');

        $airline = Airline::create([
            'status_id' => $generalStatus->id,
            'name' => 'Test Airways',
            'airline_code' => 'TST',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->id,
            'status_id' => $generalStatus->id,
            'aircraft_code' => 'TST-001',
            'model' => 'Test Aircraft',
        ]);
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $generalStatus, $country);
        $arrival = $this->createAirport('SIN', 'Singapore Airport', $generalStatus, $country);
        $flight = Flight::create([
            'airline_id' => $airline->id,
            'aircraft_id' => $aircraft->id,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $arrival->id,
            'status_id' => $flightStatus->id,
            'flight_number' => 'TST100',
            'departure_datetime' => '2026-11-17 10:30:00',
            'arrival_datetime' => '2026-11-17 13:30:00',
        ]);
        $fare = Fare::create([
            'flight_id' => $flight->id,
            'seat_class_id' => $seatClass->id,
            'currency_id' => $currency->id,
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '5.00',
            'total_fare' => '115.00',
            'is_active' => true,
        ]);
        $customer = User::factory()->create([
            'first_name' => 'Aung',
            'middle_name' => null,
            'last_name' => 'Hein Wai',
        ]);
        $booking = Booking::create([
            'user_id' => $customer->id,
            'flight_id' => $flight->id,
            'status_id' => $confirmed->id,
            'currency_id' => $currency->id,
            'booking_reference' => 'BK-TICKET-1001',
            'pnr' => 'PNR-TICKET-1001',
            'total_amount' => '230.00',
            'contact_email' => $customer->email,
            'booked_at' => now(),
        ]);
        $passenger1 = BookingPassenger::create([
            'booking_id' => $booking->id,
            'first_name' => 'Aung',
            'last_name' => 'Hein Wai',
            'email' => 'aungheinwai@gmail.com',
            'phone' => '+959 123 456 789',
        ]);
        $passenger2 = BookingPassenger::create([
            'booking_id' => $booking->id,
            'first_name' => 'May',
            'last_name' => 'Thazin',
            'email' => 'may.thazin@example.com',
            'phone' => '+959 421 555 018',
        ]);
        $bookingSeat1 = $this->createBookingSeat(
            $passenger1,
            $aircraft,
            $flight,
            $fare,
            $currency,
            $seatClass,
            $seatStatus,
            '12A'
        );
        $bookingSeat2 = $this->createBookingSeat(
            $passenger2,
            $aircraft,
            $flight,
            $fare,
            $currency,
            $seatClass,
            $seatStatus,
            '22B'
        );
        Payment::create([
            'booking_id' => $booking->id,
            'payment_method_id' => $paymentMethod->id,
            'payment_status_id' => $paymentStatus->id,
            'currency_id' => $currency->id,
            'transaction_reference' => 'PAY-TICKET-1001',
            'gateway_name' => 'Test Gateway',
            'gateway_transaction_id' => 'GW-TICKET-1001',
            'amount' => '230.00',
            'paid_at' => now(),
        ]);

        return compact(
            'issued',
            'used',
            'cancelled',
            'refunded',
            'pending',
            'confirmed',
            'failed',
            'booking',
            'passenger1',
            'passenger2',
            'bookingSeat1',
            'bookingSeat2'
        );
    }

    private function createSeatHold(
        BookingPassenger $passenger,
        BookingSeat $bookingSeat,
        ?string $expiresAt = null
    ): void
    {
        SeatHold::create([
            'flight_seat_id' => $bookingSeat->flight_seat_id,
            'user_id' => $passenger->booking->user_id,
            'booking_passenger_id' => $passenger->id,
            'fare_id' => $bookingSeat->fare_id,
            'currency_id' => $bookingSeat->currency_id,
            'base_fare' => $bookingSeat->base_fare,
            'tax_amount' => $bookingSeat->tax_amount,
            'service_fee' => $bookingSeat->service_fee,
            'seat_price' => $bookingSeat->seat_price,
            'expires_at' => $expiresAt ?? now()->addMinutes(15),
        ]);
    }

    private function assertTicketGenerationFails(int $bookingId): void
    {
        try {
            app(Tickets::class)->generateForBooking($bookingId);
            $this->fail('Ticket generation should have failed.');
        } catch (ValidationException $exception) {
            $this->assertNotEmpty($exception->errors());
        }
    }

    private function createBookingSeat(
        BookingPassenger $passenger,
        Aircraft $aircraft,
        Flight $flight,
        Fare $fare,
        MasterDataItem $currency,
        MasterDataItem $seatClass,
        MasterDataItem $seatStatus,
        string $seatNumber
    ): BookingSeat {
        $aircraftSeat = AircraftSeat::create([
            'aircraft_id' => $aircraft->id,
            'seat_class_id' => $seatClass->id,
            'seat_number' => $seatNumber,
            'row_number' => (int) substr($seatNumber, 0, -1),
            'seat_column' => substr($seatNumber, -1),
            'is_active' => true,
        ]);
        $flightSeat = FlightSeat::create([
            'flight_id' => $flight->id,
            'aircraft_seat_id' => $aircraftSeat->id,
            'status_id' => $seatStatus->id,
        ]);

        return BookingSeat::create([
            'booking_passenger_id' => $passenger->id,
            'flight_seat_id' => $flightSeat->id,
            'fare_id' => $fare->id,
            'currency_id' => $currency->id,
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '5.00',
            'seat_price' => '115.00',
        ]);
    }

    private function createMasterItem(string $categoryKey, string $key, string $label): MasterDataItem
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => $categoryKey],
            ['name' => ucfirst($categoryKey), 'is_active' => true]
        );

        return MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => $key,
            'value' => $label,
            'label' => $label,
            'sort_order' => 1,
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

    private function createTicketManager(): User
    {
        $permission = Permission::firstOrCreate(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'ticket-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
