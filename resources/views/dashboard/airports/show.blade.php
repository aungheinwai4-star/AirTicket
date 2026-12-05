@extends('layouts.admin-dashboard')

@section('title', 'Airport Details')

@section('content')
<section class="space-y-5" aria-labelledby="airport-details-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.airports.index') }}" class="hover:text-blue-700">Airport Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Airport Details</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="airport-details-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="map-pin" class="h-6 w-6 text-blue-600" />Airport Details</h1>
            <p class="mt-1 text-sm text-slate-500">View airport information.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.airports.edit', ['airport' => $airport['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="pencil" class="h-4 w-4" />Edit Airport</a>
            <a href="{{ route('role.airports.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back</a>
        </div>
    </header>
    <div class="grid gap-5 lg:grid-cols-[minmax(220px,.7fr)_minmax(0,1.5fr)]">
        <div class="flex min-h-60 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-sky-50 p-5">
            <span class="flex h-28 w-28 items-center justify-center rounded-full bg-white text-blue-600 shadow-sm"><x-icon name="map-pin" class="h-14 w-14" /></span>
        </div>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <dl class="grid gap-x-6 text-sm sm:grid-cols-[minmax(130px,.55fr)_minmax(0,1.45fr)]">
                <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Airport Name</dt><dd class="border-b border-slate-100 py-3 font-semibold text-slate-800">{{ $airport['name'] }}</dd>
                <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">IATA Code</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $airport['iata_code'] }}</dd>
                <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">ICAO Code</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $airport['icao_code'] }}</dd>
                <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Country</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $airport['country'] }}</dd>
                <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">City</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $airport['city'] }}</dd>
                <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Address</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $airport['address'] }}</dd>
                <dt class="py-3 font-semibold text-slate-500">Status</dt><dd class="py-3"><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $airport['status'] === 'Active', 'bg-rose-100 text-rose-800' => $airport['status'] === 'Inactive'])>{{ $airport['status'] }}</span></dd>
            </dl>
        </article>
    </div>
</section>
@endsection
