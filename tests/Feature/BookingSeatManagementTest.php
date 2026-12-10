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

class BookingSeatManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_booking_seat_assignment_list_and_form(): void
    {
        $this->actingAs($this->createSeatManager());
        $role = ['roleSlug' => 'seat-manager'];

        $this->get(route('role.booking-seats.index', $role))
            ->assertOk()
            ->assertSee('Passenger Seat Assignments')
            ->assertSee('No passenger seat assignments match these filters.');

        $this->get(route('role.booking-seats.create', $role))
            ->assertOk()
            ->assertSee('Assign a Seat to a Passenger');
    }

    public function test_booking_seat_assignment_routes_use_existing_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'seat-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.booking-seats.index', ['roleSlug' => 'seat-reader']))
            ->assertForbidden();
    }

    public function test_admin_can_create_edit_and_remove_a_passenger_seat_assignment(): void
    {
        $scenario = $this->createAssignmentScenario();
        $manager = $this->createSeatManager();
        $role = ['roleSlug' => 'seat-manager'];
        $payload = [
            'booking_passenger_id' => $scenario['passenger']->id,
            'flight_seat_id' => $scenario['flightSeat']->id,
            'fare_id' => $scenario['fare']->id,
        ];

        $this->actingAs($manager)
            ->post(route('role.booking-seats.store', $role), $payload)
            ->assertRedirect(route('role.booking-seats.index', $role))
            ->assertSessionHasNoErrors();

        $assignment = BookingSeat::query()->firstOrFail();
        $this->assertDatabaseHas('booking_seats', [
            'id' => $assignment->id,
            'booking_passenger_id' => $scenario['passenger']->id,
            'flight_seat_id' => $scenario['flightSeat']->id,
        ]);
        $this->assertSame('110.00', $scenario['booking']->fresh()->total_amount);

        $this->get(route('role.booking-seats.show', $role + ['id' => $assignment->id]))
            ->assertOk()->assertSee('Passenger Seat Assignment')->assertSee('12A');

        $this->get(route('role.booking-seats.edit', $role + ['id' => $assignment->id]))
            ->assertOk()->assertSee('Edit Passenger Seat Assignment');

        $this->put(route('role.booking-seats.update', $role + ['id' => $assignment->id]), $payload)
            ->assertRedirect(route('role.booking-seats.index', $role))
            ->assertSessionHasNoErrors();

        $this->delete(route('role.booking-seats.destroy', $role + ['id' => $assignment->id]))
            ->assertRedirect(route('role.booking-seats.index', $role))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('booking_seats', ['id' => $assignment->id]);
        $this->assertSame('0.00', $scenario['booking']->fresh()->total_amount);
    }

    private function createAssignmentScenario(): array
    {
        $bookingStatus = $this->masterItem('booking-status', 'confirmed', 'Confirmed');
        $currency = $this->masterItem('currency', 'USD', 'US Dollar');
        $generalStatus = $this->masterItem('status', 'active', 'Active');
        $flightStatus = $this->masterItem('flight-status', 'scheduled', 'Scheduled');
        $seatClass = $this->masterItem('seat-class', 'economy', 'Economy');
        $available = $this->masterItem('flight-seat-status', 'available', 'Available');
        $this->masterItem('flight-seat-status', 'booked', 'Booked');

        $airline = Airline::create([
            'status_id' => $generalStatus->id, 'name' => 'Test Airways', 'airline_code' => 'TST',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->id, 'status_id' => $generalStatus->id,
            'aircraft_code' => 'TST-001', 'model' => 'Test Aircraft',
        ]);
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $departure = $this->airport('RGN', 'Yangon Airport', $generalStatus, $country);
        $arrival = $this->airport('NYT', 'Naypyidaw Airport', $generalStatus, $country);
        $flight = Flight::create([
            'airline_id' => $airline->id, 'aircraft_id' => $aircraft->id,
            'departure_airport_id' => $departure->id, 'arrival_airport_id' => $arrival->id,
            'status_id' => $flightStatus->id, 'flight_number' => 'TST100',
            'departure_datetime' => '2027-01-10 10:00:00', 'arrival_datetime' => '2027-01-10 12:00:00',
        ]);
        $user = User::factory()->create();
        $booking = Booking::create([
            'user_id' => $user->id, 'flight_id' => $flight->id,
            'status_id' => $bookingStatus->id, 'currency_id' => $currency->id,
            'booking_reference' => 'SEAT-BOOK-1001', 'contact_email' => $user->email, 'booked_at' => now(),
        ]);
        $passenger = BookingPassenger::create([
            'booking_id' => $booking->id, 'first_name' => 'May', 'last_name' => 'Thazin',
        ]);
        $aircraftSeat = AircraftSeat::create([
            'aircraft_id' => $aircraft->id, 'seat_class_id' => $seatClass->id,
            'seat_number' => '12A', 'is_active' => true,
        ]);
        $flightSeat = FlightSeat::create([
            'flight_id' => $flight->id, 'aircraft_seat_id' => $aircraftSeat->id,
            'status_id' => $available->id,
        ]);
        $fare = Fare::create([
            'flight_id' => $flight->id, 'seat_class_id' => $seatClass->id,
            'currency_id' => $currency->id, 'base_fare' => 100, 'tax_amount' => 10,
            'service_fee' => 0, 'total_fare' => 110, 'is_active' => true,
        ]);

        return compact('booking', 'passenger', 'flightSeat', 'fare');
    }

    private function masterItem(string $categoryKey, string $key, string $label): MasterDataItem
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => $categoryKey], ['name' => ucfirst($categoryKey), 'is_active' => true]
        );

        return MasterDataItem::create([
            'master_data_category_id' => $category->id, 'key' => $key, 'value' => $label,
            'label' => $label, 'sort_order' => 1, 'is_active' => true,
        ]);
    }

    private function airport(string $code, string $name, MasterDataItem $status, Country $country): Airport
    {
        $address = Address::forceCreate([
            'addressable_type' => Airport::class, 'addressable_id' => 0,
            'country_id' => $country->id, 'address_line_1' => 'Airport Road', 'is_default' => false,
        ]);

        return Airport::create([
            'status_id' => $status->id, 'address_id' => $address->id,
            'airport_code' => $code, 'name' => $name, 'timezone' => 'Asia/Yangon',
        ]);
    }

    private function createSeatManager(): User
    {
        $permission = Permission::firstOrCreate(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'seat-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
