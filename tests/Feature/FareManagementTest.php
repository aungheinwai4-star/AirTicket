<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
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

    public function test_fares_can_be_created_updated_filtered_statused_and_deleted(): void
    {
        $this->actingAs($this->createFareManager());
        $role = ['roleSlug' => 'fare-manager'];

        $this->post(route('role.fares.store', $role), [
            'airline' => 'Myanmar Airways International',
            'route' => 'RGN → KUL',
            'class' => 'Economy',
            'base_fare' => '125.50',
            'tax_fee' => '24.50',
            'effective_date' => '2026-12-01',
            'expires_date' => '2026-12-31',
            'status' => 'Active',
        ])->assertRedirect();

        $fares = session('admin_demo_fares');
        $fareId = array_key_last($fares);
        $this->assertSame(150.0, $fares[$fareId]['total_price']);

        $this->get(route('role.fares.show', $role + ['fare' => $fareId]))
            ->assertOk()
            ->assertSee('Fare Details')
            ->assertSee('RGN → KUL');

        $this->put(route('role.fares.update', $role + ['fare' => $fareId]), [
            'airline' => 'Myanmar Airways International',
            'route' => 'RGN → KUL',
            'class' => 'Business',
            'base_fare' => '225',
            'tax_fee' => '25',
            'effective_date' => '2026-12-01',
            'expires_date' => '2026-12-31',
            'status' => 'Active',
        ])->assertRedirect(route('role.fares.show', $role + ['fare' => $fareId]));
        $this->assertSame(250.0, session('admin_demo_fares')[$fareId]['total_price']);

        $this->get(route('role.fares.index', $role + ['route' => 'RGN → KUL']))
            ->assertOk()
            ->assertSee('RGN → KUL')
            ->assertSee('1 fare');

        $this->put(route('role.fares.status.update', $role), [
            'statuses' => [$fareId => 'Inactive'],
        ])->assertRedirect(route('role.fares.status', $role));
        $this->assertSame('Inactive', session('admin_demo_fares')[$fareId]['status']);

        $this->get(route('role.fares.delete.confirm', $role + ['fare' => $fareId]))
            ->assertOk()
            ->assertSee('Delete this fare?');
        $this->delete(route('role.fares.destroy', $role + ['fare' => $fareId]))
            ->assertRedirect(route('role.fares.index', $role));
        $this->assertArrayNotHasKey($fareId, session('admin_demo_fares'));
        $this->assertNotEmpty(session('admin_demo_fare_history'));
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
}
