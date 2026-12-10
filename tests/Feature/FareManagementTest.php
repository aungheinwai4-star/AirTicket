<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\Address;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Country;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FareManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_fare_management_pages_render_from_the_sidebar_workflow(): void
    {
        $this->actingAs($this->createFareManager());

        $this->get(route('role.fares.dashboard', ['roleSlug' => 'fare-manager']))
            ->assertOk()
            ->assertSee('Fare Management')
            ->assertSee('Popular Routes')
            ->assertSee('Quick Actions')
            ->assertDontSee('Pricing at a glance')
            ->assertSee(route('role.fares.dashboard', ['roleSlug' => 'fare-manager']), false);

        foreach ([
            'role.fares.index' => 'Fare List',
            'role.fares.create' => 'Add New Fare',
            'role.fares.rules' => 'Fare Rules Management',
            'role.fares.discounts' => 'Discounts Management',
            'role.fares.seasons' => 'Seasonal Pricing',
            'role.fares.taxes' => 'Tax & Fee Management',
            'role.fares.status' => 'Fare Status Management',
        ] as $routeName => $heading) {
            $this->get(route($routeName, ['roleSlug' => 'fare-manager']))
                ->assertOk()
                ->assertSee($heading);
        }
    }

    public function test_fares_can_be_created_updated_filtered_and_deleted(): void
    {
        $this->actingAs($this->createFareManager());
        $role = ['roleSlug' => 'fare-manager'];
        $references = $this->createFareReferences();

        $this->post(route('role.fares.store', $role), [
            'flight_id' => $references['flight']->id,
            'seat_class_id' => $references['seatClass']->id,
            'currency_id' => $references['currency']->id,
            'base_fare' => '125.50',
            'tax_amount' => '24.50',
            'service_fee' => '0.25',
            'total_fare' => '0.00',
            'is_active' => '1',
            'is_promotional' => '1',
        ])->assertRedirect(route('role.fares.index', $role));

        $fare = Fare::query()->where('flight_id', $references['flight']->id)->firstOrFail();
        $this->assertSame('150.25', $fare->total_fare);
        $this->assertTrue($fare->is_promotional);

        $references['seatClass']->update(['is_active' => false]);
        $this->get(route('role.fares.edit', $role + ['id' => $fare->id]))
            ->assertOk()
            ->assertSee('Economy');

        $this->get(route('role.fares.show', $role + ['id' => $fare->id]))
            ->assertOk()
            ->assertSee('Fare Details')
            ->assertSee('AB123')
            ->assertSee('Yangon Airport')
            ->assertSee('RGN')
            ->assertSee('Naypyidaw Airport')
            ->assertSee('NYT');

        $this->put(route('role.fares.update', $role + ['id' => $fare->id]), [
            'flight_id' => $references['flight']->id,
            'seat_class_id' => $references['seatClass']->id,
            'currency_id' => $references['currency']->id,
            'base_fare' => '225.00',
            'tax_amount' => '24.50',
            'service_fee' => '0.50',
            'total_fare' => '1.00',
            'is_active' => '1',
            'is_promotional' => '0',
        ])->assertRedirect(route('role.fares.index', $role));
        $this->assertSame('250.00', $fare->fresh()->total_fare);
        $this->assertFalse($fare->fresh()->is_promotional);

        $this->get(route('role.fares.index', $role + ['flight_id' => $references['flight']->id]))
            ->assertOk()
            ->assertSee('AB123')
            ->assertSee('250.00');

        $this->delete(route('role.fares.destroy', $role + ['id' => $fare->id]))
            ->assertRedirect(route('role.fares.index', $role));
        $this->assertDatabaseMissing('fares', ['id' => $fare->id]);
    }

    public function test_fare_rules_discounts_seasons_and_taxes_can_be_managed_with_validation(): void
    {
        $this->actingAs($this->createFareManager());
        $role = ['roleSlug' => 'fare-manager'];

        $this->put(route('role.fares.rules.update', $role), [
            'baggage_allowance' => '35',
            'extra_baggage_fee' => '45.50',
            'refund_policy' => 'Fully refundable',
            'refund_fee' => '0',
            'change_policy' => 'Changes allowed',
            'change_fee' => '20',
            'other_rules' => 'Changes are subject to seat availability.',
        ])->assertRedirect(route('role.fares.rules', $role));
        $this->assertSame(35, session('admin_demo_fare_rules')['baggage_allowance']);

        $this->post(route('role.fares.discounts.store', $role), [
            'name' => 'Early Bird',
            'type' => 'Percentage',
            'value' => '15',
            'applies_to' => 'All Routes',
            'valid_until' => '2027-01-31',
            'status' => 'Active',
        ])->assertRedirect(route('role.fares.discounts', $role));
        $discounts = session('admin_demo_fare_discounts');
        $discountId = array_key_last($discounts);
        $this->assertSame('Early Bird', $discounts[$discountId]['name']);
        $this->delete(route('role.fares.discounts.destroy', $role + ['discount' => $discountId]))
            ->assertRedirect(route('role.fares.discounts', $role));

        $this->from(route('role.fares.seasons', $role))
            ->post(route('role.fares.seasons.store', $role), [
                'season_type' => 'Invalid season',
                'start_date' => '2026-12-20',
                'end_date' => '2026-12-01',
                'adjustment' => '10',
                'status' => 'Active',
            ])
            ->assertSessionHasErrors('end_date');

        $this->post(route('role.fares.seasons.store', $role), [
            'season_type' => 'Spring Travel',
            'start_date' => '2027-03-01',
            'end_date' => '2027-03-31',
            'adjustment' => '-5',
            'status' => 'Active',
        ])->assertRedirect(route('role.fares.seasons', $role));
        $this->assertSame(-5.0, session('admin_demo_fare_seasons')[array_key_last(session('admin_demo_fare_seasons'))]['adjustment']);

        $this->post(route('role.fares.taxes.store', $role), [
            'name' => 'Tourism Levy',
            'type' => 'Percentage',
            'description' => 'A passenger tourism charge.',
            'amount' => '3.5',
            'status' => 'Active',
        ])->assertRedirect(route('role.fares.taxes', $role));
        $this->assertSame(3.5, session('admin_demo_fare_taxes')[array_key_last(session('admin_demo_fare_taxes'))]['amount']);
    }

    private function createFareManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'fare-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createFareReferences(): array
    {
        $generalStatusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'General Status',
            'is_active' => true,
        ]);
        $activeStatus = MasterDataItem::create([
            'master_data_category_id' => $generalStatusCategory->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'is_active' => true,
        ]);
        $flightStatusCategory = MasterDataCategory::create([
            'key' => 'flight-status',
            'name' => 'Flight Status',
            'is_active' => true,
        ]);
        $scheduledStatus = MasterDataItem::create([
            'master_data_category_id' => $flightStatusCategory->id,
            'key' => 'scheduled',
            'value' => 'Scheduled',
            'label' => 'Scheduled',
            'is_active' => true,
        ]);
        $seatClassCategory = MasterDataCategory::create([
            'key' => 'seat-class',
            'name' => 'Seat Class',
            'is_active' => true,
        ]);
        $seatClass = MasterDataItem::create([
            'master_data_category_id' => $seatClassCategory->id,
            'key' => 'economy',
            'value' => 'Economy',
            'label' => 'Economy',
            'is_active' => true,
        ]);
        $currencyCategory = MasterDataCategory::create([
            'key' => 'currency',
            'name' => 'Currency',
            'is_active' => true,
        ]);
        $currency = MasterDataItem::create([
            'master_data_category_id' => $currencyCategory->id,
            'key' => 'USD',
            'value' => 'USD',
            'label' => 'US Dollar',
            'is_active' => true,
        ]);
        $airline = Airline::create([
            'status_id' => $activeStatus->id,
            'name' => 'Example Airways',
            'airline_code' => 'EXA',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->id,
            'status_id' => $activeStatus->id,
            'aircraft_code' => 'EX-001',
            'model' => 'Example Jet',
        ]);
        $country = Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
        $departure = $this->createAirport('RGN', 'Yangon Airport', $activeStatus, $country);
        $arrival = $this->createAirport('NYT', 'Naypyidaw Airport', $activeStatus, $country);
        $flight = Flight::create([
            'airline_id' => $airline->id,
            'aircraft_id' => $aircraft->id,
            'departure_airport_id' => $departure->id,
            'arrival_airport_id' => $arrival->id,
            'status_id' => $scheduledStatus->id,
            'flight_number' => 'AB123',
            'departure_datetime' => '2026-12-10 10:30:00',
            'arrival_datetime' => '2026-12-10 12:45:00',
        ]);

        return compact('flight', 'seatClass', 'currency');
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
}
