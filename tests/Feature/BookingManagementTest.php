<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_management_lists_filters_and_shows_bookings(): void
    {
        $this->actingAs($this->createBookingManager())
            ->get(route('role.bookings.index', ['roleSlug' => 'booking-manager']))
            ->assertOk()
            ->assertSee('Booking List')
            ->assertSee('SJ2026117001')
            ->assertSee(route('role.bookings.show', [
                'roleSlug' => 'booking-manager',
                'booking' => 'SJ2026117001',
            ]), false);

        $this->get(route('role.bookings.search', [
            'roleSlug' => 'booking-manager',
            'pnr' => '7002',
            'status' => 'Pending',
        ]))
            ->assertOk()
            ->assertSee('SJ2026117002')
            ->assertDontSee('SJ2026117001');

        $this->get(route('role.bookings.show', [
            'roleSlug' => 'booking-manager',
            'booking' => 'SJ2026117001',
        ]))
            ->assertOk()
            ->assertSee('Booking Details')
            ->assertSee('Aung Hein Wai')
            ->assertSee('SQ978');

        $this->get(route('role.bookings.status', [
            'roleSlug' => 'booking-manager',
            'booking' => 'SJ2026117001',
        ]))
            ->assertOk()
            ->assertSee('Manage Booking Status');

        $this->get(route('role.bookings.print', [
            'roleSlug' => 'booking-manager',
            'booking' => 'SJ2026117001',
        ]))
            ->assertOk()
            ->assertSee('Booking Confirmation');

        $this->get(route('role.bookings.download', [
            'roleSlug' => 'booking-manager',
            'booking' => 'SJ2026117001',
        ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_booking_status_updates_and_appears_in_history(): void
    {
        $this->actingAs($this->createBookingManager())
            ->put(route('role.bookings.status.update', [
                'roleSlug' => 'booking-manager',
                'booking' => 'SJ2026117002',
            ]), [
                'status' => 'Confirmed',
                'reason' => 'Payment received',
            ])
            ->assertRedirect(route('role.bookings.show', [
                'roleSlug' => 'booking-manager',
                'booking' => 'SJ2026117002',
            ]))
            ->assertSessionHas('status', 'Booking status updated.');

        $this->get(route('role.bookings.history', ['roleSlug' => 'booking-manager']))
            ->assertOk()
            ->assertSee('Recent Status Changes')
            ->assertSee('Pending → Confirmed')
            ->assertSee('Payment received');
    }

    private function createBookingManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'booking-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
