<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ETicketManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_e_ticket_workflow_pages_render_and_sidebar_links_are_active(): void
    {
        $role = ['roleSlug' => 'ticket-manager'];
        $this->actingAs($this->createTicketManager());

        $this->get(route('role.etickets.index', $role))
            ->assertOk()
            ->assertSee('E-Ticket List')
            ->assertSee('SJ2026117001')
            ->assertSee('Ticket Details')
            ->assertSee('Ticket Status')
            ->assertDontSee('E-Ticket Management pages')
            ->assertSee(route('role.etickets.index', $role), false);

        foreach ([
            'role.etickets.search' => 'Search &amp; Filter E-Tickets',
            'role.etickets.lookup' => 'Find Ticket Details',
            'role.etickets.status' => 'Manage Ticket Status',
        ] as $routeName => $heading) {
            $this->get(route($routeName, $role))
                ->assertOk()
                ->assertSee($heading, false);
        }
    }

    public function test_tickets_can_be_searched_viewed_downloaded_printed_and_statused(): void
    {
        $role = ['roleSlug' => 'ticket-manager'];
        $this->actingAs($this->createTicketManager());

        $this->get(route('role.etickets.index', $role + ['search' => 'May']))
            ->assertOk()
            ->assertSee('May Thazin')
            ->assertDontSee('Aung Hein Wai');

        $this->get(route('role.etickets.search', $role + ['pnr' => '7002', 'status' => 'Active']))
            ->assertOk()
            ->assertSee('Search Results (1 found)')
            ->assertSee('SJ2026117002')
            ->assertDontSee('SJ2026117001');

        $ticketRoute = $role + ['ticket' => 'SJ2026117001'];
        $this->get(route('role.etickets.show', $ticketRoute))
            ->assertOk()
            ->assertSee('E-Ticket Details')
            ->assertSee('Aung Hein Wai')
            ->assertSee('SQ978')
            ->assertSee('12A');

        $this->post(route('role.etickets.lookup.submit', $role), ['pnr' => 'sj2026117001'])
            ->assertRedirect(route('role.etickets.show', $ticketRoute));

        $this->get(route('role.etickets.print', $ticketRoute))
            ->assertOk()
            ->assertSee('Download / Print E-Ticket');

        $this->get(route('role.etickets.download', $ticketRoute))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->put(route('role.etickets.status.update', $role), [
            'pnr' => 'SJ2026117001',
            'status' => 'Used',
            'remarks' => 'Passenger boarded.',
        ])->assertRedirect(route('role.etickets.status', $role + ['pnr' => 'SJ2026117001']))
            ->assertSessionHas('status', 'E-ticket status updated successfully.');

        $this->assertSame('Used', session('admin_demo_e_tickets')['SJ2026117001']['status']);
        $this->assertSame('Passenger boarded.', session('admin_demo_e_ticket_history')[0]['remarks']);
        $this->get(route('role.etickets.status', $role + ['pnr' => 'SJ2026117001']))
            ->assertOk()
            ->assertSee('Current: Used');
    }

    public function test_unknown_pnr_is_reported_as_a_validation_error(): void
    {
        $this->actingAs($this->createTicketManager())
            ->from(route('role.etickets.lookup', ['roleSlug' => 'ticket-manager']))
            ->post(route('role.etickets.lookup.submit', ['roleSlug' => 'ticket-manager']), [
                'pnr' => 'UNKNOWN123',
            ])
            ->assertRedirect(route('role.etickets.lookup', ['roleSlug' => 'ticket-manager']))
            ->assertSessionHasErrors('pnr');
    }

    private function createTicketManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'ticket-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
