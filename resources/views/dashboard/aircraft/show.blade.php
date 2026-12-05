@extends('layouts.admin-dashboard')

@section('title', 'Aircraft Details')

@section('content')
<section class="space-y-5" aria-labelledby="aircraft-details-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.aircraft.index') }}" class="hover:text-blue-700">Aircraft Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Aircraft Details</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="aircraft-details-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="plane" class="h-6 w-6 text-blue-600" />Aircraft Details</h1>
            <p class="mt-1 text-sm text-slate-500">Complete information about this aircraft.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.aircraft.edit', ['aircraft' => $aircraft['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="pencil" class="h-4 w-4" />Edit Aircraft</a>
            <a href="{{ route('role.aircraft.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to List</a>
        </div>
    </header>
    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.45fr)_minmax(250px,.8fr)]">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="grid gap-5 sm:grid-cols-[minmax(180px,.8fr)_minmax(0,1.2fr)]">
                <div class="flex min-h-48 items-center justify-center overflow-hidden rounded-xl bg-sky-50">
                    @if ($aircraft['image'])
                        <img src="{{ asset('storage/'.$aircraft['image']) }}" alt="{{ $aircraft['name'] }}" class="h-full max-h-56 w-full object-cover">
                    @else
                        <span class="flex h-24 w-24 items-center justify-center rounded-full bg-white text-blue-600 shadow-sm"><x-icon name="plane" class="h-12 w-12" /></span>
                    @endif
                </div>
                <div>
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 class="text-xl font-bold text-[#18315d]">{{ $aircraft['name'] }}</h2>
                            <p class="mt-1 text-sm text-slate-500">{{ $aircraft['model'] }}</p>
                        </div>
                        <span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $aircraft['status'] === 'Active', 'bg-rose-100 text-rose-800' => $aircraft['status'] === 'Inactive'])>{{ $aircraft['status'] }}</span>
                    </div>
                    <dl class="mt-4 divide-y divide-slate-100 text-sm">
                        <div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Airline</dt><dd class="text-right font-medium text-slate-800">{{ $aircraft['airline'] }}</dd></div>
                        <div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Model</dt><dd class="text-right font-medium text-slate-800">{{ $aircraft['model'] }}</dd></div>
                        <div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Registration No.</dt><dd class="text-right font-medium text-slate-800">{{ $aircraft['registration_number'] }}</dd></div>
                        <div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Aircraft Type</dt><dd class="text-right font-medium text-slate-800">{{ $aircraft['aircraft_type'] }}</dd></div>
                        <div class="flex justify-between gap-3 py-2.5"><dt class="text-slate-500">Total Seats</dt><dd class="text-right font-medium text-slate-800">{{ $aircraft['total_seats'] }}</dd></div>
                    </dl>
                </div>
            </div>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="text-base font-bold text-[#18315d]">Additional Information</h2>
            <dl class="mt-3 divide-y divide-slate-100 text-sm">
                <div class="flex justify-between gap-3 py-3"><dt class="text-slate-500">Manufacturer</dt><dd class="text-right font-medium text-slate-800">{{ $aircraft['manufacturer'] ?: 'Not provided' }}</dd></div>
                <div class="flex justify-between gap-3 py-3"><dt class="text-slate-500">Range</dt><dd class="text-right font-medium text-slate-800">{{ $aircraft['range'] ?: 'Not provided' }}</dd></div>
                <div class="flex justify-between gap-3 py-3"><dt class="text-slate-500">Cruise Speed</dt><dd class="text-right font-medium text-slate-800">{{ $aircraft['cruise_speed'] ?: 'Not provided' }}</dd></div>
                <div class="flex justify-between gap-3 py-3"><dt class="text-slate-500">Website</dt><dd class="text-right font-medium text-slate-800">@if ($aircraft['website'])<a href="{{ $aircraft['website'] }}" target="_blank" rel="noopener noreferrer" class="break-all text-blue-700 hover:underline">{{ \Illuminate\Support\Str::limit(parse_url($aircraft['website'], PHP_URL_HOST), 30) }}</a>@else Not provided @endif</dd></div>
            </dl>
        </article>
    </div>
</section>
@endsection
