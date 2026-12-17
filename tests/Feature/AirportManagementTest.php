<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Airport;
use App\Models\Country;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\District;
use App\Models\State;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AirportManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_airport_pages_use_role_scoped_routes_and_database_records(): void
    {
        $user = $this->createAirportManager();
        $status = $this->createAirportStatus();
        $address = $this->createAirportAddress();
        $address->forceFill([
            'address_line_2' => 'International Terminal',
            'building_name' => 'Main Terminal',
            'unit_number' => 'Suite 10',
            'postal_code' => '11021',
            'landmark' => 'Near Airport Road',
        ])->save();
        $airport = Airport::create([
            'status_id' => $status->id,
            'address_id' => $address->id,
            'airport_code' => 'RGN',
            'name' => 'Yangon International Airport',
            'latitude' => 16.9073,
            'longitude' => 96.1332,
            'timezone' => 'Asia/Yangon',
            'description' => 'Primary international airport.',
        ]);
        $address->forceFill(['addressable_id' => $airport->id])->save();

        $this->actingAs($user)
            ->get('/airports/create')
            ->assertNotFound();

        $this->get(route('role.airports.index', ['roleSlug' => 'airport-manager']))
            ->assertOk()
            ->assertSee('Airport catalog')
            ->assertSee('Yangon International Airport')
            ->assertSee('RGN');

        $this->get(route('role.airports.show', [
            'roleSlug' => 'airport-manager',
            'id' => $airport->id,
        ]))
            ->assertOk()
            ->assertSee('Airport details')
            ->assertSee('Yangon International Airport')
            ->assertSee('Airport Road')
            ->assertSee('International Terminal')
            ->assertSee('Main Terminal')
            ->assertSee('Suite 10')
            ->assertSee('11021')
            ->assertSee('Near Airport Road');

        $this->get(route('role.airports.create', ['roleSlug' => 'airport-manager']))
            ->assertOk()
            ->assertSee('Create airport')
            ->assertSee('name="airport_code"', false)
            ->assertSee('name="location[address_line_1]"', false)
            ->assertSee('name="location[state_id]"', false)
            ->assertSee('name="location[district_id]"', false)
            ->assertSee('District / City')
            ->assertDontSee('required', false);

        $this->get(route('role.airports.edit', [
            'roleSlug' => 'airport-manager',
            'id' => $airport->id,
        ]))
            ->assertOk()
            ->assertSee('Edit airport')
            ->assertSee('Yangon International Airport')
            ->assertSee('District / City');
    }

    public function test_airport_form_validates_and_supports_create_update_and_delete(): void
    {
        $user = $this->createAirportManager();
        $status = $this->createAirportStatus();
        $country = $this->createAirportCountry();
        $state = State::create([
            'country_id' => $country->id,
            'source_id' => 'airport-test-state',
            'name' => 'Yangon Region',
        ]);
        $district = District::create([
            'state_id' => $state->id,
            'source_id' => 'airport-test-district',
            'name' => 'Yangon District',
        ]);
        $otherCountry = Country::create([
            'iso2' => 'TH',
            'iso3' => 'THA',
            'name' => 'Thailand',
        ]);
        $otherState = State::create([
            'country_id' => $otherCountry->id,
            'source_id' => 'airport-test-other-state',
            'name' => 'Other State',
        ]);
        $otherDistrict = District::create([
            'state_id' => $otherState->id,
            'source_id' => 'airport-test-other-district',
            'name' => 'Other District',
        ]);
        $this->actingAs($user);

        $this->post(route('role.airports.store', ['roleSlug' => 'airport-manager']), [])
            ->assertSessionHasErrors([
                'status_id',
                'location.country_id',
                'location.address_line_1',
                'airport_code',
                'name',
                'timezone',
            ]);

        $invalidLocation = [
            'country_id' => $country->id,
            'address_line_1' => 'Airport Road',
        ];
        $airportData = [
            'status_id' => $status->id,
            'airport_code' => 'BAD',
            'name' => 'Invalid Location Airport',
            'timezone' => 'Asia/Yangon',
        ];

        $this->post(route('role.airports.store', ['roleSlug' => 'airport-manager']), array_merge(
            $airportData,
            ['location' => array_merge($invalidLocation, ['state_id' => $otherState->id])]
        ))
            ->assertSessionHasErrors('location.state_id');

        $this->post(route('role.airports.store', ['roleSlug' => 'airport-manager']), array_merge(
            $airportData,
            ['location' => array_merge($invalidLocation, [
                'state_id' => $state->id,
                'district_id' => $otherDistrict->id,
            ])]
        ))
            ->assertSessionHasErrors('location.district_id');

        $this->post(route('role.airports.store', ['roleSlug' => 'airport-manager']), [
            'status_id' => $status->id,
            'location' => [
                'country_id' => $country->id,
                'state_id' => $state->id,
                'district_id' => $district->id,
                'address_line_1' => 'Airport Road',
            ],
            'airport_code' => 'NYT',
            'name' => 'Sample Regional Airport',
            'latitude' => 19.745,
            'longitude' => 96.1297,
            'timezone' => 'Asia/Yangon',
            'description' => 'Created through the role-scoped form.',
        ])
            ->assertRedirect(route('role.airports.index', ['roleSlug' => 'airport-manager']))
            ->assertSessionHasNoErrors();

        $airport = Airport::query()->where('airport_code', 'NYT')->firstOrFail();
        $this->assertDatabaseHas('addresses', [
            'addressable_type' => Airport::class,
            'addressable_id' => $airport->id,
            'country_id' => $country->id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'address_line_1' => 'Airport Road',
        ]);

        $this->put(route('role.airports.update', [
            'roleSlug' => 'airport-manager',
            'id' => $airport->id,
        ]), [
            'status_id' => $status->id,
            'location' => [
                'country_id' => $country->id,
                'state_id' => $state->id,
                'district_id' => $district->id,
                'address_line_1' => 'Updated Airport Road',
            ],
            'airport_code' => 'NPT',
            'name' => 'Sample Regional Airport Updated',
            'latitude' => 19.745,
            'longitude' => 96.1297,
            'timezone' => 'Asia/Yangon',
            'description' => 'Updated through the role-scoped form.',
        ])
            ->assertRedirect(route('role.airports.index', ['roleSlug' => 'airport-manager']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('airports', [
            'id' => $airport->id,
            'airport_code' => 'NPT',
            'name' => 'Sample Regional Airport Updated',
        ]);
        $this->assertDatabaseHas('addresses', [
            'addressable_type' => Airport::class,
            'addressable_id' => $airport->id,
            'state_id' => $state->id,
            'district_id' => $district->id,
            'address_line_1' => 'Updated Airport Road',
        ]);

        $this->delete(route('role.airports.destroy', [
            'roleSlug' => 'airport-manager',
            'id' => $airport->id,
        ]))
            ->assertRedirect(route('role.airports.index', ['roleSlug' => 'airport-manager']))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('airports', ['id' => $airport->id]);

        $this->get(route('role.airports.show', [
            'roleSlug' => 'airport-manager',
            'id' => $airport->id,
        ]))->assertNotFound();
    }

    public function test_airport_routes_require_the_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'airport-manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.airports.index', ['roleSlug' => 'airport-manager']))
            ->assertForbidden();
    }

    private function createAirportStatus(): MasterDataItem
    {
        $category = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'is_active' => true,
        ]);

        return MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'is_active' => true,
        ]);
    }

    private function createAirportCountry(): Country
    {
        return Country::create([
            'iso2' => 'MM',
            'iso3' => 'MMR',
            'name' => 'Myanmar',
        ]);
    }

    private function createAirportAddress(): Address
    {
        $country = $this->createAirportCountry();

        return Address::forceCreate([
            'addressable_type' => Airport::class,
            'addressable_id' => 0,
            'country_id' => $country->id,
            'address_line_1' => 'Airport Road',
            'is_default' => false,
        ]);
    }

    private function createAirportManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'airport-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
