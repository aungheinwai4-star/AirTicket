<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Dashboard') - AIRNOVA Airlines</title>
    <script>
        (function () {
            const dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            document.documentElement.classList.toggle('dark', dark);
        }());
    </script>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="icon" type="image/png" href="{{ asset('rbac-logo.png') }}?v=1">
    <style>
        .admin-dashboard-body { background: #f3f6fc; }
        .admin-dashboard-sidebar { position: fixed; inset: 0 auto 0 0; width: 220px; transform: translateX(-100%); background: #0b234c; }
        .admin-dashboard-sidebar[data-open="true"] { transform: translateX(0); }
        .admin-dashboard-main { min-height: 100vh; }
        .admin-dashboard-main > main h1,
        .admin-dashboard-main > main h2.text-lg.font-semibold.tracking-tight.text-slate-900,
        .admin-dashboard-main > main h2.text-xl.font-semibold.text-slate-900,
        .admin-dashboard-main > main h2.truncate.text-lg.font-semibold.text-slate-900,
        .admin-dashboard-main > main > section > div.surface-card > h2.text-lg.font-semibold.text-slate-900 {
            font-size: 1.5rem;
        }
        .admin-dashboard-search { background: #f0f3f9; }
        .seat-map-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .seat-map-workspace { grid-template-columns: minmax(0, 1fr); }
        .seat-map-workspace > aside { order: 1; }
        .seat-map-workspace > .seat-map-panel { order: 2; }
        .seat-map-grid { display: grid; grid-template-columns: 2.5rem repeat(3, 2.5rem) 1.5rem repeat(3, 2.5rem); column-gap: .5rem; row-gap: .5rem; }
        .seat-map-stat-card {
            border-color: #e2e8f0;
            background: linear-gradient(140deg, #fff 20%, #f8fbff);
            box-shadow: 0 3px 10px rgb(15 23 42 / 0.045);
            transition: border-color 160ms ease, box-shadow 160ms ease, transform 160ms ease;
        }
        .seat-map-stat-card:hover {
            transform: translateY(-1px);
            border-color: #bfdbfe;
            box-shadow: 0 8px 18px rgb(37 99 235 / 0.09);
        }
        .seat-map-panel {
            overflow: hidden;
            border-color: #dce7f5;
            background: linear-gradient(145deg, #fff, #f8fbff);
            box-shadow: 0 12px 28px rgb(30 64 175 / 0.07);
        }
        .seat-map-aircraft-shell {
            border: 1px solid #dbeafe;
            background: radial-gradient(ellipse at 50% 4%, #fff 0%, #eff6ff 42%, #dbeafe 100%);
        }
        .seat-map-wing-overlay {
            clip-path: polygon(0 24%, 39% 0, 50% 30%, 61% 0, 100% 24%, 100% 70%, 58% 48%, 50% 100%, 42% 48%, 0 70%);
            background: linear-gradient(90deg, #dbeafe 0%, #bfdbfe 42%, #eff6ff 50%, #bfdbfe 58%, #dbeafe 100%);
            opacity: .7;
        }
        .seat-map-cabin-shell {
            border-color: rgb(219 234 254 / .9);
            border-radius: 18px 18px 12px 12px;
            background: rgb(255 255 255 / .65);
        }
        .seat-map-cabin-scroll { max-height: min(68vh, 720px); overflow: auto; scrollbar-width: thin; }
        .seat-map-seat {
            height: 2.5rem;
            width: 2.5rem;
            border: 1px solid #cbd5e1;
            background: linear-gradient(180deg, #fff, #f8fafc);
            color: #1e40af;
            box-shadow: 0 2px 5px rgb(15 23 42 / 0.1);
            transition: filter 140ms ease, box-shadow 140ms ease, transform 140ms ease, border-color 140ms ease;
        }
        .seat-map-seat:hover { transform: translateY(-2px); filter: brightness(1.05); }
        .seat-map-seat:active { transform: scale(.94); }
        .seat-map-seat[data-seat-state="held"] {
            border-color: #1d4ed8;
            background: linear-gradient(180deg, #38bdf8, #2563eb);
            color: #fff;
            box-shadow: 0 2px 5px rgb(15 23 42 / 0.2);
        }
        .seat-map-seat[data-seat-state="booked"] {
            border-color: #94a3b8;
            background: linear-gradient(180deg, #cbd5e1, #94a3b8);
            color: #475569;
            box-shadow: 0 2px 5px rgb(15 23 42 / 0.14);
        }
        .seat-map-seat[data-seat-state="blocked"] {
            border-color: #bfdbfe;
            background: repeating-linear-gradient(135deg, #dbeafe 0, #dbeafe 6px, #bfdbfe 6px, #bfdbfe 12px);
            color: #3b82f6;
            box-shadow: none;
        }
        .seat-map-unavailable-swatch {
            background: repeating-linear-gradient(135deg, #dbeafe 0, #dbeafe 4px, #bfdbfe 4px, #bfdbfe 8px);
        }
        .seat-map-status-swatch {
            display: flex;
            height: 2rem;
            width: 2.75rem;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            border: 1px solid #cbd5e1;
            border-radius: .5rem;
            background: linear-gradient(180deg, #fff, #f8fafc);
            color: #1e40af;
            box-shadow: 0 2px 5px rgb(15 23 42 / 0.1);
        }
        .seat-map-status-available {
            height: 2.75rem;
            width: 2.75rem;
            color: #1e40af;
        }
        .seat-map-status-held { border-color: #1d4ed8; background: linear-gradient(180deg, #38bdf8, #2563eb); color: #fff; }
        .seat-map-status-booked { border-color: #94a3b8; background: linear-gradient(180deg, #cbd5e1, #94a3b8); color: #475569; }
        .seat-map-status-blocked { border-color: #bfdbfe; background: repeating-linear-gradient(135deg, #dbeafe 0, #dbeafe 6px, #bfdbfe 6px, #bfdbfe 12px); box-shadow: none; }
        .seat-map-legend-option[aria-pressed="true"] {
            border-color: #93c5fd;
            background: linear-gradient(100deg, #eff6ff, #f8fbff);
            box-shadow: inset 3px 0 #3b82f6, 0 3px 8px rgb(37 99 235 / 0.08);
        }
        .seat-map-primary-action { box-shadow: 0 6px 14px rgb(37 99 235 / 0.24); }
        @media (min-width: 560px) {
            .seat-map-summary-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }
        }
        @media (min-width: 1024px) {
            .seat-map-workspace { grid-template-columns: 280px minmax(0, 1fr); }
        }
        @media (max-width: 559px) {
            .seat-map-grid { grid-template-columns: 1.65rem repeat(3, 2.25rem) 1.1rem repeat(3, 2.25rem); column-gap: .25rem; row-gap: .35rem; }
            .seat-map-seat { height: 2rem; width: 2.1rem; }
        }
        .admin-dashboard-nav {
            min-height: 0;
            scrollbar-width: none;
        }
        .admin-dashboard-nav::-webkit-scrollbar { display: none; }
        .admin-dashboard-stat-grid, .admin-dashboard-feature-grid, .admin-dashboard-lower-grid { display: grid; gap: .75rem; }
        .admin-dashboard-stat-grid { grid-template-columns: repeat(1, minmax(0, 1fr)); }
        .admin-dashboard-feature-grid, .admin-dashboard-lower-grid { grid-template-columns: minmax(0, 1fr); }
        .admin-dashboard-main > main {
            max-width: 1380px;
        }
        .admin-kpi-card {
            min-height: 104px;
            padding: 0.75rem 1rem;
        }
        .admin-kpi-card .admin-kpi-icon {
            height: 1.75rem;
            width: 1.75rem;
        }
        .admin-kpi-card .admin-kpi-value {
            margin-top: .25rem;
            font-size: 1.2rem;
        }
        .admin-kpi-card .admin-kpi-change {
            margin-top: .2rem;
        }
        .admin-summary-kpi {
            display: grid;
            grid-template-columns: 2.25rem minmax(0, 1fr);
            align-items: center;
            min-height: 78px;
            gap: .55rem;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #fff;
            padding: .55rem .75rem;
            box-shadow: 0 4px 12px rgb(15 23 42 / 0.055);
        }
        .admin-summary-kpi .admin-kpi-icon {
            height: 2.25rem;
            width: 2.25rem;
        }
        .admin-summary-kpi p:first-of-type {
            font-size: 10px;
        }
        .admin-summary-kpi p:nth-of-type(2) {
            margin-top: 0.15rem;
            font-size: 1.05rem;
            line-height: 1.1;
        }
        .admin-summary-kpi p:last-of-type {
            margin-top: 0.35rem;
            font-size: 9px;
        }
        .admin-summary-kpi[data-tone="blue"] .admin-kpi-icon {
            background: #eaf2ff;
            color: #2563eb;
        }
        .admin-summary-kpi[data-tone="teal"] .admin-kpi-icon {
            background: #ecfdf5;
            color: #10b981;
        }
        .admin-summary-kpi[data-tone="amber"] .admin-kpi-icon {
            background: #fff7ed;
            color: #f97316;
        }
        .admin-summary-kpi[data-tone="violet"] .admin-kpi-icon {
            background: #f3e8ff;
            color: #8b5cf6;
        }
        .admin-passenger-chart-grid {
            grid-template-columns: minmax(0, 1.55fr) minmax(260px, .75fr);
        }
        .admin-passenger-chart-grid > :nth-child(3) {
            grid-column: 1 / -1;
        }
        @media (min-width: 1280px) {
            .admin-passenger-chart-grid {
                grid-template-columns: minmax(0, 1.35fr) minmax(220px, .85fr) minmax(220px, .85fr);
            }
            .admin-passenger-chart-grid > :nth-child(3) {
                grid-column: auto;
            }
        }
        @media (max-width: 767px) {
            .admin-passenger-chart-grid {
                grid-template-columns: minmax(0, 1fr);
            }
        }
        .admin-kpi-card[data-tone="blue"] { background: linear-gradient(135deg, #3b82f6, #38bdf8); }
        .admin-kpi-card[data-tone="teal"] { background: linear-gradient(135deg, #14b8a6, #34d399); }
        .admin-kpi-card[data-tone="amber"] { background: linear-gradient(135deg, #f59e0b, #fdba74); }
        .admin-kpi-card[data-tone="violet"] { background: linear-gradient(135deg, #7c3aed, #a78bfa); }
        .admin-promo { background: linear-gradient(135deg, #4c9cf5, #247bdc 55%, #153b80); }
        .admin-management-page {
            width: 100%;
            max-width: 1380px;
            margin-inline: auto;
        }
        .admin-management-page > nav {
            font-size: 0.75rem;
            line-height: 1rem;
        }
        .admin-management-page > header {
            margin-bottom: 0.75rem;
        }
        .admin-management-page > header h1,
        .admin-management-page > header h2 {
            font-size: 1.5rem;
            line-height: 2rem;
            font-weight: 700;
        }
        .admin-management-page > header p {
            font-size: 0.875rem;
            line-height: 1.25rem;
        }
        .admin-filter-bar {
            width: 100%;
            min-height: 112px;
            align-items: center;
            border-radius: 12px;
            border-color: #e2e8f0;
            background: #fff;
            box-shadow: 0 5px 16px rgb(15 23 42 / 0.045);
            padding: 1.25rem;
        }
        .admin-filter-bar input,
        .admin-filter-bar select {
            min-height: 48px;
            border-radius: 8px;
        }
        .passenger-filter-bar {
            min-height: 72px;
            align-items: end;
            padding: .75rem;
        }
        .passenger-filter-bar input,
        .passenger-filter-bar select,
        .passenger-filter-bar button,
        .passenger-filter-bar a {
            min-height: 42px;
        }
        .admin-filter-bar .admin-filter-reset,
        .admin-filter-bar .admin-filter-submit {
            min-height: 48px;
        }
        .admin-data-panel {
            width: 100%;
            border-radius: 12px;
            border-color: #e2e8f0;
            box-shadow: 0 5px 16px rgb(15 23 42 / 0.045);
        }
        .admin-data-panel table {
            font-size: 0.875rem;
        }
        .admin-data-panel th {
            padding-top: 0.65rem;
            padding-bottom: 0.65rem;
            white-space: nowrap;
        }
        .admin-data-panel td {
            padding-top: 0.65rem;
            padding-bottom: 0.65rem;
        }
        @media (min-width: 640px) {
            .admin-dashboard-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (min-width: 1024px) {
            .admin-dashboard-sidebar { transform: translateX(0); }
            .admin-dashboard-main { margin-left: 220px; }
            .admin-dashboard-stat-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .admin-dashboard-lower-grid { grid-template-columns: 1.55fr 1fr; }
        }
        @media (min-width: 1280px) {
            .admin-dashboard-stat-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .admin-dashboard-feature-grid { grid-template-columns: 1.4fr 1fr .95fr; }
            .admin-dashboard-lower-grid { grid-template-columns: 1.55fr 1fr; }
        }
    </style>
</head>
<body class="admin-dashboard-body min-h-screen font-sans text-slate-900 antialiased">
    <div
        x-data="{
            sidebarOpen: false,
            profileOpen: false,
            bookingQuery: '',
            closeSidebar() {
                this.sidebarOpen = false;
                this.$nextTick(() => this.$refs.sidebarToggle.focus());
            }
        }"
        @keydown.escape.window="if (profileOpen) profileOpen = false; else if (sidebarOpen) closeSidebar()"
        class="min-h-screen"
    >
        <div x-cloak x-show="sidebarOpen" x-transition.opacity @click="closeSidebar()" class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden" aria-hidden="true"></div>

        @php
            $navigationUser = auth()->user();
            $navigationRoles = $availableRoles ?? \App\Support\AdminDashboardAccess::assignedRoles($navigationUser);
            $navigationRole = $activeRole ?? $navigationRoles->firstWhere('id', session('active_role_id')) ?? $navigationRoles->first();
            $navigationRoleSlug = $navigationRole
                ? (($roleSlugs ?? [])[$navigationRole->getKey()] ?? \App\Support\AdminDashboardAccess::slugFor($navigationRole))
                : null;
            $roleRouteParameters = $navigationRoleSlug ? ['roleSlug' => $navigationRoleSlug] : [];

            $adminNavigation = [
                ['label' => 'Dashboard', 'icon' => 'layout-dashboard', 'href' => $navigationRoleSlug ? route('role.dashboard', $roleRouteParameters) : route('dashboard')],
                ['label' => 'Passenger Management', 'icon' => 'users', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.passengers.index', $roleRouteParameters) : null],
                ['label' => 'Airline Management', 'icon' => 'plane', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.airlines.index', $roleRouteParameters) : null],
                ['label' => 'Airport Management', 'icon' => 'map-pin', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.airports.index', $roleRouteParameters) : null],
                ['label' => 'Aircraft Management', 'icon' => 'plane', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.aircraft.index', $roleRouteParameters) : null],
                ['label' => 'Flight Management', 'icon' => 'calendar-days', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.flights.index', $roleRouteParameters) : null],
                ['label' => 'Fare Management', 'icon' => 'tag', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.fares.dashboard', $roleRouteParameters) : null],
                ['label' => 'Seat Management', 'icon' => 'seat', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.seats.index', $roleRouteParameters) : null],
                ['label' => 'ADD-ONS Management', 'icon' => 'package-plus', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.addons.index', $roleRouteParameters) : null],
                ['label' => 'Booking Management', 'icon' => 'ticket', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.bookings.index', $roleRouteParameters) : null],
                ['label' => 'Cancellation Management', 'icon' => 'x', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.cancellations.index', $roleRouteParameters) : null],
                ['label' => 'User Management', 'icon' => 'users-round', 'href' => $navigationRoleSlug && $navigationUser->can('manage users') ? route('role.users.index', $roleRouteParameters) : null],
                ['label' => 'Payment Management', 'icon' => 'credit-card', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.payments.index', $roleRouteParameters) : null],
                ['label' => 'Refund Management', 'icon' => 'wallet', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.refunds.index', $roleRouteParameters) : null],
                ['label' => 'E-Ticket Management', 'icon' => 'ticket', 'href' => $navigationRoleSlug && $navigationUser->can('manage flights') ? route('role.etickets.index', $roleRouteParameters) : null],
                ['label' => 'Reports', 'icon' => 'chart', 'href' => null],
                ['label' => 'Settings', 'icon' => 'settings', 'href' => $navigationRoleSlug ? route('role.profile', $roleRouteParameters) : route('profile.edit')],
            ];
        @endphp

        @php
            $compactAdminHeader = $__env->hasSection('compact-admin-header');
        @endphp

        <aside
            id="admin-sidebar"
            class="admin-dashboard-sidebar fixed inset-y-0 left-0 z-50 flex w-[220px] -translate-x-full flex-col text-white shadow-xl transition-transform duration-200 lg:translate-x-0"
            :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full lg:translate-x-0': !sidebarOpen }"
            :data-open="sidebarOpen ? 'true' : 'false'"
            aria-label="Admin navigation"
        >
            <a href="{{ route('home') }}" class="flex h-16 shrink-0 flex-col justify-center border-b border-white/10 px-6">
                <div class="w-fit">
                    <span class="flex items-center gap-2">
                        <svg class="h-9 w-9 text-[#1683ff]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z"/>
                        </svg>
                        <span class="text-xl font-extrabold tracking-wide">AIRNOVA</span>
                    </span>
                    <span class="ml-10 mt-0.5 block text-[10px] tracking-[0.18em] text-blue-200">FLY BEYOND LIMITS</span>
                </div>
            </a>

            <nav class="admin-dashboard-nav flex-1 space-y-1 overflow-y-auto px-2.5 py-4" aria-label="Airline management">
                @foreach ($adminNavigation as $item)
                    @if (in_array($item['label'], ['Reports', 'Settings'], true))
                        <div class="mx-2 my-3 border-t border-white/15"></div>
                    @endif
                    @if ($item['href'])
                        @php
                            $isActive = match ($item['label']) {
                                'Dashboard' => request()->routeIs('dashboard', 'role.dashboard'),
                                'User Management' => request()->routeIs('role.users.*'),
                                'Airline Management' => request()->routeIs('role.airlines.*', 'airlines.*'),
                                'Airport Management' => request()->routeIs('role.airports.*'),
                                'Aircraft Management' => request()->routeIs('role.aircraft.*'),
                                'Flight Management' => request()->routeIs('role.flights.*'),
                                'Fare Management' => request()->routeIs('role.fares.*'),
                                'Seat Management' => request()->routeIs('role.seats.*'),
                                'ADD-ONS Management' => request()->routeIs('role.addons.*'),
                                'Booking Management' => request()->routeIs('role.bookings.*'),
                                'Cancellation Management' => request()->routeIs('role.cancellations.*'),
                                'Passenger Management' => request()->routeIs('role.passengers.*'),
                                'Payment Management' => request()->routeIs('role.payments.*'),
                                'Refund Management' => request()->routeIs('role.refunds.*'),
                                'E-Ticket Management' => request()->routeIs('role.etickets.*'),
                                'Settings' => request()->routeIs('role.profile', 'profile.*'),
                                default => false,
                            };
                        @endphp
                        <a
                            href="{{ $item['href'] }}"
                            @click="closeSidebar()"
                            @if ($isActive) style="background-color:#1475f7;color:#fff;" aria-current="page" @endif
                            @class([
                                'flex min-h-10 items-center gap-3 rounded-lg px-3 text-[12px] font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300',
                                'text-white shadow-md shadow-blue-950/30' => $isActive,
                                'text-blue-50 hover:bg-white/10' => !$isActive,
                            ])
                        >
                            <x-icon :name="$item['icon']" class="h-[17px] w-[17px] shrink-0" />
                            <span class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @else
                        <span class="flex min-h-10 items-center gap-3 rounded-lg px-3 text-[12px] font-medium text-blue-50/90" aria-disabled="true" title="Coming soon">
                            <x-icon :name="$item['icon']" class="h-[17px] w-[17px] shrink-0" />
                            <span class="truncate">{{ $item['label'] }}</span>
                        </span>
                    @endif
                @endforeach
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex min-h-10 w-full items-center gap-3 rounded-lg px-3 text-left text-[12px] font-medium text-blue-50/90 transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-300">
                        <x-icon name="log-out" class="h-[17px] w-[17px] shrink-0" />
                        Logout
                    </button>
                </form>
            </nav>
        </aside>

        <div class="admin-dashboard-main min-h-screen lg:ml-[220px]">
            <header @class([
                'sticky top-0 z-30 flex items-center border-b border-slate-200/80 bg-white/95 shadow-sm backdrop-blur',
                'h-12 gap-3 px-5' => $compactAdminHeader,
                'h-16 gap-4 px-4 sm:px-6 lg:px-7' => !$compactAdminHeader,
            ])>
                <button
                    type="button"
                    x-ref="sidebarToggle"
                    id="admin-sidebar-toggle"
                    @click="sidebarOpen = !sidebarOpen"
                    @class([
                        'flex shrink-0 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 lg:hidden',
                        'h-8 w-8' => $compactAdminHeader,
                        'h-9 w-9' => !$compactAdminHeader,
                    ])
                    :aria-label="sidebarOpen ? 'Close admin navigation' : 'Open admin navigation'"
                    :aria-expanded="sidebarOpen"
                    aria-controls="admin-sidebar"
                >
                    <svg x-show="!sidebarOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-cloak x-show="sidebarOpen" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </button>
                <div @class([
                    'admin-dashboard-search flex w-full items-center rounded-full text-slate-400',
                    'max-w-[110px] gap-2 px-2 py-0.5' => $compactAdminHeader,
                    'max-w-[125px] gap-2 px-2.5 py-1' => !$compactAdminHeader,
                ]) style="width: {{ $compactAdminHeader ? '110px' : '125px' }}; max-width: 100%;">
                    <x-icon name="search" class="h-3.5 w-3.5 shrink-0" />
                    <input type="search" x-model="bookingQuery" @class([
                        'w-full border-0 bg-transparent text-slate-700 outline-none placeholder:text-slate-400 focus:ring-0',
                        'text-[11px]' => $compactAdminHeader,
                        'text-xs' => !$compactAdminHeader,
                    ]) placeholder="{{ $compactAdminHeader ? 'Search...' : 'Search bookings...' }}" aria-label="Search bookings">
                </div>
                <div @class([
                    'ml-auto flex items-center',
                    'gap-2.5' => $compactAdminHeader,
                    'gap-4 sm:gap-6' => !$compactAdminHeader,
                ])>
                    <button
                        type="button"
                        x-data="{ dark: document.documentElement.dataset.theme === 'dark' }"
                        @click="dark = !dark; document.documentElement.dataset.theme = dark ? 'dark' : 'light'; document.documentElement.classList.toggle('dark', dark); localStorage.setItem('theme', dark ? 'dark' : 'light')"
                        :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'"
                        class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-600 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                    >
                        <x-icon name="moon" x-cloak x-show="!dark" class="h-6 w-6" />
                        <x-icon name="sun" x-cloak x-show="dark" class="h-6 w-6" />
                    </button>
                    <div class="relative" @click.outside="profileOpen = false">
                        <button
                            type="button"
                            @click="profileOpen = !profileOpen"
                            :aria-expanded="profileOpen"
                            aria-haspopup="true"
                            class="inline-flex items-center gap-2 rounded-xl py-1.5 pl-1 pr-1.5 text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                        >
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-base font-semibold text-indigo-600">
                                {{ strtoupper(substr(auth()->user()->first_name ?: auth()->user()->name ?: auth()->user()->email, 0, 1)) }}
                            </span>
                            <span class="max-w-24 truncate text-base font-medium">{{ auth()->user()->first_name ?: auth()->user()->name ?: 'Admin' }}</span>
                            <x-icon name="chevron-down" class="h-5 w-5 shrink-0 text-slate-500" />
                        </button>
                        <div
                            x-cloak
                            x-show="profileOpen"
                            x-transition.origin.top.right
                            class="absolute right-0 z-50 mt-2 w-80 max-w-[calc(100vw-1rem)] rounded-2xl border border-slate-200 bg-white p-3 shadow-xl"
                        >
                            <div class="px-3 py-2">
                                <p class="truncate text-base font-semibold text-slate-800">{{ auth()->user()->first_name ?: auth()->user()->name ?: 'Admin' }}</p>
                                <p class="truncate text-sm text-slate-500">{{ auth()->user()->email }}</p>
                            </div>
                            <div class="my-2 border-t border-slate-100"></div>
                            <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-base text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                                <x-icon name="user-round" class="h-5 w-5" />
                                <span>My profile</span>
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left text-base text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                                    <x-icon name="log-out" class="h-5 w-5" />
                                    <span>Sign out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main @class([
                'mx-auto max-w-[1500px]',
                'px-5 py-3' => $compactAdminHeader,
                'px-4 py-5 sm:px-6 lg:px-7' => !$compactAdminHeader,
            ])>
                @if (session('success'))
                    <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('success') }}
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
                @isset($slot)
                    {{ $slot }}
                @endisset
            </main>
        </div>
    </div>
    @yield('scripts')
</body>
</html>
