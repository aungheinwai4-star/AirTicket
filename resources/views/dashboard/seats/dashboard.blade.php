@extends('layouts.admin-dashboard')

@section('title', 'Seat Management')

@section('content')
<section class="space-y-5" aria-labelledby="seat-dashboard-heading">
    @include('dashboard.seats.partials.navigation')

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="seat-dashboard-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
                <x-icon name="seat" class="h-6 w-6 text-blue-600" />Seat Management Dashboard
            </h1>
            <p class="mt-1 text-sm text-slate-500">Manage seat layouts, availability, and configurations.</p>
        </div>
        <a href="{{ route('role.seats.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
            <x-icon name="plus" class="h-4 w-4" />Add Seat Layout
        </a>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Aircraft', 'value' => $totalAircraft, 'icon' => 'plane', 'tone' => 'bg-blue-50 text-blue-700'],
            ['label' => 'Total Seat Layouts', 'value' => $totalLayouts, 'icon' => 'layers', 'tone' => 'bg-indigo-50 text-indigo-700'],
            ['label' => 'Active Layouts', 'value' => $activeLayouts, 'icon' => 'check-circle', 'tone' => 'bg-emerald-50 text-emerald-700'],
            ['label' => 'Inactive Layouts', 'value' => $inactiveLayouts, 'icon' => 'clock-3', 'tone' => 'bg-rose-50 text-rose-700'],
        ] as $stat)
            <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                    <span @class(['flex h-10 w-10 items-center justify-center rounded-lg', $stat['tone']])><x-icon :name="$stat['icon']" class="h-5 w-5" /></span>
                </div>
                <p class="mt-3 text-2xl font-bold text-[#18315d]">{{ $stat['value'] }}</p>
            </article>
        @endforeach
    </div>

    <div class="grid gap-5 xl:grid-cols-[1.25fr_1fr_1fr]">
        <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="flex min-h-[230px] flex-col items-center justify-center bg-gradient-to-br from-blue-50 via-white to-sky-100 p-6 text-center">
                <x-icon name="plane" class="h-20 w-20 text-blue-600" />
                <p class="mt-4 font-bold text-[#18315d]">Seat Management Overview</p>
                <p class="mt-1 max-w-xs text-sm text-slate-500">Organize cabin layouts and configure every seat for your fleet.</p>
            </div>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-[#18315d]">Quick Actions</h2>
            <div class="mt-3 space-y-2">
                <a href="{{ route('role.seats.create') }}" class="flex min-h-11 items-center gap-3 rounded-lg bg-slate-50 px-3 text-sm font-semibold text-slate-700 transition hover:bg-blue-50 hover:text-blue-700">
                    <x-icon name="plus" class="h-5 w-5 text-blue-600" />Add Seat Layout
                </a>
                <a href="{{ route('role.seats.index') }}" class="flex min-h-11 items-center gap-3 rounded-lg bg-slate-50 px-3 text-sm font-semibold text-slate-700 transition hover:bg-blue-50 hover:text-blue-700">
                    <x-icon name="layers" class="h-5 w-5 text-blue-600" />Manage Seat Map
                </a>
                <a href="{{ route('role.seats.rules') }}" class="flex min-h-11 items-center gap-3 rounded-lg bg-slate-50 px-3 text-sm font-semibold text-slate-700 transition hover:bg-blue-50 hover:text-blue-700">
                    <x-icon name="settings" class="h-5 w-5 text-blue-600" />Set Seat Rules
                </a>
            </div>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <header class="flex items-center justify-between gap-2">
                <h2 class="font-bold text-[#18315d]">Popular Aircraft</h2>
                <a href="{{ route('role.seats.index') }}" class="text-xs font-semibold text-blue-700 hover:underline">View all</a>
            </header>
            <div class="mt-3 divide-y divide-slate-100">
                @forelse ($popularAircraft as $aircraft)
                    <div class="flex items-center justify-between gap-3 py-3">
                        <span class="flex min-w-0 items-center gap-2">
                            <x-icon name="plane" class="h-4 w-4 shrink-0 text-blue-600" />
                            <span class="truncate text-sm font-medium text-slate-700">{{ $aircraft['name'] }}</span>
                        </span>
                        <span class="whitespace-nowrap text-xs text-slate-500">{{ $aircraft['layouts'] }} layouts</span>
                    </div>
                @empty
                    <p class="py-6 text-sm text-slate-500">No seat layouts yet.</p>
                @endforelse
            </div>
        </article>
    </div>
</section>
@endsection
