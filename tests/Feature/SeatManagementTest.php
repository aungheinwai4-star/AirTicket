<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_seat_management_dashboard_and_workflow_sections_are_available_without_a_sidebar_submenu(): void
    {
        $this->actingAs($this->createSeatManager());

        $this->get(route('role.seats.dashboard', ['roleSlug' => 'seat-manager']))
            ->assertOk()
            ->assertSee('Seat Management Dashboard')
            ->assertSee('Quick Actions')
            ->assertSee('Seat Management');

        $this->get(route('role.seats.map', [
            'roleSlug' => 'seat-manager',
            'layout' => 'layout-a320-standard',
        ]))
            ->assertOk()
            ->assertSee('Seat Legend')
            ->assertSee('Row 30', false)
            ->assertSee('class="seat-map-aisle"', false)
            ->assertSee('data-seat-type="First Class"', false)
            ->assertDontSee('Seat Rules')
            ->assertSee('Economy')
            ->assertSee('150')
            ->assertSee('24')
            ->assertSee('6');

        foreach ([
            'role.seats.index' => 'Seat Layout List',
            'role.seats.create' => 'Add Seat Layout',
            'role.seats.rules' => 'Seat Rules',
            'role.seats.rules.create' => 'Add Seat Rule',
            'role.seats.history' => 'Seat History',
            'role.seats.status' => 'Manage Seat Layout Status',
        ] as $routeName => $heading) {
            $this->get(route($routeName, ['roleSlug' => 'seat-manager']))
                ->assertOk()
                ->assertSee($heading);
        }
    }

    public function test_layout_seat_map_rules_and_status_can_be_managed(): void
    {
        $this->actingAs($this->createSeatManager());

        $this->post(route('role.seats.store', ['roleSlug' => 'seat-manager']), [
            'airline' => 'Myanmar Airways International',
            'aircraft_type' => 'Airbus A320',
            'layout_name' => 'A320 Test Layout',
            'total_seats' => 7,
            'cabins' => ['Economy', 'Business'],
            'status' => 'Active',
        ])->assertRedirect();

        $layouts = session('admin_demo_seat_layouts');
        $layoutId = array_key_last($layouts);
        $this->assertSame(7, $layouts[$layoutId]['total_seats']);

        $this->get(route('role.seats.map', [
            'roleSlug' => 'seat-manager',
            'layout' => $layoutId,
        ]))
            ->assertOk()
            ->assertSee('Design and configure seat map');

        $seatMap = $layouts[$layoutId]['seat_map'];
        $invalidSeatMap = $seatMap;
        $invalidSeatMap['1A'] = 'First Class';
        $this->put(route('role.seats.map.save', [
            'roleSlug' => 'seat-manager',
            'layout' => $layoutId,
        ]), ['seat_map' => $invalidSeatMap])
            ->assertSessionHasErrors('seat_map.1A');

        $seatMap['1A'] = 'Unavailable';
        $this->put(route('role.seats.map.save', [
            'roleSlug' => 'seat-manager',
            'layout' => $layoutId,
        ]), ['seat_map' => $seatMap])
            ->assertRedirect(route('role.seats.show', [
                'roleSlug' => 'seat-manager',
                'layout' => $layoutId,
            ]));
        $this->assertSame('Unavailable', session('admin_demo_seat_layouts')[$layoutId]['seat_map']['1A']);

        $ruleId = 'window-seat-preference';
        $this->put(route('role.seats.rules.update', [
            'roleSlug' => 'seat-manager',
            'rule' => $ruleId,
        ]), [
            'name' => 'Window Seat Preference',
            'applicable_class' => 'Economy',
            'buy_type' => 'Allow',
            'description' => 'Window seat options for Economy passengers.',
            'conditions' => ['Window Seats', 'Exit Row Seats'],
        ])->assertRedirect(route('role.seats.rules', ['roleSlug' => 'seat-manager']));

        $this->post(route('role.seats.rules.store', ['roleSlug' => 'seat-manager']), [
            'name' => 'Exit Row Restrictions',
            'applicable_class' => 'Economy',
            'buy_type' => 'Restrict',
            'description' => 'Apply exit row eligibility restrictions.',
            'conditions' => ['Exit Row Seats'],
        ])->assertRedirect(route('role.seats.rules', ['roleSlug' => 'seat-manager']));

        $seatRules = session('admin_demo_seat_rules');
        $newRuleId = array_key_last($seatRules);
        $this->get(route('role.seats.rules.edit', [
            'roleSlug' => 'seat-manager',
            'rule' => $newRuleId,
        ]))
            ->assertOk()
            ->assertSee('Edit Seat Rule')
            ->assertSee('Exit Row Restrictions');

        $this->delete(route('role.seats.rules.destroy', [
            'roleSlug' => 'seat-manager',
            'rule' => $newRuleId,
        ]))->assertRedirect(route('role.seats.rules', ['roleSlug' => 'seat-manager']));

        $this->put(route('role.seats.status.update', ['roleSlug' => 'seat-manager']), [
            'statuses' => [$layoutId => 'Inactive'],
        ])->assertRedirect(route('role.seats.status', ['roleSlug' => 'seat-manager']));
        $this->assertSame('Inactive', session('admin_demo_seat_layouts')[$layoutId]['status']);

        $this->get(route('role.seats.delete.confirm', [
            'roleSlug' => 'seat-manager',
            'layout' => $layoutId,
        ]))
            ->assertOk()
            ->assertSee('Delete Seat Layout?');

        $this->delete(route('role.seats.destroy', [
            'roleSlug' => 'seat-manager',
            'layout' => $layoutId,
        ]))->assertRedirect(route('role.seats.index', ['roleSlug' => 'seat-manager']));

        $this->assertArrayNotHasKey($layoutId, session('admin_demo_seat_layouts'));
        $this->assertNotEmpty(session('admin_demo_seat_history'));
    }

    private function createSeatManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'seat-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
