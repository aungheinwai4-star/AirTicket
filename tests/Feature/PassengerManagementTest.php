<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PassengerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_passenger_management_lists_searches_and_shows_passenger_history(): void
    {
        $this->actingAs($this->createPassengerManager())
            ->get(route('role.passengers.index', ['roleSlug' => 'passenger-manager']))
            ->assertOk()
            ->assertSee('Customer List')
            ->assertSee('Customer Management')
            ->assertDontSee('Passenger Management')
            ->assertSee('Aung Hein Wai')
            ->assertSee('Add Customer');

        $this->get(route('role.passengers.search', [
            'roleSlug' => 'passenger-manager',
            'email' => 'maythazin',
            'nationality' => 'Myanmar',
            'status' => 'Active',
        ]))
            ->assertOk()
            ->assertSee('May Thazin')
            ->assertDontSee('Min Khant');

        $this->get(route('role.passengers.show', [
            'roleSlug' => 'passenger-manager',
            'passenger' => 'PAX1001',
        ]))
            ->assertOk()
            ->assertSee('Customer Details')
            ->assertSee('aungheinwai@gmail.com');

        $this->get(route('role.passengers.history', [
            'roleSlug' => 'passenger-manager',
            'passenger' => 'PAX1001',
        ]))
            ->assertOk()
            ->assertSee('Customer Booking History')
            ->assertSee('BK001234')
            ->assertSee('SQ978');

        $this->get(route('role.passengers.show', [
            'roleSlug' => 'passenger-manager',
            'passenger' => 'PAX1001',
            'tab' => 'activity',
        ]))
            ->assertOk()
            ->assertSee('Account Activity')
            ->assertSee('Passenger account created');
    }

    public function test_customer_account_status_can_be_changed_from_its_own_screen(): void
    {
        $this->actingAs($this->createPassengerManager())
            ->get(route('role.passengers.status', [
                'roleSlug' => 'passenger-manager',
                'passenger' => 'PAX1001',
            ]))
            ->assertOk()
            ->assertSee('Manage Customer Account Status')
            ->assertSee('Active');

        $this->put(route('role.passengers.status.update', [
            'roleSlug' => 'passenger-manager',
            'passenger' => 'PAX1001',
        ]), ['status' => 'Suspended'])
            ->assertRedirect(route('role.passengers.status', [
                'roleSlug' => 'passenger-manager',
                'passenger' => 'PAX1001',
            ]))
            ->assertSessionHas('status', 'Customer account status updated.');

        $this->get(route('role.passengers.show', [
            'roleSlug' => 'passenger-manager',
            'passenger' => 'PAX1001',
        ]))
            ->assertOk()
            ->assertSee('Suspended');
    }

    public function test_passenger_information_can_be_updated_and_new_passengers_added(): void
    {
        $this->actingAs($this->createPassengerManager())
            ->put(route('role.passengers.update', [
                'roleSlug' => 'passenger-manager',
                'passenger' => 'PAX1001',
            ]), [
                'name' => 'Aung Hein Wai Updated',
                'email' => 'aung.updated@example.com',
                'phone' => '+959 123 000 111',
                'nationality' => 'Myanmar',
                'status' => 'Active',
                'date_of_birth' => '2000-01-01',
                'address' => 'Yangon',
            ])
            ->assertRedirect(route('role.passengers.show', [
                'roleSlug' => 'passenger-manager',
                'passenger' => 'PAX1001',
            ]));

        $this->get(route('role.passengers.show', [
            'roleSlug' => 'passenger-manager',
            'passenger' => 'PAX1001',
            'tab' => 'activity',
        ]))
            ->assertOk()
            ->assertSee('Aung Hein Wai Updated')
            ->assertSee('Passenger information updated');

        $this->post(route('role.passengers.store', ['roleSlug' => 'passenger-manager']), [
            'name' => 'New Sample Passenger',
            'email' => 'new.passenger@example.com',
            'phone' => '+959 111 222 333',
            'nationality' => 'Myanmar',
            'status' => 'Active',
            'date_of_birth' => '2001-02-03',
            'address' => 'Mandalay',
        ])
            ->assertSessionHas('status', 'Passenger added successfully.')
            ->assertRedirect();
    }

    private function createPassengerManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'passenger-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
