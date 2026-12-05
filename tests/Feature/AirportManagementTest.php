<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AirportManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_airport_management_lists_searches_and_shows_details(): void
    {
        $this->actingAs($this->createAirportManager())
            ->get(route('role.airports.index', ['roleSlug' => 'airport-manager']))
            ->assertOk()
            ->assertSee('Airport Management')
            ->assertSee('Yangon International Airport')
            ->assertSee(route('role.airports.index', ['roleSlug' => 'airport-manager']), false)
            ->assertDontSee('airportMenuOpen')
            ->assertSee('Total Airports')
            ->assertSee('Countries');

        $this->get(route('role.airports.search', [
            'roleSlug' => 'airport-manager',
            'country' => 'Thailand',
            'status' => 'Active',
        ]))
            ->assertOk()
            ->assertSee('Bangkok Suvarnabhumi Airport')
            ->assertDontSee('Singapore Changi Airport');

        $this->get(route('role.airports.show', [
            'roleSlug' => 'airport-manager',
            'airport' => 'RGN',
        ]))
            ->assertOk()
            ->assertSee('Airport Details')
            ->assertSee('VYYY')
            ->assertSee('Mingaladon Township, Yangon');

        $this->get(route('role.airports.create', ['roleSlug' => 'airport-manager']))
            ->assertOk()
            ->assertSee('Add Airport')
            ->assertSee('Select Country');

        $this->get(route('role.airports.edit', [
            'roleSlug' => 'airport-manager',
            'airport' => 'RGN',
        ]))
            ->assertOk()
            ->assertSee('Edit Airport')
            ->assertSee('Yangon International Airport');

        $this->get(route('role.airports.status', ['roleSlug' => 'airport-manager']))
            ->assertOk()
            ->assertSee('Manage Airport Status')
            ->assertSee('Deactivate Yangon International Airport');
    }

    public function test_airport_can_be_created_updated_status_managed_and_deleted(): void
    {
        $this->actingAs($this->createAirportManager());
        $this->post(route('role.airports.store', ['roleSlug' => 'airport-manager']), [
            'name' => 'Sample Regional Airport',
            'city' => 'Naypyidaw',
            'iata_code' => 'NYT',
            'icao_code' => 'VYNT',
            'country' => 'Myanmar',
            'address' => 'Airport Road, Naypyidaw',
            'status' => 'Active',
        ])
            ->assertRedirect(route('role.airports.show', [
                'roleSlug' => 'airport-manager',
                'airport' => 'NYT',
            ]));

        $this->put(route('role.airports.status.update', [
            'roleSlug' => 'airport-manager',
            'airport' => 'NYT',
        ]), ['status' => 'Inactive'])
            ->assertRedirect(route('role.airports.status', ['roleSlug' => 'airport-manager']))
            ->assertSessionHas('status', 'Airport status updated.');

        $this->put(route('role.airports.update', [
            'roleSlug' => 'airport-manager',
            'airport' => 'NYT',
        ]), [
            'name' => 'Sample Regional Airport Updated',
            'city' => 'Naypyidaw',
            'iata_code' => 'NPT',
            'icao_code' => 'VYNT',
            'country' => 'Myanmar',
            'address' => 'New Airport Road, Naypyidaw',
            'status' => 'Active',
        ])
            ->assertRedirect(route('role.airports.show', [
                'roleSlug' => 'airport-manager',
                'airport' => 'NPT',
            ]));

        $this->get(route('role.airports.delete.confirm', [
            'roleSlug' => 'airport-manager',
            'airport' => 'NPT',
        ]))
            ->assertOk()
            ->assertSee('id="delete-airport-button"', false)
            ->assertSee('value="DELETE"', false);

        $this->delete(route('role.airports.destroy', [
            'roleSlug' => 'airport-manager',
            'airport' => 'NPT',
        ]))
            ->assertRedirect(route('role.airports.index', ['roleSlug' => 'airport-manager']))
            ->assertSessionHas('status', 'Airport deleted successfully.');

        $this->get(route('role.airports.show', [
            'roleSlug' => 'airport-manager',
            'airport' => 'NPT',
        ]))->assertNotFound();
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
