<?php

namespace Tests\Feature;

use App\Models\Airline;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AirlineManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_airline_pages_use_role_scoped_routes_and_database_records(): void
    {
        $user = $this->createAirlineManager();
        $status = $this->createAirlineStatus();
        $airline = Airline::create([
            'status_id' => $status->id,
            'name' => 'Database Airways',
            'airline_code' => 'DBA',
            'description' => 'Loaded from the airlines table.',
        ]);

        $this->actingAs($user)
            ->get('/airlines/create')
            ->assertNotFound();

        $this->get(route('role.airlines.index', ['roleSlug' => 'airline-manager']))
            ->assertOk()
            ->assertSee('Database Airways')
            ->assertSee('DBA')
            ->assertSee('aria-current="page"', false);

        $this->get(route('role.airlines.create', ['roleSlug' => 'airline-manager']))
            ->assertOk()
            ->assertSee('Create airline')
            ->assertSee('name="name"', false)
            ->assertDontSee('required', false);

        $this->get(route('role.airlines.show', [
            'roleSlug' => 'airline-manager',
            'id' => $airline->id,
        ]))
            ->assertOk()
            ->assertSee('Database Airways');

        $this->get(route('role.airlines.edit', [
            'roleSlug' => 'airline-manager',
            'id' => $airline->id,
        ]))
            ->assertOk()
            ->assertSee('Edit airline')
            ->assertSee('Database Airways');
    }

    public function test_airline_form_validates_required_fields_on_the_server_and_updates_records(): void
    {
        $user = $this->createAirlineManager();
        $status = $this->createAirlineStatus();
        $this->actingAs($user);

        $this->post(route('role.airlines.store', ['roleSlug' => 'airline-manager']), [
            'name' => '',
            'airline_code' => '',
            'status_id' => '',
        ])
            ->assertSessionHasErrors(['name', 'airline_code', 'status_id']);

        $this->post(route('role.airlines.store', ['roleSlug' => 'airline-manager']), [
            'name' => 'Sample Airways',
            'airline_code' => 'SMP',
            'status_id' => $status->id,
            'description' => 'Created through the role-scoped form.',
        ])
            ->assertRedirect(route('role.airlines.index', ['roleSlug' => 'airline-manager']))
            ->assertSessionHasNoErrors();

        $airline = Airline::query()->where('airline_code', 'SMP')->firstOrFail();

        $this->put(route('role.airlines.update', [
            'roleSlug' => 'airline-manager',
            'id' => $airline->id,
        ]), [
            'name' => 'Sample Airways Updated',
            'airline_code' => 'SMU',
            'status_id' => $status->id,
            'description' => 'Updated through the role-scoped form.',
        ])
            ->assertRedirect(route('role.airlines.index', ['roleSlug' => 'airline-manager']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('airlines', [
            'id' => $airline->id,
            'name' => 'Sample Airways Updated',
            'airline_code' => 'SMU',
        ]);
    }

    private function createAirlineStatus(): MasterDataItem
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

    private function createAirlineManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'airline-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
