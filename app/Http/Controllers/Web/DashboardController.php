<?php

namespace App\Http\Controllers\Web;

use App\Models\Airline;
use App\Models\Booking;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Ticket;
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
            return view('dashboard.sample-admin', $this->adminDashboardData());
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

    private function adminDashboardData(): array
    {
        $periodStart = now()->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $trendStart = $periodStart->copy()->subMonths(5);
        $paidStatusQuery = static fn ($query) => $query
            ->where('key', 'paid')
            ->whereHas('category', static fn ($category) => $category->where('key', 'payment-status'));

        $userCount = User::query()->count();
        $flightCount = Flight::query()->count();
        $bookingCount = Booking::query()->count();

        $paidRevenue = Payment::query()
            ->whereHas('paymentStatus', $paidStatusQuery)
            ->selectRaw('currency_id, SUM(amount) AS total')
            ->with('currency')
            ->groupBy('currency_id')
            ->get();
        $revenueValue = $paidRevenue->map(static function (Payment $payment): string {
            $currency = $payment->currency?->value ?? $payment->currency?->key ?? 'Unknown';

            return strtoupper($currency).' '.number_format((float) $payment->total, 2);
        })->implode(' / ');

        $airlines = Airline::query()
            ->whereHas('flights')
            ->withCount('flights')
            ->orderByDesc('flights_count')
            ->orderBy('name')
            ->get(['id', 'name']);
        $totalAirlineFlights = (int) $airlines->sum('flights_count');
        $topAirlines = $airlines->take(4);
        $colors = ['#4385f5', '#ff9d1c', '#34bd91', '#8857ed', '#cbd5e1'];
        $airlineShares = [];

        foreach ($topAirlines as $index => $airline) {
            $percentage = $totalAirlineFlights > 0
                ? ($airline->flights_count / $totalAirlineFlights) * 100
                : 0;
            $airlineShares[] = [
                'name' => $airline->name,
                'share' => number_format($percentage, 1).'%',
                'percentage' => $percentage,
                'color' => $colors[$index],
            ];
        }

        $otherFlights = $totalAirlineFlights - (int) $topAirlines->sum('flights_count');
        if ($otherFlights > 0) {
            $percentage = ($otherFlights / $totalAirlineFlights) * 100;
            $airlineShares[] = [
                'name' => 'Others',
                'share' => number_format($percentage, 1).'%',
                'percentage' => $percentage,
                'color' => $colors[4],
            ];
        }

        $gradientStops = [];
        $gradientOffset = 0;
        foreach ($airlineShares as $index => $airline) {
            $gradientEnd = $index === array_key_last($airlineShares)
                ? 100
                : $gradientOffset + $airline['percentage'];
            $gradientStops[] = $airline['color'].' '.number_format($gradientOffset, 2, '.', '').'% '.number_format($gradientEnd, 2, '.', '').'%';
            $gradientOffset = $gradientEnd;
        }

        $airlineShareGradient = $gradientStops
            ? 'conic-gradient('.implode(', ', $gradientStops).')'
            : 'conic-gradient(#cbd5e1 0% 100%)';

        $monthCounts = [];
        for ($offset = 5; $offset >= 0; $offset--) {
            $month = $periodStart->copy()->subMonths($offset);
            $monthCounts[$month->format('Y-m')] = [
                'label' => $month->format('M'),
                'count' => 0,
            ];
        }

        $bookingDates = Booking::query()
            ->where(function ($query) use ($trendStart, $periodEnd): void {
                $query->whereBetween('booked_at', [$trendStart, $periodEnd])
                    ->orWhere(function ($query) use ($trendStart, $periodEnd): void {
                        $query->whereNull('booked_at')
                            ->whereBetween('created_at', [$trendStart, $periodEnd]);
                    });
            })
            ->get(['booked_at', 'created_at']);

        foreach ($bookingDates as $booking) {
            $date = $booking->booked_at ?? $booking->created_at;
            if ($date) {
                $monthKey = $date->format('Y-m');
                if (isset($monthCounts[$monthKey])) {
                    $monthCounts[$monthKey]['count']++;
                }
            }
        }

        $bookingTrend = array_values($monthCounts);
        $chartMaximum = max(4, (int) (ceil(max(array_column($bookingTrend, 'count')) / 4) * 4));
        $chartPoints = [];
        foreach ($bookingTrend as $index => $month) {
            $chartPoints[] = [
                ...$month,
                'x' => 48 + ($index * 70),
                'y' => round(140 - (($month['count'] / $chartMaximum) * 120), 1),
            ];
        }

        $bookingChartLine = 'M'.$chartPoints[0]['x'].' '.$chartPoints[0]['y'];
        foreach (array_slice($chartPoints, 1) as $point) {
            $bookingChartLine .= ' L'.$point['x'].' '.$point['y'];
        }

        $bookingChartTicks = [];
        for ($index = 0; $index <= 4; $index++) {
            $value = (int) ($chartMaximum * $index / 4);
            $bookingChartTicks[] = [
                'value' => $value,
                'label' => $value >= 1000
                    ? rtrim(rtrim(number_format($value / 1000, 1, '.', ''), '0'), '.').'k'
                    : (string) $value,
                'y' => 140 - ($index * 30),
            ];
        }

        $recentBookings = Booking::query()
            ->with([
                'user',
                'status',
                'passengers',
                'flight.departureAirport',
                'flight.arrivalAirport',
            ])
            ->latest('created_at')
            ->limit(5)
            ->get()
            ->map(static function (Booking $booking): array {
                $passenger = $booking->passengers->first();
                $passengerName = trim(implode(' ', array_filter([
                    $passenger?->first_name,
                    $passenger?->last_name,
                ])));
                $departure = $booking->flight?->departureAirport;
                $arrival = $booking->flight?->arrivalAirport;
                $bookedAt = $booking->booked_at ?? $booking->created_at;

                return [
                    'reference' => $booking->booking_reference ?: $booking->pnr ?: 'Booking #'.$booking->getKey(),
                    'passenger' => $passengerName !== '' ? $passengerName : ($booking->user?->name ?: 'Unknown customer'),
                    'flight' => $booking->flight?->flight_number ?? '—',
                    'route' => ($departure?->airport_code ?? '—').' → '.($arrival?->airport_code ?? '—'),
                    'bookedAt' => $bookedAt?->format('M j, Y H:i') ?? '—',
                    'status' => $booking->status?->value ?? $booking->status?->label ?? 'Unknown',
                ];
            })
            ->all();

        $usersThisMonth = User::query()->whereBetween('created_at', [$periodStart, $periodEnd])->count();
        $flightsThisMonth = Flight::query()->whereBetween('created_at', [$periodStart, $periodEnd])->count();
        $bookingsThisMonth = Booking::query()->whereBetween('created_at', [$periodStart, $periodEnd])->count();
        $paidPaymentsThisMonth = Payment::query()
            ->whereHas('paymentStatus', $paidStatusQuery)
            ->whereBetween('paid_at', [$periodStart, $periodEnd])
            ->count();

        return [
            'periodStart' => $periodStart->format('M j, Y'),
            'periodEnd' => $periodEnd->format('M j, Y'),
            'stats' => [
                ['label' => 'Registered Users', 'value' => number_format($userCount), 'change' => number_format($usersThisMonth).' new this month', 'icon' => 'users-round', 'tone' => 'blue'],
                ['label' => 'Total Flights', 'value' => number_format($flightCount), 'change' => number_format($flightsThisMonth).' added this month', 'icon' => 'plane', 'tone' => 'teal'],
                ['label' => 'Total Bookings', 'value' => number_format($bookingCount), 'change' => number_format($bookingsThisMonth).' this month', 'icon' => 'calendar-days', 'tone' => 'amber'],
                ['label' => 'Paid Revenue', 'value' => $revenueValue !== '' ? $revenueValue : 'No paid payments', 'change' => number_format($paidPaymentsThisMonth).' paid this month', 'icon' => 'chart', 'tone' => 'violet'],
            ],
            'bookingTrend' => $bookingTrend,
            'bookingChart' => [
                'linePath' => $bookingChartLine,
                'areaPath' => $bookingChartLine.' L398 140 L48 140 Z',
                'points' => $chartPoints,
                'ticks' => $bookingChartTicks,
            ],
            'airlineShares' => $airlineShares,
            'airlineShareGradient' => $airlineShareGradient,
            'topAirlineShare' => $airlineShares[0]['share'] ?? '0.0%',
            'recentBookings' => $recentBookings,
            'systemOverview' => [
                ['label' => 'Registered Users', 'value' => number_format($userCount), 'icon' => 'users-round', 'tone' => 'blue'],
                ['label' => 'Total Seats', 'value' => number_format(FlightSeat::query()->count()), 'icon' => 'seat', 'tone' => 'green'],
                ['label' => 'Total Payments', 'value' => number_format(Payment::query()->count()), 'icon' => 'credit-card', 'tone' => 'violet'],
                ['label' => 'Total E-Tickets', 'value' => number_format(Ticket::query()->count()), 'icon' => 'ticket', 'tone' => 'cyan'],
            ],
        ];
    }
}
