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
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_management_lists_filters_and_shows_database_bookings(): void
    {
        $references = $this->createBookingReferences();
        $manager = $this->createBookingManager();
        $first = $this->createBooking($references, 'SJ2026117001', $references['pending'], [
            'first_name' => 'Aung', 'middle_name' => 'Hein', 'last_name' => 'Wai',
        ]);
        $this->createBooking($references, 'SJ2026117002', $references['confirmed']);
        $this->actingAs($manager)
            ->get(route('role.bookings.index', ['roleSlug' => 'booking-manager']))
            ->assertOk()
            ->assertSee('Booking List')
            ->assertSee('SJ2026117001')
            ->assertSee(route('role.bookings.show', [
                'roleSlug' => 'booking-manager',
                'booking' => $first->booking_reference,
            ]), false)
            ->assertDontSee('>Delete</button>', false);

        $this->get(route('role.bookings.search', [
            'roleSlug' => 'booking-manager', 'pnr' => '7002', 'status' => 'Confirmed',
        ]))
            ->assertOk()
            ->assertSee('SJ2026117002')
            ->assertDontSee('SJ2026117001');

        $this->get(route('role.bookings.show', [
            'roleSlug' => 'booking-manager', 'booking' => $first->booking_reference,
        ]))
            ->assertOk()
            ->assertSee('Booking Details')
            ->assertSee('Aung Hein Wai')
            ->assertSee('Manage Seat Assignments')
            ->assertSee('TST100')
            ->assertDontSee('>Delete</button>', false);

        $this->get(route('role.bookings.status', [
            'roleSlug' => 'booking-manager', 'booking' => $first->booking_reference,
        ]))->assertOk()->assertSee('Manage Booking Status');
        $this->get(route('role.bookings.print', [
            'roleSlug' => 'booking-manager', 'booking' => $first->booking_reference,
        ]))->assertOk()->assertSee('Booking Confirmation');
        $this->get(route('role.bookings.download', [
            'roleSlug' => 'booking-manager', 'booking' => $first->booking_reference,
        ]))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_booking_management_defaults_to_newest_bookings_first(): void
    {
        $references = $this->createBookingReferences();
        $older = $this->createBooking($references, 'BK-OLDER-1001', $references['pending']);
        Booking::whereKey($older->id)->update(['created_at' => now()->subDay()]);
        $this->createBooking($references, 'BK-NEWER-1001', $references['pending']);

        $this->actingAs($this->createBookingManager())
            ->get(route('role.bookings.index', ['roleSlug' => 'booking-manager']))
            ->assertOk()
            ->assertSeeInOrder(['BK-NEWER-1001', 'BK-OLDER-1001']);
    }

    public function test_booking_crud_uses_database_and_calculates_total_in_service(): void
    {
        $references = $this->createBookingReferences();
        $manager = $this->createBookingManager();
        $role = ['roleSlug' => 'booking-manager'];
        $this->actingAs($manager);

        $this->get(route('role.bookings.create', $role))
            ->assertOk()->assertSee('Create booking');

        $this->post(route('role.bookings.store', $role), $this->bookingPayload($references, 'BK-ADMIN-1001'))
            ->assertRedirect(route('role.bookings.index', $role))
            ->assertSessionHasNoErrors();

        $booking = Booking::query()->where('booking_reference', 'BK-ADMIN-1001')->firstOrFail();
        $this->assertSame('0.00', $booking->total_amount);
        $this->assertSame(1, $booking->legs()->count());
        $this->assertDatabaseHas('booking_legs', [
            'booking_id' => $booking->id,
            'flight_id' => $references['flight']->id,
            'direction' => 'outbound',
            'sequence' => 1,
        ]);

        $this->get(route('role.bookings.edit', $role + ['id' => $booking->id]))
            ->assertOk()->assertSee('Edit booking')->assertSee('BK-ADMIN-1001');

        $updatedPayload = $this->bookingPayload($references, 'BK-ADMIN-1001');
        $updatedPayload['pnr'] = 'PNR1001';
        $updatedPayload['contact_email'] = 'updated@example.com';
        $this->put(route('role.bookings.update', $role + ['id' => $booking->id]), $updatedPayload)
            ->assertRedirect(route('role.bookings.index', $role))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'pnr' => 'PNR1001',
            'contact_email' => 'updated@example.com',
        ]);

        $this->delete(route('role.bookings.destroy', $role + ['id' => $booking->id]))
            ->assertRedirect(route('role.bookings.index', $role))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('bookings', ['id' => $booking->id]);
        $this->assertDatabaseMissing('booking_legs', ['booking_id' => $booking->id]);
    }

    public function test_booking_details_show_all_passengers_and_each_assigned_seat(): void
    {
        $references = $this->createBookingReferences();
        $booking = $this->createBooking($references, 'BK-PASSENGER-SEATS-1001', $references['pending']);
        $firstPassenger = BookingPassenger::create([
            'booking_id' => $booking->id, 'first_name' => 'Aung', 'last_name' => 'Hein Wai',
        ]);
        BookingPassenger::create([
            'booking_id' => $booking->id, 'first_name' => 'May', 'last_name' => 'Thazin',
        ]);
        $seatClass = $this->createMasterItem('seat-class', 'economy', 'Economy');
        $active = MasterDataItem::query()->where('key', 'active')
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->firstOrFail();
        $aircraftSeat = AircraftSeat::create([
            'aircraft_id' => $references['flight']->aircraft_id,
            'seat_class_id' => $seatClass->id,
            'seat_number' => '12A',
            'is_active' => true,
        ]);
        $flightSeat = FlightSeat::create([
            'flight_id' => $references['flight']->id,
            'aircraft_seat_id' => $aircraftSeat->id,
            'status_id' => $active->id,
        ]);
        $fare = Fare::create([
            'flight_id' => $references['flight']->id,
            'seat_class_id' => $seatClass->id,
            'currency_id' => $references['currency']->id,
            'base_fare' => 100,
            'tax_amount' => 10,
            'service_fee' => 0,
            'total_fare' => 110,
            'is_active' => true,
        ]);
        BookingSeat::create([
            'booking_passenger_id' => $firstPassenger->id,
            'flight_seat_id' => $flightSeat->id,
            'fare_id' => $fare->id,
            'currency_id' => $references['currency']->id,
            'base_fare' => 100,
            'tax_amount' => 10,
            'service_fee' => 0,
            'seat_price' => 0,
        ]);

        $this->actingAs($this->createBookingManager())
            ->get(route('role.bookings.show', [
                'roleSlug' => 'booking-manager', 'booking' => $booking->booking_reference,
            ]))
            ->assertOk()
            ->assertSee('Aung Hein Wai')
            ->assertSee('May Thazin')
            ->assertSee('TST100 - Seat 12A');
    }

    public function test_booking_validation_rejects_status_from_wrong_master_data_category(): void
    {
        $references = $this->createBookingReferences();
        $role = ['roleSlug' => 'booking-manager'];

        $this->actingAs($this->createBookingManager())
            ->post(route('role.bookings.store', $role), array_merge(
                $this->bookingPayload($references, 'BK-INVALID-1001'),
                ['status_id' => $references['currency']->id]
            ))
            ->assertSessionHasErrors('status_id');

        $this->assertDatabaseMissing('bookings', ['booking_reference' => 'BK-INVALID-1001']);
    }

    public function test_booking_status_updates_persist_and_appear_in_history(): void
    {
        $references = $this->createBookingReferences();
        $booking = $this->createBooking($references, 'SJ2026117002', $references['pending']);
        $role = ['roleSlug' => 'booking-manager'];

        $this->actingAs($this->createBookingManager())
            ->put(route('role.bookings.status.update', $role + ['booking' => $booking->booking_reference]), [
                'status' => 'Confirmed', 'reason' => 'Payment received',
            ])
            ->assertRedirect(route('role.bookings.show', $role + ['booking' => $booking->booking_reference]))
            ->assertSessionHas('status', 'Booking status updated.');

        $this->assertSame($references['confirmed']->id, $booking->fresh()->status_id);
        $this->get(route('role.bookings.history', $role))
            ->assertOk()
            ->assertSee('Recent Status Changes')
            ->assertSee('Pending')
            ->assertSee('Confirmed')
            ->assertSee('Payment received');
    }

    public function test_booking_routes_require_the_existing_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'booking-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.bookings.index', ['roleSlug' => 'booking-reader']))
            ->assertForbidden();
    }

    public function test_booking_with_passengers_cannot_be_deleted(): void
    {
        $references = $this->createBookingReferences();
        $booking = $this->createBooking($references, 'BK-DEPENDENT-1001', $references['pending']);
        BookingPassenger::create([
            'booking_id' => $booking->id,
            'first_name' => 'Test',
            'last_name' => 'Passenger',
        ]);
        $role = ['roleSlug' => 'booking-manager'];
        $showUrl = route('role.bookings.show', $role + ['booking' => $booking->booking_reference]);

        $this->actingAs($this->createBookingManager())
            ->from($showUrl)
            ->delete(route('role.bookings.destroy', $role + ['id' => $booking->id]))
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('booking');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id]);
    }

    private function createBooking(array $references, string $reference, MasterDataItem $status, array $userData = []): Booking
    {
        $user = User::factory()->create($userData);

        return Booking::create([
            'user_id' => $user->id,
            'flight_id' => $references['flight']->id,
            'status_id' => $status->id,
            'currency_id' => $references['currency']->id,
            'booking_reference' => $reference,
            'contact_email' => $user->email,
            'booked_at' => now(),
        ]);
    }

    private function bookingPayload(array $references, string $reference): array
    {
        return [
            'user_id' => $references['customer']->id,
            'flight_id' => $references['flight']->id,
            'status_id' => $references['pending']->id,
            'currency_id' => $references['currency']->id,
            'booking_reference' => $reference,
            'pnr' => null,
            'contact_email' => 'booking@example.com',
            'contact_phone_country_code' => '+95',
            'contact_phone' => '9123456789',
            'contact_updates' => 'sms',
        ];
    }

    private function createBookingReferences(): array
    {
        $pending = $this->createMasterItem('booking-status', 'pending', 'Pending');
        $confirmed = $this->createMasterItem('booking-status', 'confirmed', 'Confirmed');
        $currency = $this->createMasterItem('currency', 'USD', 'US Dollar');
        $generalStatus = $this->createMasterItem('status', 'active', 'Active');
        $flightStatus = $this->createMasterItem('flight-status', 'scheduled', 'Scheduled');

        $airline = Airline::create([
            'status_id' => $generalStatus->id, 'name' => 'Test Airways', 'airline_code' => 'TST',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->id, 'status_id' => $generalStatus->id,
            'aircraft_code' => 'TST-001', 'model' => 'Test Aircraft',
        ]);
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $generalStatus, $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $generalStatus, $country);
        $flight = Flight::create([
            'airline_id' => $airline->id,
            'aircraft_id' => $aircraft->id,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $arrival->id,
            'status_id' => $flightStatus->id,
            'flight_number' => 'TST100',
            'departure_datetime' => '2027-01-10 10:00:00',
            'arrival_datetime' => '2027-01-10 12:00:00',
        ]);

        return [
            'customer' => User::factory()->create(),
            'flight' => $flight,
            'pending' => $pending,
            'confirmed' => $confirmed,
            'currency' => $currency,
        ];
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

    private function createBookingManager(): User
    {
        $permission = Permission::firstOrCreate(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'booking-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
