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

class BookingPassengersTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_passengers_crud_calculates_passenger_details_in_service(): void
    {
        $user = $this->createBookingManager();
        $references = $this->createBookingReferences();
        $role = ['roleSlug' => 'booking-manager'];

        $this->actingAs($user)
            ->get(route('role.booking-passengers.create', $role))
            ->assertOk()
            ->assertSee('Add booking passenger');

        $dateOfBirth = now()->subYears(24)->toDateString();
        $this->post(route('role.booking-passengers.store', $role), [
            'booking_id' => $references['booking']->getKey(),
            'gender_id' => $references['gender']->getKey(),
            'first_name' => 'Aye',
            'last_name' => 'Passenger',
            'date_of_birth' => $dateOfBirth,
            'passport_number' => 'P-TEST-1001',
            'nationality' => 'Myanmar',
            'email' => 'passenger@example.test',
        ])->assertRedirect()
            ->assertSessionHasNoErrors();

        $passenger = BookingPassenger::query()->where('passport_number', 'P-TEST-1001')->firstOrFail();
        $this->assertSame($references['booking']->getKey(), $passenger->booking_id);

        $this->get(route('role.booking-passengers.index', $role).'?search=P-TEST-1001')
            ->assertOk()
            ->assertSee('Aye Passenger')
            ->assertSee($references['booking']->booking_reference);
        $this->get(route('role.booking-passengers.show', $role + ['id' => $passenger->getKey()]))
            ->assertOk()
            ->assertSee('Aye Passenger')
            ->assertSee((string) \Carbon\Carbon::parse($dateOfBirth)->age);

        $this->put(route('role.booking-passengers.update', $role + ['id' => $passenger->getKey()]), [
            'booking_id' => $references['booking']->getKey(),
            'gender_id' => $references['gender']->getKey(),
            'first_name' => 'Updated',
            'last_name' => 'Passenger',
            'date_of_birth' => $dateOfBirth,
            'passport_number' => 'P-TEST-1001',
            'nationality' => 'Myanmar',
            'email' => 'passenger@example.test',
        ])->assertRedirect(route('role.booking-passengers.show', $role + ['id' => $passenger->getKey()]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Updated', $passenger->fresh()->getAttribute('first_name'));

        $this->delete(route('role.booking-passengers.destroy', $role + ['id' => $passenger->getKey()]))
            ->assertRedirect(route('role.booking-passengers.index', $role));
        $this->assertDatabaseMissing('booking_passengers', ['id' => $passenger->getKey()]);
    }

    public function test_booking_passenger_routes_require_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'booking-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.booking-passengers.index', ['roleSlug' => 'booking-reader']))
            ->assertForbidden();
    }

    private function createBookingManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'booking-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createBookingReferences(): array
    {
        $status = $this->createCategory('status', [['active', 'Active']])[0];
        $bookingStatus = $this->createCategory('booking-status', [['pending', 'Pending']])[0];
        $flightStatus = $this->createCategory('flight-status', [['scheduled', 'Scheduled']])[0];
        $currency = $this->createCategory('currency', [['USD', 'US Dollar']])[0];
        $gender = $this->createCategory('gender', [['female', 'Female']])[0];

        $airline = Airline::create([
            'status_id' => $status->getKey(),
            'name' => 'Test Airways',
            'airline_code' => 'TST',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->getKey(),
            'status_id' => $status->getKey(),
            'aircraft_code' => 'TST-001',
            'model' => 'Test Aircraft',
        ]);
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $status, $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $status, $country);
        $flight = Flight::create([
            'airline_id' => $airline->getKey(),
            'aircraft_id' => $aircraft->getKey(),
            'departure_airport_id' => $departure->getKey(),
            'arrival_airport_id' => $arrival->getKey(),
            'status_id' => $flightStatus->getKey(),
            'flight_number' => 'TST100',
            'departure_datetime' => '2027-01-10 10:00:00',
            'arrival_datetime' => '2027-01-10 12:00:00',
        ]);
        $booking = Booking::create([
            'user_id' => User::factory()->create()->getKey(),
            'flight_id' => $flight->getKey(),
            'status_id' => $bookingStatus->getKey(),
            'currency_id' => $currency->getKey(),
            'booking_reference' => 'BK-PASSENGER-1001',
            'pnr' => 'PNRPASS1001',
            'total_amount' => '0.00',
        ]);

        return compact('booking', 'gender');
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
