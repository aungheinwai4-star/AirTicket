<?php

namespace App\Http\Controllers\Web;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminDashboardAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class DashboardController
{
    public function __invoke(): View|RedirectResponse
    {
        $user = request()->user();
        $activeRole = request()->attributes->get('activeRole');

        if (request()->routeIs('dashboard')) {
            return redirect()->to(AdminDashboardAccess::dashboardUrlFor($user));
        }

        if (AdminDashboardAccess::isSuperAdmin($user)) {
            return view('dashboard.sample-admin', [
                'periodStart' => now()->startOfMonth()->format('M j, Y'),
                'periodEnd' => now()->endOfMonth()->format('M j, Y'),
                'stats' => [
                    ['label' => 'Total Customers', 'value' => '12,580', 'change' => '+8.5%', 'icon' => 'users-round', 'tone' => 'blue'],
                    ['label' => 'Total Flights', 'value' => '245', 'change' => '+5.2%', 'icon' => 'plane', 'tone' => 'teal'],
                    ['label' => 'Total Bookings', 'value' => '8,720', 'change' => '+12.3%', 'icon' => 'calendar-days', 'tone' => 'amber'],
                    ['label' => 'Total Revenue', 'value' => '$1,245,680', 'change' => '+14.7%', 'icon' => 'chart', 'tone' => 'violet'],
                ],
                'airlineShares' => [
                    ['name' => 'AirAsia', 'share' => '32.5%', 'color' => '#4385f5'],
                    ['name' => 'Myanmar Airways', 'share' => '28.4%', 'color' => '#ff9d1c'],
                    ['name' => 'Singapore Airlines', 'share' => '22.1%', 'color' => '#34bd91'],
                    ['name' => 'Emirates', 'share' => '16.2%', 'color' => '#8857ed'],
                    ['name' => 'Others', 'share' => '0.8%', 'color' => '#cbd5e1'],
                ],
                'recentBookings' => [
                    ['reference' => 'BK-1001', 'passenger' => 'Thandar Aung', 'flight' => 'AN-721', 'route' => 'RGN → BKK', 'bookedAt' => now()->format('M j, Y').' 09:15', 'status' => 'Confirmed'],
                    ['reference' => 'BK-1002', 'passenger' => 'May Thazin', 'flight' => 'SQ-827', 'route' => 'RGN → SIN', 'bookedAt' => now()->format('M j, Y').' 08:50', 'status' => 'Confirmed'],
                    ['reference' => 'BK-1003', 'passenger' => 'Kyaw Min', 'flight' => 'EK-395', 'route' => 'RGN → DXB', 'bookedAt' => now()->format('M j, Y').' 08:20', 'status' => 'Pending'],
                    ['reference' => 'BK-1004', 'passenger' => 'Theingi Hlaing', 'flight' => 'AI-209', 'route' => 'RGN → DEL', 'bookedAt' => now()->format('M j, Y').' 07:55', 'status' => 'Confirmed'],
                    ['reference' => 'BK-1005', 'passenger' => 'Win Ko Ko', 'flight' => 'QF-12', 'route' => 'RGN → SYD', 'bookedAt' => now()->format('M j, Y').' 07:30', 'status' => 'Cancelled'],
                ],
                'systemOverview' => [
                    ['label' => 'Total Flights', 'value' => '245', 'icon' => 'plane', 'tone' => 'blue'],
                    ['label' => 'Total Seats', 'value' => '12,480', 'icon' => 'seat', 'tone' => 'green'],
                    ['label' => 'Total Payments', 'value' => '$1,245,680', 'icon' => 'credit-card', 'tone' => 'violet'],
                    ['label' => 'Total E-Tickets', 'value' => '8,720', 'icon' => 'ticket', 'tone' => 'cyan'],
                ],
            ]);
        }

        $stats = [];

        if ($user->can('manage users')) {
            $userCounts = User::query()
                ->selectRaw('COUNT(*) AS total, SUM(CASE WHEN email_verified_at IS NOT NULL THEN 1 ELSE 0 END) AS verified')
                ->first();
            $stats[] = ['label' => 'Total users', 'value' => $userCounts->total, 'icon' => 'users-round', 'tone' => 'indigo'];
            $stats[] = ['label' => 'Verified accounts', 'value' => $userCounts->verified, 'icon' => 'check-circle', 'tone' => 'emerald'];
        }

        if ($user->can('manage roles')) {
            $stats[] = ['label' => 'Roles', 'value' => Role::query()->where('guard_name', 'web')->count(), 'icon' => 'shield', 'tone' => 'amber'];
        }

        if ($user->can('manage permissions')) {
            $stats[] = ['label' => 'Permissions', 'value' => Permission::query()->where('guard_name', 'web')->count(), 'icon' => 'key-round', 'tone' => 'violet'];
        }

        return view('dashboard', [
            'canManageUsers' => $user->can('manage users'),
            'activeRole' => $activeRole,
            'recentUsers' => $user->can('manage users')
                ? User::query()->latest()->limit(6)->get(['id', 'first_name', 'middle_name', 'last_name', 'email', 'created_at'])
                : collect(),
            'stats' => $stats,
        ]);
    }
}
