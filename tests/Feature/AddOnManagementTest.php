<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddOnManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_addon_management_shows_flat_navigation_and_all_workflow_sections(): void
    {
        $this->actingAs($this->createAddonManager());

        $this->get(route('role.addons.dashboard', ['roleSlug' => 'addon-manager']))
            ->assertOk()
            ->assertSee('Add-Ons Management')
            ->assertSee('Popular Add-ons')
            ->assertSee('ADD-ONS Management')
            ->assertDontSee('Add-ons Dashboard');

        foreach ([
            'role.addons.index' => 'Add-ons List',
            'role.addons.pricing' => 'Airline Pricing',
            'role.addons.rules' => 'Add-on Rules',
            'role.addons.history' => 'Add-on History',
            'role.addons.status' => 'Manage Add-on Status',
            'role.addons.create' => 'Add New Add-on',
        ] as $routeName => $heading) {
            $this->get(route($routeName, ['roleSlug' => 'addon-manager']))
                ->assertOk()
                ->assertSee($heading);
        }
    }

    public function test_addon_can_be_created_updated_configured_and_deleted(): void
    {
        $this->actingAs($this->createAddonManager());

        $this->post(route('role.addons.store', ['roleSlug' => 'addon-manager']), [
            'name' => 'Lounge Access',
            'type' => 'Service',
            'price' => '25.00',
            'description' => 'Access to the airport lounge.',
            'status' => 'Active',
            'airlines' => ['AirAsia', 'Singapore Airlines'],
        ])
            ->assertRedirect();

        $addons = session('admin_demo_addons');
        $addonId = array_key_last($addons);
        $this->assertSame('Lounge Access', $addons[$addonId]['name']);

        $this->get(route('role.addons.edit', [
            'roleSlug' => 'addon-manager',
            'addon' => $addonId,
        ]))
            ->assertOk()
            ->assertSee('Edit Add-on')
            ->assertSee('Lounge Access');

        $this->put(route('role.addons.update', [
            'roleSlug' => 'addon-manager',
            'addon' => $addonId,
        ]), [
            'name' => 'Lounge Access Plus',
            'type' => 'Service',
            'price' => '29.00',
            'description' => 'Updated lounge access.',
            'status' => 'Active',
            'airlines' => ['AirAsia', 'Singapore Airlines'],
        ])
            ->assertRedirect(route('role.addons.show', [
                'roleSlug' => 'addon-manager',
                'addon' => $addonId,
            ]));

        $this->put(route('role.addons.rules.update', [
            'roleSlug' => 'addon-manager',
            'addon' => $addonId,
        ]), [
            'cabins' => ['Business', 'First Class'],
            'promo_fares' => '1',
        ])
            ->assertRedirect(route('role.addons.rules', ['roleSlug' => 'addon-manager']));
        $this->assertSame(
            ['cabins' => ['Business', 'First Class'], 'promo_fares' => true],
            session('admin_demo_addon_rules')[$addonId]
        );

        $this->put(route('role.addons.status.update', ['roleSlug' => 'addon-manager']), [
            'statuses' => [$addonId => 'Inactive'],
        ])
            ->assertRedirect(route('role.addons.status', ['roleSlug' => 'addon-manager']));
        $this->assertSame('Inactive', session('admin_demo_addons')[$addonId]['status']);

        $this->post(route('role.addons.pricing.store', ['roleSlug' => 'addon-manager']), [
            'addon_id' => $addonId,
            'airline' => 'AirAsia',
            'price' => '27.50',
            'effective_from' => '2026-12-01',
            'effective_to' => '2026-12-31',
            'status' => 'Active',
        ])
            ->assertRedirect(route('role.addons.pricing', ['roleSlug' => 'addon-manager']));
        $priceRules = session('admin_demo_addon_prices');
        $priceRuleId = $priceRules[array_key_last($priceRules)]['id'];
        $this->delete(route('role.addons.pricing.destroy', [
            'roleSlug' => 'addon-manager',
            'rule' => $priceRuleId,
        ]))
            ->assertRedirect(route('role.addons.pricing', ['roleSlug' => 'addon-manager']));

        $this->get(route('role.addons.show', [
            'roleSlug' => 'addon-manager',
            'addon' => $addonId,
        ]))
            ->assertOk()
            ->assertSee('Lounge Access Plus')
            ->assertSee('Business, First Class');

        $this->get(route('role.addons.delete.confirm', [
            'roleSlug' => 'addon-manager',
            'addon' => $addonId,
        ]))
            ->assertOk()
            ->assertSee('Delete Add-on?')
            ->assertSee('This action cannot be undone.');

        $this->delete(route('role.addons.destroy', [
            'roleSlug' => 'addon-manager',
            'addon' => $addonId,
        ]))
            ->assertRedirect(route('role.addons.index', ['roleSlug' => 'addon-manager']));
        $this->assertArrayNotHasKey($addonId, session('admin_demo_addons'));
        $this->assertNotEmpty(session('admin_demo_addon_history'));
    }

    private function createAddonManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'addon-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
