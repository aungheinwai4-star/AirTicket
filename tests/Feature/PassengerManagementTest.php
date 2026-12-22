<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\Country;
use App\Models\Flight;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PassengerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_passenger_management_lists_searches_and_shows_database_booking_history(): void
    {
        $references = $this->createReferences();
        $firstBooking = $this->createBooking($references, 'PAX-BOOK-1001');
        $secondBooking = $this->createBooking($references, 'PAX-BOOK-1002');
        $passenger = BookingPassenger::create($this->passengerPayload($firstBooking, $references['gender'], 'MAY100'));
        BookingPassenger::create($this->passengerPayload($secondBooking, $references['gender'], 'MAY100'));
        $role = ['roleSlug' => 'passenger-manager'];

        $this->actingAs($this->createPassengerManager())
            ->get(route('role.passengers.index', $role))
            ->assertOk()
            ->assertSee('Passenger List')
            ->assertDontSee('Add Passenger')
            ->assertDontSee('Edit Passenger')
            ->assertSee('May Thazin')
            ->assertSee('PAX-BOOK-1001');

        $this->get(route('role.passengers.search', $role + ['search' => 'MAY100']))
            ->assertOk()
            ->assertSee('May Thazin')
            ->assertDontSee('Other Passenger');

        $this->get(route('role.passengers.show', $role + ['id' => $passenger->id]))
            ->assertOk()
            ->assertSee('Passenger Details')
            ->assertDontSee('Edit Passenger')
            ->assertSee('MAY100')
            ->assertDontSee('Manage Seat Assignments');

        $this->get(route('role.passengers.history', $role + ['id' => $passenger->id]))
            ->assertOk()
            ->assertSee('Passenger Booking History')
            ->assertSee('PAX-BOOK-1001')
            ->assertSee('PAX-BOOK-1002');
    }

    public function test_passenger_management_defaults_to_newest_passengers_first(): void
    {
        $references = $this->createReferences();
        $booking = $this->createBooking($references, 'PAX-NEWEST-1001');
        $role = ['roleSlug' => 'passenger-manager'];

        $olderPayload = $this->passengerPayload($booking, $references['gender'], 'OLDER100');
        $olderPayload['first_name'] = 'Alpha';
        $older = BookingPassenger::create($olderPayload);
        BookingPassenger::whereKey($older->id)->update(['created_at' => now()->subDay()]);

        $newerPayload = $this->passengerPayload($booking, $references['gender'], 'NEWER100');
        $newerPayload['first_name'] = 'Zulu';
        BookingPassenger::create($newerPayload);

        $this->actingAs($this->createPassengerManager())
            ->get(route('role.passengers.index', $role))
            ->assertOk()
            ->assertSeeInOrder(['Zulu Thazin', 'Alpha Thazin']);
    }

    public function test_passenger_list_colors_booking_statuses(): void
    {
        $references = $this->createReferences();
        $statuses = [
            'pending' => $this->masterItem('booking-status', 'pending', 'Pending'),
            'confirmed' => $references['bookingStatus'],
            'cancelled' => $this->masterItem('booking-status', 'cancelled', 'Cancelled'),
        ];

        foreach ($statuses as $key => $status) {
            $booking = $this->createBooking($references, 'PAX-STATUS-'.strtoupper($key));
            $booking->update(['status_id' => $status->id]);
            BookingPassenger::create($this->passengerPayload($booking, $references['gender'], 'STATUS'.strtoupper($key)));
        }

        $this->actingAs($this->createPassengerManager())
            ->get(route('role.passengers.index', ['roleSlug' => 'passenger-manager']))
            ->assertOk()
            ->assertSee('Pending')
            ->assertSee('bg-amber-100 text-amber-800')
            ->assertSee('Confirmed')
            ->assertSee('bg-emerald-100 text-emerald-800')
            ->assertSee('Cancelled')
            ->assertSee('bg-rose-100 text-rose-800');
    }

    public function test_passenger_records_can_be_created_but_not_deleted_through_admin_crud(): void
    {
        $references = $this->createReferences();
        $booking = $this->createBooking($references, 'PAX-CRUD-1001');
        $role = ['roleSlug' => 'passenger-manager'];
        $this->actingAs($this->createPassengerManager());
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('role.passengers.edit'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('role.passengers.update'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('role.passengers.destroy'));

        $this->get(route('role.passengers.create', $role))
            ->assertOk()->assertSee('Add Passenger')->assertSee('PAX-CRUD-1001');

        $this->post(route('role.passengers.store', $role), $this->passengerPayload($booking, $references['gender'], 'CRUD100'))
            ->assertRedirect(route('role.passengers.index', $role))
            ->assertSessionHasNoErrors();

        $passenger = BookingPassenger::query()->where('passport_number', 'CRUD100')->firstOrFail();
        $this->assertDatabaseHas('booking_passengers', ['id' => $passenger->id, 'last_name' => 'Thazin']);

        $this->get(route('role.passengers.show', $role + ['id' => $passenger->id]))
            ->assertOk()
            ->assertDontSee('Delete Passenger');
    }

    public function test_passenger_management_requires_the_existing_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'passenger-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.passengers.index', ['roleSlug' => 'passenger-reader']))
            ->assertForbidden();
    }

    private function passengerPayload(Booking $booking, MasterDataItem $gender, string $passport): array
    {
        return [
            'booking_id' => $booking->id,
            'gender_id' => $gender->id,
            'title' => null,
            'has_no_given_name' => false,
            'passenger_type' => 'adult',
            'first_name' => 'May',
            'last_name' => 'Thazin',
            'date_of_birth' => '1998-06-15',
            'passport_number' => $passport,
            'passport_issue_place' => 'Yangon',
            'passport_expiry' => now()->addYears(5)->toDateString(),
            'nationality' => 'MM',
            'email' => 'may@example.com',
            'phone' => '+959123456789',
        ];
    }

    private function createReferences(): array
    {
        $bookingStatus = $this->masterItem('booking-status', 'confirmed', 'Confirmed');
        $currency = $this->masterItem('currency', 'USD', 'US Dollar');
        $generalStatus = $this->masterItem('status', 'active', 'Active');
        $flightStatus = $this->masterItem('flight-status', 'scheduled', 'Scheduled');
        $gender = $this->masterItem('gender', 'female', 'Female');
        $airline = Airline::create(['status_id' => $generalStatus->id, 'name' => 'Test Airways', 'airline_code' => 'TST']);
        $aircraft = Aircraft::create(['airline_id' => $airline->id, 'status_id' => $generalStatus->id, 'aircraft_code' => 'TST-001', 'model' => 'Test Aircraft']);
        $country = Country::create(['iso2' => 'MM', 'iso3' => 'MMR', 'name' => 'Myanmar']);
        $departure = $this->airport('RGN', 'Yangon Airport', $generalStatus, $country);
        $arrival = $this->airport('NYT', 'Naypyidaw Airport', $generalStatus, $country);
        $flight = Flight::create([
            'airline_id' => $airline->id, 'aircraft_id' => $aircraft->id,
            'departure_airport_id' => $departure->id, 'arrival_airport_id' => $arrival->id,
            'status_id' => $flightStatus->id, 'flight_number' => 'TST100',
            'departure_datetime' => '2027-01-10 10:00:00', 'arrival_datetime' => '2027-01-10 12:00:00',
        ]);

        return compact('bookingStatus', 'currency', 'flight', 'gender');
    }

    private function createBooking(array $references, string $reference): Booking
    {
        $user = User::factory()->create();
        return Booking::create([
            'user_id' => $user->id, 'flight_id' => $references['flight']->id,
            'status_id' => $references['bookingStatus']->id, 'currency_id' => $references['currency']->id,
            'booking_reference' => $reference, 'contact_email' => 'may@example.com', 'booked_at' => now(),
        ]);
    }

    private function masterItem(string $categoryKey, string $key, string $label): MasterDataItem
    {
        $category = MasterDataCategory::firstOrCreate(['key' => $categoryKey], ['name' => ucfirst($categoryKey), 'is_active' => true]);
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

    private function createPassengerManager(): User
    {
        $permission = Permission::firstOrCreate(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'passenger-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);
        return $user;
    }
}
