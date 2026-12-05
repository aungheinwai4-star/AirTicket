@extends('layouts.admin-dashboard')

@section('title', 'Admin Dashboard')

@section('content')
<section aria-labelledby="admin-dashboard-heading">
    <header class="mb-4 flex flex-wrap items-end justify-between gap-3">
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

    <div class="mb-4 flex justify-end">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-semibold text-amber-800">
            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
            Sample dashboard data
        </span>
    </div>

    <div class="admin-dashboard-stat-grid grid gap-3 sm:grid-cols-2 2xl:grid-cols-4">
        @foreach ($stats as $stat)
            <article @class([
                'admin-kpi-card relative isolate min-h-[142px] overflow-hidden rounded-xl p-5 text-white shadow-sm',
                'bg-gradient-to-br from-blue-500 to-sky-400' => $stat['tone'] === 'blue',
                'bg-gradient-to-br from-teal-500 to-emerald-400' => $stat['tone'] === 'teal',
                'bg-gradient-to-br from-amber-500 to-orange-300' => $stat['tone'] === 'amber',
                'bg-gradient-to-br from-violet-600 to-purple-400' => $stat['tone'] === 'violet',
            ]) data-tone="{{ $stat['tone'] }}">
                <span class="absolute -bottom-5 -right-2 -z-10 opacity-15">
                    <x-icon :name="$stat['icon']" class="h-28 w-28" />
                </span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/20">
                    <x-icon :name="$stat['icon']" class="h-5 w-5" />
                </span>
                <p class="mt-2 text-[26px] font-bold leading-none tracking-tight">{{ $stat['value'] }}</p>
                <p class="mt-1 text-xs font-medium text-white/95">{{ $stat['label'] }}</p>
                <p class="mt-2 text-[10px] font-semibold text-white/90">↑ {{ $stat['change'] }}</p>
            </article>
        @endforeach
    </div>

    <div class="admin-dashboard-feature-grid mt-4 grid gap-3 xl:grid-cols-[1.4fr_1fr_0.95fr]">
        <section class="min-w-0 rounded-xl border border-[#dce5f2] bg-white p-4 shadow-sm" aria-labelledby="booking-statistics-heading">
            <div class="mb-2 flex items-center justify-between gap-3">
                <h2 id="booking-statistics-heading" class="flex items-center gap-2 text-sm font-bold text-[#132c58]">
                    <x-icon name="chart" class="h-4 w-4 text-[#176ae4]" />
                    Booking Statistics
                </h2>
                <span class="rounded-md border border-slate-200 px-2.5 py-1 text-[10px] font-medium text-slate-600">Last 6 Months <x-icon name="chevron-down" class="ml-1 inline h-3 w-3" /></span>
            </div>
            <svg class="h-[180px] w-full" viewBox="0 0 430 190" role="img" aria-label="Sample bookings increase from 2,800 in July to 7,150 in December">
                <defs>
                    <linearGradient id="booking-area" x1="0" x2="0" y1="0" y2="1">
                        <stop offset="0%" stop-color="#3784f6" stop-opacity=".22"/>
                        <stop offset="100%" stop-color="#3784f6" stop-opacity=".02"/>
                    </linearGradient>
                </defs>
                <g stroke="#e8eef7" stroke-width="1">
                    <line x1="42" y1="20" x2="408" y2="20"/>
                    <line x1="42" y1="50" x2="408" y2="50"/>
                    <line x1="42" y1="80" x2="408" y2="80"/>
                    <line x1="42" y1="110" x2="408" y2="110"/>
                    <line x1="42" y1="140" x2="408" y2="140"/>
                </g>
                <g fill="#7283a2" font-size="9" text-anchor="end">
                    <text x="34" y="23">8k</text><text x="34" y="53">6k</text><text x="34" y="83">4k</text><text x="34" y="113">2k</text><text x="34" y="143">0</text>
                </g>
                <path d="M48 98 L118 92 L188 78 L258 61 L328 44 L398 31 L398 140 L48 140 Z" fill="url(#booking-area)"/>
                <path d="M48 98 L118 92 L188 78 L258 61 L328 44 L398 31" fill="none" stroke="#2878ef" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"/>
                <g fill="#2878ef" stroke="white" stroke-width="2">
                    <circle cx="48" cy="98" r="4.5"/><circle cx="118" cy="92" r="4.5"/><circle cx="188" cy="78" r="4.5"/>
                    <circle cx="258" cy="61" r="4.5"/><circle cx="328" cy="44" r="4.5"/><circle cx="398" cy="31" r="4.5"/>
                </g>
                <g fill="#29416b" font-size="9" font-weight="600" text-anchor="middle">
                    <text x="48" y="88">2,800</text><text x="118" y="82">3,200</text><text x="188" y="68">4,100</text>
                    <text x="258" y="51">5,200</text><text x="328" y="34">6,300</text><text x="398" y="21">7,150</text>
                </g>
                <g fill="#7283a2" font-size="9" text-anchor="middle">
                    <text x="48" y="159">Jul</text><text x="118" y="159">Aug</text><text x="188" y="159">Sep</text>
                    <text x="258" y="159">Oct</text><text x="328" y="159">Nov</text><text x="398" y="159">Dec</text>
                </g>
            </svg>
        </section>

        <section class="rounded-xl border border-[#dce5f2] bg-white p-4 shadow-sm" aria-labelledby="airline-share-heading">
            <h2 id="airline-share-heading" class="mb-3 flex items-center gap-2 text-sm font-bold text-[#132c58]">
                <x-icon name="plane" class="h-4 w-4 text-[#176ae4]" />
                Top Airlines
            </h2>
            <div class="flex flex-wrap items-center justify-center gap-4 py-2 sm:justify-between">
                <div class="relative h-32 w-32 shrink-0 rounded-full" style="background:conic-gradient(#4385f5 0 32.5%,#ff9d1c 32.5% 60.9%,#34bd91 60.9% 83%,#8857ed 83% 99.2%,#cbd5e1 99.2% 100%);">
                    <div class="absolute inset-[18px] flex flex-col items-center justify-center rounded-full bg-white text-[#172e5c] shadow-inner">
                        <span class="text-lg font-bold">32.5%</span>
                        <span class="text-[9px] text-slate-500">Market share</span>
                    </div>
                </div>
                <ul class="min-w-[135px] flex-1 space-y-2">
                    @foreach ($airlineShares as $airline)
                        <li class="flex items-center justify-between gap-2 text-[10px]">
                            <span class="flex min-w-0 items-center gap-1.5 text-slate-700">
                                <span class="h-2 w-2 shrink-0 rounded-full" style="background-color:{{ $airline['color'] }}"></span>
                                <span class="truncate">{{ $airline['name'] }}</span>
                            </span>
                            <span class="shrink-0 font-medium text-slate-500">{{ $airline['share'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="admin-promo relative flex min-h-[220px] flex-col justify-between overflow-hidden rounded-xl p-5 text-white shadow-sm" aria-label="AirNova travel partner">
            <div class="absolute -right-5 top-2 rotate-[-18deg] text-white/25">
                <x-icon name="plane" class="h-36 w-36" />
            </div>
            <span class="relative z-10 inline-flex w-fit rounded-full bg-white/15 px-2.5 py-1 text-[9px] font-semibold uppercase tracking-[0.16em]">Fly beyond limits</span>
            <div class="relative z-10 text-center">
                <p class="text-2xl font-extrabold tracking-wide">AIRNOVA</p>
                <p class="text-sm font-semibold">Your Trusted Travel Partner</p>
                <p class="mt-1 text-[10px] text-blue-100">Fly Smart · Travel Better</p>
            </div>
        </section>
    </div>

    <div class="admin-dashboard-lower-grid mt-3 grid gap-3 xl:grid-cols-[1.55fr_1fr]">
        <section class="min-w-0 rounded-xl border border-[#dce5f2] bg-white shadow-sm" aria-labelledby="recent-bookings-heading">
            <div class="flex items-center justify-between gap-3 px-4 py-3">
                <h2 id="recent-bookings-heading" class="flex items-center gap-2 text-sm font-bold text-[#132c58]">
                    <x-icon name="ticket" class="h-4 w-4 text-[#176ae4]" />
                    Recent bookings
                </h2>
                <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-[#176ae4]">View all <x-icon name="arrow-right" class="h-3.5 w-3.5" /></span>
            </div>
            <div class="overflow-x-auto px-3 pb-3">
                <table class="w-full min-w-[690px] border-separate border-spacing-0 text-left text-[10px]">
                    <thead>
                        <tr class="bg-[#f5f8fd] text-[#31476d]">
                            <th class="rounded-l-lg px-2.5 py-2 font-semibold">#</th>
                            <th class="px-2.5 py-2 font-semibold">Customer</th>
                            <th class="px-2.5 py-2 font-semibold">Flight</th>
                            <th class="px-2.5 py-2 font-semibold">Route</th>
                            <th class="px-2.5 py-2 font-semibold">Booking Date</th>
                            <th class="px-2.5 py-2 font-semibold">Status</th>
                            <th class="rounded-r-lg px-2.5 py-2 text-center font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($recentBookings as $booking)
                            <tr x-show="!bookingQuery || $el.innerText.toLowerCase().includes(bookingQuery.toLowerCase())" class="text-slate-700 hover:bg-slate-50">
                                <td class="whitespace-nowrap px-2.5 py-2 font-semibold text-[#243a60]">{{ $booking['reference'] }}</td>
                                <td class="whitespace-nowrap px-2.5 py-2">{{ $booking['passenger'] }}</td>
                                <td class="whitespace-nowrap px-2.5 py-2">{{ $booking['flight'] }}</td>
                                <td class="whitespace-nowrap px-2.5 py-2">{{ $booking['route'] }}</td>
                                <td class="whitespace-nowrap px-2.5 py-2">{{ $booking['bookedAt'] }}</td>
                                <td class="whitespace-nowrap px-2.5 py-2">
                                    <span @class([
                                        'rounded-full px-2 py-1 text-[9px] font-semibold',
                                        'bg-emerald-100 text-emerald-700' => $booking['status'] === 'Confirmed',
                                        'bg-amber-100 text-amber-700' => $booking['status'] === 'Pending',
                                        'bg-rose-100 text-rose-700' => $booking['status'] === 'Cancelled',
                                    ])>{{ $booking['status'] }}</span>
                                </td>
                                <td class="px-2.5 py-2 text-center">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-blue-50 text-[#176ae4]" aria-label="Booking detail preview unavailable" title="Sample booking details">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-[#dce5f2] bg-white p-3.5 shadow-sm" aria-labelledby="system-overview-heading">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h2 id="system-overview-heading" class="flex items-center gap-2 text-sm font-bold text-[#132c58]">
                    <x-icon name="chart" class="h-4 w-4 text-[#176ae4]" />
                    System Overview
                </h2>
                <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-[#176ae4]">View Details <x-icon name="arrow-right" class="h-3.5 w-3.5" /></span>
            </div>
            <div class="grid grid-cols-2 gap-2">
                @foreach ($systemOverview as $item)
                    <article @class([
                        'rounded-lg border p-3 text-center',
                        'border-blue-100 bg-blue-50/80 text-blue-700' => $item['tone'] === 'blue',
                        'border-emerald-100 bg-emerald-50/80 text-emerald-700' => $item['tone'] === 'green',
                        'border-violet-100 bg-violet-50/80 text-violet-700' => $item['tone'] === 'violet',
                        'border-cyan-100 bg-cyan-50/80 text-cyan-700' => $item['tone'] === 'cyan',
                    ])>
                        <x-icon :name="$item['icon']" class="mx-auto h-5 w-5" />
                        <p class="mt-1.5 truncate text-sm font-bold text-[#1b315b]">{{ $item['value'] }}</p>
                        <p class="mt-0.5 truncate text-[9px] text-slate-500">{{ $item['label'] }}</p>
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

    <p class="mt-3 text-[10px] text-slate-500">Dashboard figures and bookings shown here are sample data. Live airline operations are not connected.</p>
</section>
@endsection
