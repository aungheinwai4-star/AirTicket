@extends('layouts.admin-dashboard')

@section('title', 'Fare Management')

@section('content')
<section class="space-y-5" aria-labelledby="fare-dashboard-heading">
    @include('dashboard.fares.partials.navigation')

    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 id="fare-dashboard-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Fare Management</h1>
            <p class="mt-1 text-sm text-slate-500">Manage airline fares, pricing rules, and promotions in one place.</p>
        </div>
        <a href="{{ route('role.fares.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
            <x-icon name="plus" class="h-4 w-4" />Add New Fare
        </a>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Fares', 'value' => $totalFares, 'icon' => 'ticket', 'tone' => 'bg-blue-50 text-blue-700'],
            ['label' => 'Active Fares', 'value' => $activeFares, 'icon' => 'check-circle', 'tone' => 'bg-emerald-50 text-emerald-700'],
            ['label' => 'Inactive Fares', 'value' => $inactiveFares, 'icon' => 'clock-3', 'tone' => 'bg-amber-50 text-amber-700'],
            ['label' => 'Total Revenue', 'value' => '$'.number_format($totalRevenue, 2), 'icon' => 'chart', 'tone' => 'bg-violet-50 text-violet-700'],
        ] as $stat)
            <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg {{ $stat['tone'] }}"><x-icon :name="$stat['icon']" class="h-4 w-4" /></span>
                </div>
                <p class="mt-3 text-2xl font-bold tracking-tight text-[#122b56]">{{ $stat['value'] }}</p>
            </article>
        @endforeach
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.4fr_0.85fr]">
        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-bold text-[#18315d]">Popular Routes</h2>
                    <p class="mt-1 text-xs text-slate-500">Routes with fares currently configured.</p>
                </div>
                <a href="{{ route('role.fares.index') }}" class="text-sm font-semibold text-blue-700 hover:text-blue-800">View all</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($popularRoutes as $route)
                    <div class="flex items-center justify-between gap-4 px-5 py-4">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700"><x-icon name="plane" class="h-5 w-5" /></span>
                            <div class="min-w-0">
                                <p class="font-semibold text-[#18315d]">{{ $route['route'] }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $route['fares'] }} {{ \Illuminate\Support\Str::plural('fare', $route['fares']) }} configured</p>
                            </div>
                        </div>
                        <p class="shrink-0 text-sm font-bold text-slate-800">From ${{ number_format($route['price'], 2) }}</p>
                    </div>
                @empty
                    <p class="px-5 py-10 text-center text-sm text-slate-500">No fares have been added yet.</p>
                @endforelse
            </div>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-[#18315d]">Quick Actions</h2>
            <p class="mt-1 text-xs text-slate-500">Jump straight to a fare management task.</p>
            <div class="mt-4 space-y-2">
                @foreach ([
                    ['label' => 'Create a new fare', 'description' => 'Add a route and cabin price', 'route' => 'role.fares.create', 'icon' => 'plus'],
                    ['label' => 'Configure fare rules', 'description' => 'Baggage, changes, and refunds', 'route' => 'role.fares.rules', 'icon' => 'settings'],
                    ['label' => 'Manage discounts', 'description' => 'Create and review promotions', 'route' => 'role.fares.discounts', 'icon' => 'tag'],
                    ['label' => 'Set seasonal pricing', 'description' => 'Adjust fares for travel seasons', 'route' => 'role.fares.seasons', 'icon' => 'calendar-days'],
                ] as $action)
                    <a href="{{ route($action['route']) }}" class="group flex items-center gap-3 rounded-lg border border-slate-100 p-3 transition hover:border-blue-200 hover:bg-blue-50/60">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-50 text-slate-600 group-hover:bg-white group-hover:text-blue-700"><x-icon :name="$action['icon']" class="h-4 w-4" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold text-slate-800">{{ $action['label'] }}</span>
                            <span class="mt-0.5 block text-xs text-slate-500">{{ $action['description'] }}</span>
                        </span>
                        <x-icon name="arrow-right" class="h-4 w-4 text-slate-400 group-hover:text-blue-600" />
                    </a>
                @endforeach
            </div>
        </article>
    </div>
</section>
@endsection
