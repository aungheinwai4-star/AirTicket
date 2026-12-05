<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_management_pages_render_with_a_flat_sidebar_entry(): void
    {
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager());

        $this->get(route('role.payments.index', $role))
            ->assertOk()
            ->assertSee('Payment List')
            ->assertSee('PAY001245')
            ->assertSee('Export Report')
            ->assertDontSee('Payment Management pages')
            ->assertSee(route('role.payments.index', $role), false);

        foreach ([
            'role.payments.search' => 'Search &amp; Filter Payments',
            'role.payments.verify' => 'Verify Payment',
            'role.payments.status' => 'Manage Payment Status',
            'role.payments.history' => 'Payment History',
        ] as $routeName => $heading) {
            $this->get(route($routeName, $role))
                ->assertOk()
                ->assertSee($heading, false);
        }
    }

    public function test_payments_can_be_filtered_viewed_exported_verified_and_statused(): void
    {
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager());

        $this->get(route('role.payments.index', $role + ['status' => 'Pending']))
            ->assertOk()
            ->assertSee('PAY001244')
            ->assertDontSee('PAY001245');

        $this->get(route('role.payments.search', $role + ['payment_id' => '1244', 'customer' => 'May']))
            ->assertOk()
            ->assertSee('Search Results (1 found)')
            ->assertSee('May Thazin')
            ->assertDontSee('PAY001245');

        $paymentRoute = $role + ['payment' => 'PAY001245'];
        $this->get(route('role.payments.show', $paymentRoute))
            ->assertOk()
            ->assertSee('Payment Details')
            ->assertSee('Aung Hein Wai')
            ->assertSee('BK2026117001')
            ->assertSee('SQ772');

        $this->get(route('role.payments.export', $role))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->get(route('role.payments.verify', $role + ['payment_id' => 'PAY001244']))
            ->assertOk()
            ->assertSee('Payment ID')
            ->assertSee('450.00');

        $this->post(route('role.payments.verify.update', $role), [
            'payment_id' => 'PAY001244',
            'decision' => 'Verified',
            'remarks' => 'Gateway settlement confirmed.',
        ])->assertRedirect(route('role.payments.show', $role + ['payment' => 'PAY001244']))
            ->assertSessionHas('status', 'Payment verification updated.');

        $this->assertSame('Verified', session('admin_demo_payments')['PAY001244']['status']);
        $this->assertSame('Gateway settlement confirmed.', session('admin_demo_payment_history')[0]['remarks']);

        $this->put(route('role.payments.status.update', $role), [
            'statuses' => ['PAY001239' => 'Failed'],
        ])->assertRedirect(route('role.payments.status', $role));
        $this->assertSame('Failed', session('admin_demo_payments')['PAY001239']['status']);

        $this->get(route('role.payments.history', $role + ['status' => 'Failed']))
            ->assertOk()
            ->assertSee('PAY001239')
            ->assertDontSee('PAY001245');
    }

    public function test_unknown_payment_ids_are_reported_for_verification(): void
    {
        $role = ['roleSlug' => 'payment-manager'];
        $this->actingAs($this->createPaymentManager())
            ->from(route('role.payments.verify', $role))
            ->post(route('role.payments.verify.update', $role), [
                'payment_id' => 'PAY999999',
                'decision' => 'Verified',
            ])
            ->assertRedirect(route('role.payments.verify', $role))
            ->assertSessionHasErrors('payment_id');
    }

    private function createPaymentManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'payment-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
