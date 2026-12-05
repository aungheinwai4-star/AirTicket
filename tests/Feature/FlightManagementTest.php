<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlightManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_flight_management_lists_searches_and_shows_demo_flights(): void
    {
        $user = $this->createFlightManager();

        $this->actingAs($user)
            ->get(route('role.flights.index', ['roleSlug' => 'flight-manager']))
            ->assertOk()
            ->assertSee('Flight List')
            ->assertSee('SQ978')
            ->assertSee(route('role.flights.index', ['roleSlug' => 'flight-manager']), false);

        $this->get(route('role.flights.index', [
            'roleSlug' => 'flight-manager',
            'search' => 'EK348',
        ]))
            ->assertOk()
            ->assertSee('EK348')
            ->assertDontSee('SQ978');

        $this->get(route('role.flights.show', [
            'roleSlug' => 'flight-manager',
            'flight' => 'SQ978',
        ]))
            ->assertOk()
            ->assertSee('Flight Details')
            ->assertSee('Singapore (SIN)')
            ->assertSee('Booking Records');
    }

    public function test_flight_manager_can_update_a_flight_status(): void
    {
        $user = $this->createFlightManager();

        $this->actingAs($user)
            ->put(route('role.flights.status.update', [
                'roleSlug' => 'flight-manager',
                'flight' => 'SQ978',
            ]), [
                'status' => 'Inactive',
                'reason' => 'Scheduled maintenance',
            ])
            ->assertRedirect(route('role.flights.show', [
                'roleSlug' => 'flight-manager',
                'flight' => 'SQ978',
            ]))
            ->assertSessionHas('status', 'Flight status updated.');

        $this->get(route('role.flights.show', [
            'roleSlug' => 'flight-manager',
            'flight' => 'SQ978',
        ]))
            ->assertOk()
            ->assertSee('Inactive');
    }

    public function test_flight_management_requires_its_permission(): void
    {
        $role = Role::create(['name' => 'flight-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.flights.index', ['roleSlug' => 'flight-reader']))
            ->assertForbidden();
    }

    private function createFlightManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'flight-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}