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
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketRecordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_records_require_full_payment_and_preserve_issued_ticket_details(): void
    {
        $user = $this->createTicketManager();
        $references = $this->createTicketReferences();
        $role = ['roleSlug' => 'ticket-manager'];
        $bookingSeat = $references['bookingSeat'];

        $this->actingAs($user)
            ->get(route('role.ticket-records.create', $role))
            ->assertOk()
            ->assertSee('Create ticket');

        $payload = [
            'booking_seat_id' => $bookingSeat->getKey(),
            'ticket_status_id' => $references['issuedStatus']->getKey(),
            'ticket_number' => 'tk-test-1001',
        ];

        $this->from(route('role.ticket-records.create', $role))
            ->post(route('role.ticket-records.store', $role), $payload)
            ->assertRedirect(route('role.ticket-records.create', $role))
            ->assertSessionHasErrors('booking_seat_id');

        Payment::create([
            'booking_id' => $references['booking']->getKey(),
            'payment_method_id' => $references['paymentMethod']->getKey(),
            'payment_status_id' => $references['paidPaymentStatus']->getKey(),
            'currency_id' => $references['currency']->getKey(),
            'transaction_reference' => 'TICKET-PAID-1001',
            'amount' => '110.25',
            'paid_at' => now(),
        ]);

        $this->post(route('role.ticket-records.store', $role), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $ticket = Ticket::query()->firstOrFail();
        $this->assertSame('TK-TEST-1001', $ticket->getAttribute('ticket_number'));
        $this->assertNotNull($ticket->issued_at);

        $this->get(route('role.ticket-records.index', $role))
            ->assertOk()
            ->assertSee('TK-TEST-1001')
            ->assertSee('Ticket Passenger');
        $this->get(route('role.ticket-records.show', $role + ['id' => $ticket->getKey()]))
            ->assertOk()
            ->assertSee('BK-TICKET-1001')
            ->assertSee('Ticket Passenger')
            ->assertSee('110.25');

        $this->from(route('role.ticket-records.show', $role + ['id' => $ticket->getKey()]))
            ->delete(route('role.ticket-records.destroy', $role + ['id' => $ticket->getKey()]))
            ->assertRedirect(route('role.ticket-records.show', $role + ['id' => $ticket->getKey()]))
            ->assertSessionHasErrors('ticket');

        $issuedAt = $ticket->issued_at->toDateTimeString();
        $this->put(route('role.ticket-records.update', $role + ['id' => $ticket->getKey()]), [
            'booking_seat_id' => $bookingSeat->getKey(),
            'ticket_status_id' => $references['cancelledStatus']->getKey(),
            'ticket_number' => 'TK-TEST-1001',
        ])->assertRedirect(route('role.ticket-records.show', $role + ['id' => $ticket->getKey()]))
            ->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame($references['cancelledStatus']->getKey(), $ticket->ticket_status_id);
        $this->assertSame($issuedAt, $ticket->issued_at->toDateTimeString());

        $this->delete(route('role.ticket-records.destroy', $role + ['id' => $ticket->getKey()]))
            ->assertRedirect(route('role.ticket-records.index', $role));
        $this->assertDatabaseMissing('tickets', ['id' => $ticket->getKey()]);
    }

    public function test_ticket_record_routes_require_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'ticket-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.ticket-records.index', ['roleSlug' => 'ticket-reader']))
            ->assertForbidden();
    }

    private function createTicketManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'ticket-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createTicketReferences(): array
    {
        $ticketStatuses = $this->createCategory('ticket-status', [
            ['issued', 'Issued'],
            ['cancelled', 'Cancelled'],
            ['refunded', 'Refunded'],
        ]);
        $paymentStatus = $this->createCategory('payment-status', [
            ['paid', 'Paid'],
        ])[0];
        $currency = $this->createCategory('currency', [
            ['USD', 'US Dollar'],
        ])[0];
        $paymentMethod = $this->createCategory('payment-method', [
            ['stripe-card', 'Stripe Card'],
        ])[0];
        $bookingStatus = $this->createCategory('booking-status', [
            ['confirmed', 'Confirmed'],
        ])[0];
        $generalStatus = $this->createCategory('status', [
            ['active', 'Active'],
        ])[0];
        $flightStatus = $this->createCategory('flight-status', [
            ['scheduled', 'Scheduled'],
        ])[0];
        $flightSeatStatus = $this->createCategory('flight-seat-status', [
            ['booked', 'Booked'],
        ])[0];
        $seatClass = $this->createCategory('seat-class', [
            ['economy', 'Economy'],
        ])[0];

        $airline = Airline::create([
            'status_id' => $generalStatus->getKey(),
            'name' => 'Ticket Test Airways',
            'airline_code' => 'TKT',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->getKey(),
            'status_id' => $generalStatus->getKey(),
            'aircraft_code' => 'TKT-001',
            'model' => 'Ticket Test Aircraft',
        ]);
        $aircraftSeat = AircraftSeat::create([
            'aircraft_id' => $aircraft->getKey(),
            'seat_class_id' => $seatClass->getKey(),
            'seat_number' => '10A',
        ]);
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $generalStatus, $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $generalStatus, $country);
        $flight = Flight::create([
            'airline_id' => $airline->getKey(),
            'aircraft_id' => $aircraft->getKey(),
            'departure_airport_id' => $departure->getKey(),
            'arrival_airport_id' => $arrival->getKey(),
            'status_id' => $flightStatus->getKey(),
            'flight_number' => 'TKT100',
            'departure_datetime' => '2027-01-10 10:00:00',
            'arrival_datetime' => '2027-01-10 12:00:00',
        ]);
        $booking = Booking::create([
            'user_id' => User::factory()->create()->getKey(),
            'flight_id' => $flight->getKey(),
            'status_id' => $bookingStatus->getKey(),
            'currency_id' => $currency->getKey(),
            'booking_reference' => 'BK-TICKET-1001',
            'pnr' => 'PNRTICKET1001',
            'total_amount' => '110.25',
        ]);
        $passenger = BookingPassenger::create([
            'booking_id' => $booking->getKey(),
            'first_name' => 'Ticket',
            'last_name' => 'Passenger',
        ]);
        $flightSeat = FlightSeat::create([
            'flight_id' => $flight->getKey(),
            'aircraft_seat_id' => $aircraftSeat->getKey(),
            'status_id' => $flightSeatStatus->getKey(),
        ]);
        $fare = Fare::create([
            'flight_id' => $flight->getKey(),
            'seat_class_id' => $seatClass->getKey(),
            'currency_id' => $currency->getKey(),
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '0.25',
            'total_fare' => '110.25',
            'is_active' => true,
        ]);
        $bookingSeat = BookingSeat::create([
            'booking_passenger_id' => $passenger->getKey(),
            'flight_seat_id' => $flightSeat->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $currency->getKey(),
            'base_fare' => '100.00',
            'tax_amount' => '10.00',
            'service_fee' => '0.25',
            'seat_price' => '110.25',
        ]);

        return [
            'booking' => $booking,
            'bookingSeat' => $bookingSeat,
            'cancelledStatus' => $ticketStatuses[1],
            'currency' => $currency,
            'issuedStatus' => $ticketStatuses[0],
            'paidPaymentStatus' => $paymentStatus,
            'paymentMethod' => $paymentMethod,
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
