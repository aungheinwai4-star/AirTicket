@extends('layouts.admin-dashboard')

@section('title', 'Add-Ons Management')

@section('content')
<section class="space-y-5" aria-labelledby="addons-heading">
    @include('dashboard.addons.partials.navigation')

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="addons-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
                <x-icon name="package-plus" class="h-6 w-6 text-blue-600" />Add-Ons Management
            </h1>
            <p class="mt-1 text-sm text-slate-500">Manage optional services for your passengers.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.addons.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                View all add-ons
            </a>
            <a href="{{ route('role.addons.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                <x-icon name="plus" class="h-4 w-4" />Add Add-on
            </a>
        </div>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Add-ons', 'value' => $totalAddons, 'icon' => 'package-plus', 'tone' => 'bg-blue-50 text-blue-700'],
            ['label' => 'Active Add-ons', 'value' => $activeAddons, 'icon' => 'check-circle', 'tone' => 'bg-emerald-50 text-emerald-700'],
            ['label' => 'Inactive Add-ons', 'value' => $inactiveAddons, 'icon' => 'clock-3', 'tone' => 'bg-rose-50 text-rose-700'],
            ['label' => 'Total Bookings', 'value' => number_format($totalBookings), 'icon' => 'chart', 'tone' => 'bg-violet-50 text-violet-700'],
        ] as $stat)
            <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-medium text-slate-500">{{ $stat['label'] }}</p>
                    <span @class(['flex h-10 w-10 items-center justify-center rounded-lg', $stat['tone']])>
                        <x-icon :name="$stat['icon']" class="h-5 w-5" />
                    </span>
                </div>
                <p class="mt-3 text-2xl font-bold text-[#18315d]">{{ $stat['value'] }}</p>
            </article>
        @endforeach
    </div>

    <div class="rounded-xl border border-slate-200 bg-white shadow-sm">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="font-bold text-[#18315d]">Popular Add-ons</h2>
                <p class="mt-0.5 text-xs text-slate-500">Most frequently selected services.</p>
            </div>
            <a href="{{ route('role.addons.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">View all</a>
        </header>
        <div class="divide-y divide-slate-100">
            @forelse ($popularAddons as $addon)
                <a href="{{ route('role.addons.show', ['addon' => $addon['id']]) }}" class="flex items-center gap-3 px-5 py-3.5 transition hover:bg-slate-50">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                        <x-icon name="package-plus" class="h-5 w-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-[#18315d]">{{ $addon['name'] }}</span>
                        <span class="text-xs text-slate-500">{{ $addon['type'] }}</span>
                    </span>
                    <span class="text-right">
                        <span class="block text-sm font-bold text-slate-700">{{ number_format($addon['bookings']) }}</span>
                        <span class="text-xs text-slate-500">bookings</span>
                    </span>
                </a>
            @empty
                <p class="px-5 py-8 text-center text-sm text-slate-500">No add-ons available yet.</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
