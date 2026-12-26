@extends('layouts.admin-dashboard')

@section('title', 'Admin Dashboard')

@section('content')
<section aria-labelledby="admin-dashboard-heading">
    <header class="mb-2 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 id="admin-dashboard-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Admin Dashboard</h1>
            <p class="mt-1 text-sm text-[#62799f]">Welcome back, {{ auth()->user()->first_name ?: 'Admin' }}! Here's what's happening with your airline system today.</p>
        </div>
        <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 shadow-sm">
            <x-icon name="calendar-days" class="h-4 w-4 text-[#176ae4]" />
            {{ $periodStart }} - {{ $periodEnd }}
            <x-icon name="chevron-down" class="h-3.5 w-3.5 text-slate-400" />
        </span>
    </header>

    <div class="mb-2 flex justify-end">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-800">
            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
            Live database metrics
        </span>
    </div>

    <div class="admin-dashboard-stat-grid grid gap-3">
        @foreach ($stats as $stat)
            <article class="admin-summary-kpi" data-tone="{{ $stat['tone'] }}">
                <span class="admin-kpi-icon flex h-10 w-10 items-center justify-center rounded-xl">
                    <x-icon :name="$stat['icon']" class="h-5 w-5" />
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-[#60749a]">{{ $stat['label'] }}</p>
                    <p class="mt-0.5 truncate text-xl font-extrabold leading-none tracking-tight text-[#172f60]">{{ $stat['value'] }}</p>
                    <p class="mt-1 text-[10px] font-bold text-emerald-600">{{ $stat['change'] }}</p>
                </div>
            </article>
        @endforeach
    </div>

    @php
        $topPassengers = collect($recentBookings)
            ->filter(fn (array $booking) => $booking['passenger'] !== 'Unknown customer')
            ->countBy('passenger')
            ->sortDesc()
            ->take(5);
        $popularAircraft = app(\App\Services\SeatManagement::class)->dashboardData()['popularAircraft'];
        $topPassengerTotal = (int) $topPassengers->sum();
        $passengerChartColors = ['#2878ef', '#14b8a6', '#f59e0b', '#8b5cf6', '#ec4899'];
        $passengerChartStops = [];
        $passengerChartOffset = 0;
        foreach ($topPassengers as $name => $count) {
            $percentage = $topPassengerTotal > 0 ? (($count / $topPassengerTotal) * 100) : 0;
            $color = $passengerChartColors[count($passengerChartStops)];
            $passengerChartStops[] = $color.' '.$passengerChartOffset.'% '.($passengerChartOffset + $percentage).'%';
            $passengerChartOffset += $percentage;
        }
        $passengerChartGradient = $topPassengerTotal > 0
            ? 'conic-gradient('.implode(', ', $passengerChartStops).')'
            : 'conic-gradient(#e2e8f0 0 100%)';
        $popularAircraftMaximum = max(1, collect($popularAircraft)->max('layouts') ?? 1);
    @endphp
    <div class="admin-passenger-chart-grid mt-2 grid gap-3">
        <section class="h-[320px] min-w-0 overflow-hidden rounded-xl border border-[#dce5f2] bg-white p-4 shadow-sm" aria-labelledby="passenger-growth-heading">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 id="passenger-growth-heading" class="flex items-center gap-2 text-lg font-bold text-[#132c58]">
                    <x-icon name="chart" class="h-5 w-5 text-[#176ae4]" />
                    Passenger Growth
                </h2>
                <div class="flex items-center gap-4 text-xs font-semibold text-slate-500">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>This Month</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-slate-300"></span>Last Month</span>
                </div>
            </div>
            <svg class="h-[220px] w-full" viewBox="0 0 430 190" role="img" aria-label="Passenger growth across the last six months">
                <g stroke="#e8eef7" stroke-width="1">
                    @foreach ($bookingChart['ticks'] as $tick)
                        <line x1="42" y1="{{ $tick['y'] }}" x2="408" y2="{{ $tick['y'] }}"/>
                    @endforeach
                </g>
                <g fill="#7283a2" font-size="11" text-anchor="end">
                    @foreach ($bookingChart['ticks'] as $tick)
                        <text x="34" y="{{ $tick['y'] + 3 }}">{{ $tick['label'] }}</text>
                    @endforeach
                </g>
                <g fill="#2878ef">
                    @foreach ($bookingChart['points'] as $point)
                        <rect x="{{ $point['x'] - 18 }}" y="{{ $point['y'] }}" width="36" height="{{ 140 - $point['y'] }}" rx="5"/>
                    @endforeach
                </g>
                <g fill="#29416b" font-size="11" font-weight="600" text-anchor="middle">
                    @foreach ($bookingChart['points'] as $point)
                        <text x="{{ $point['x'] }}" y="{{ max(12, $point['y'] - 10) }}">{{ number_format($point['count']) }}</text>
                    @endforeach
                </g>
                <g fill="#7283a2" font-size="11" text-anchor="middle">
                    @foreach ($bookingChart['points'] as $point)
                        <text x="{{ $point['x'] }}" y="159">{{ $point['label'] }}</text>
                    @endforeach
                </g>
            </svg>
        </section>

        <section class="h-[320px] overflow-hidden rounded-xl border border-[#dce5f2] bg-white p-3 shadow-sm" aria-labelledby="top-passengers-heading">
            <div class="mb-2 flex items-center justify-between">
                <h2 id="top-passengers-heading" class="text-sm font-bold text-[#132c58]">Top Passengers</h2>
                <a href="{{ route('role.passengers.index') }}" class="text-[10px] font-bold text-blue-600 hover:underline">View All</a>
            </div>
            @if ($topPassengers->isNotEmpty())
                <div class="grid grid-cols-[112px_1fr] items-center gap-3 py-2">
                    <div class="relative mx-auto h-28 w-28 rounded-full" style="background: {{ $passengerChartGradient }};">
                        <div class="absolute inset-[22px] rounded-full bg-white"></div>
                    </div>
                    <div class="min-w-0 space-y-2">
                        @foreach ($topPassengers as $name => $count)
                            <div class="flex items-center gap-2 text-[10px]">
                                <span class="h-2 w-2 shrink-0 rounded-full" style="background: {{ $passengerChartColors[$loop->index] }}"></span>
                                <span class="min-w-0 flex-1 truncate font-semibold text-[#29416b]">{{ $name }}</span>
                                <span class="text-slate-500">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <p class="py-8 text-center text-xs text-slate-500">No passenger data yet</p>
            @endif
        </section>

        <section class="h-[320px] overflow-hidden rounded-xl border border-[#dce5f2] bg-white p-3 shadow-sm" aria-labelledby="popular-aircraft-heading">
            <header class="flex items-center justify-between gap-2">
                <h2 id="popular-aircraft-heading" class="text-sm font-bold text-[#132c58]">Popular Aircraft</h2>
                <a href="{{ route('role.seats.index') }}" class="text-[10px] font-bold text-blue-600 hover:underline">View all</a>
            </header>
            <div class="mt-3 space-y-2.5">
                @forelse ($popularAircraft as $aircraft)
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <span class="truncate text-[10px] font-bold text-[#29416b]">{{ $aircraft['name'] }}</span>
                            <span class="whitespace-nowrap text-[9px] font-semibold text-slate-500">{{ $aircraft['layouts'] }} layouts</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full bg-[#2878ef]" style="width: {{ max(8, ($aircraft['layouts'] / $popularAircraftMaximum) * 100) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-500">No seat layouts yet.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="admin-dashboard-lower-grid mt-3 grid gap-3 lg:grid-cols-[1.55fr_1fr]">
        <section class="min-w-0 rounded-xl border border-[#dce5f2] bg-white shadow-sm" aria-labelledby="recent-bookings-heading">
            <div class="flex items-center justify-between gap-3 px-3 py-2">
                <h2 id="recent-bookings-heading" class="flex items-center gap-2 text-sm font-bold text-[#132c58]">
                    <x-icon name="ticket" class="h-4 w-4 text-[#176ae4]" />
                    Recent bookings
                </h2>
                <span class="text-[10px] font-semibold text-slate-500">Latest 5</span>
            </div>
            <div class="overflow-x-auto px-2.5 pb-2.5">
                <table class="w-full min-w-[690px] border-separate border-spacing-0 text-left text-[10px]">
                    <thead>
                        <tr class="bg-[#f5f8fd] text-[#31476d]">
                            <th class="rounded-l-lg px-2 py-1.5 font-semibold">#</th>
                            <th class="px-2 py-1.5 font-semibold">Customer</th>
                            <th class="px-2 py-1.5 font-semibold">Flight</th>
                            <th class="px-2 py-1.5 font-semibold">Route</th>
                            <th class="px-2 py-1.5 font-semibold">Booking Date</th>
                            <th class="px-2 py-1.5 font-semibold">Status</th>
                            <th class="rounded-r-lg px-2 py-1.5 text-center font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentBookings as $booking)
                            <tr class="text-slate-700 hover:bg-slate-50">
                                <td class="whitespace-nowrap px-2 py-1.5 font-semibold text-[#243a60]">{{ $booking['reference'] }}</td>
                                <td class="whitespace-nowrap px-2 py-1.5">{{ $booking['passenger'] }}</td>
                                <td class="whitespace-nowrap px-2 py-1.5">{{ $booking['flight'] }}</td>
                                <td class="whitespace-nowrap px-2 py-1.5">{{ $booking['route'] }}</td>
                                <td class="whitespace-nowrap px-2 py-1.5">{{ $booking['bookedAt'] }}</td>
                                <td class="whitespace-nowrap px-2 py-1.5">
                                    <span @class([
                                        'rounded-full px-2 py-1 text-[9px] font-semibold',
                                        'bg-emerald-100 text-emerald-700' => in_array(strtolower($booking['status']), ['confirmed', 'paid', 'issued'], true),
                                        'bg-amber-100 text-amber-700' => in_array(strtolower($booking['status']), ['pending', 'processing'], true),
                                        'bg-rose-100 text-rose-700' => in_array(strtolower($booking['status']), ['cancelled', 'expired', 'refunded', 'failed'], true),
                                        'bg-slate-100 text-slate-600' => !in_array(strtolower($booking['status']), ['confirmed', 'paid', 'issued', 'pending', 'processing', 'cancelled', 'expired', 'refunded', 'failed'], true),
                                    ])>{{ $booking['status'] }}</span>
                                </td>
                                <td class="px-2 py-1.5 text-center">
                                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-blue-50 text-[#176ae4]" aria-label="Booking record" title="Booking record">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-3 py-8 text-center text-xs text-slate-500">No bookings have been recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-[#dce5f2] bg-white p-3 shadow-sm" aria-labelledby="system-overview-heading">
            <div class="mb-2 flex items-center justify-between gap-2">
                <h2 id="system-overview-heading" class="flex items-center gap-2 text-sm font-bold text-[#132c58]">
                    <x-icon name="chart" class="h-4 w-4 text-[#176ae4]" />
                    System Overview
                </h2>
                <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-[#176ae4]">View Details <x-icon name="arrow-right" class="h-3.5 w-3.5" /></span>
            </div>
            <div class="grid grid-cols-2 gap-2">
                @foreach ($systemOverview as $item)
                    <article @class([
                        'rounded-lg border px-2 py-2 text-center',
                        'border-blue-100 bg-blue-50/80 text-blue-700' => $item['tone'] === 'blue',
                        'border-emerald-100 bg-emerald-50/80 text-emerald-700' => $item['tone'] === 'green',
                        'border-violet-100 bg-violet-50/80 text-violet-700' => $item['tone'] === 'violet',
                        'border-cyan-100 bg-cyan-50/80 text-cyan-700' => $item['tone'] === 'cyan',
                    ])>
                        <x-icon :name="$item['icon']" class="mx-auto h-4 w-4" />
                        <p class="mt-1 truncate text-sm font-bold text-[#1b315b]">{{ $item['value'] }}</p>
                        <p class="mt-0.5 truncate text-[8px] text-slate-500">{{ $item['label'] }}</p>
                    </article>
                @endforeach
            </div>
            <h3 class="mt-3 flex items-center gap-1.5 text-[11px] font-bold text-[#182f5a]">
                <x-icon name="activity" class="h-3.5 w-3.5" />
                Quick Actions
            </h3>
            <div class="mt-2 grid grid-cols-3 gap-1.5">
                <button type="button" disabled title="Flight management is coming soon" class="inline-flex min-h-8 items-center justify-center gap-1 rounded-lg bg-[#2879ee] px-1.5 text-[9px] font-semibold text-white opacity-85">
                    <x-icon name="plane" class="h-3.5 w-3.5" /> Add Flight
                </button>
                <button type="button" disabled title="Booking management is coming soon" class="inline-flex min-h-8 items-center justify-center gap-1 rounded-lg bg-violet-600 px-1.5 text-[9px] font-semibold text-white opacity-85">
                    <x-icon name="calendar-days" class="h-3.5 w-3.5" /> Manage Bookings
                </button>
                <button type="button" disabled title="Reports are coming soon" class="inline-flex min-h-8 items-center justify-center gap-1 rounded-lg bg-emerald-500 px-1.5 text-[9px] font-semibold text-white opacity-85">
                    <x-icon name="chart" class="h-3.5 w-3.5" /> View Reports
                </button>
            </div>
        </section>
    </div>

    <p class="mt-3 text-[10px] text-slate-500">Dashboard values are read from current database records. Revenue is shown separately by currency.</p>
</section>
@endsection
