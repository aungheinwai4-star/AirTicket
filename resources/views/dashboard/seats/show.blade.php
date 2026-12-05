@extends('layouts.admin-dashboard')

@section('title', 'Seat Layout Details')

@section('content')
<section class="space-y-5" aria-labelledby="seat-layout-details-heading">
    @include('dashboard.seats.partials.navigation')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.seats.dashboard') }}" class="hover:text-blue-700">Seat Management</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.seats.index') }}" class="hover:text-blue-700">Seat List</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">{{ $layout['layout_name'] }}</span>
    </nav>

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="seat-layout-details-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Seat Layout Details</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $layout['layout_name'] }} · {{ $layout['aircraft_type'] }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.seats.map', ['layout' => $layout['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="seat" class="h-4 w-4" />Manage Seat Map</a>
            <a href="{{ route('role.seats.edit', ['layout' => $layout['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><x-icon name="pencil" class="h-4 w-4" />Edit Layout</a>
            <a href="{{ route('role.seats.delete.confirm', ['layout' => $layout['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-rose-200 bg-white px-4 text-sm font-semibold text-rose-700 hover:bg-rose-50"><x-icon name="trash-2" class="h-4 w-4" />Delete</a>
        </div>
    </header>

    @php($seatCounts = array_count_values($layout['seat_map']))
    <div class="grid gap-5 lg:grid-cols-[minmax(220px,.7fr)_minmax(0,1.3fr)]">
        <div class="flex min-h-64 flex-col items-center justify-center rounded-xl border border-slate-200 bg-gradient-to-b from-slate-50 to-blue-50 p-5 text-center">
            <span class="flex h-24 w-24 items-center justify-center rounded-full bg-white text-blue-600 shadow-sm"><x-icon name="plane" class="h-14 w-14" /></span>
            <p class="mt-4 font-bold text-[#18315d]">{{ $layout['aircraft_type'] }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $layout['airline'] }}</p>
        </div>
        <dl class="grid gap-x-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
            <div class="border-b border-slate-100 py-3"><dt class="text-xs text-slate-500">Airline</dt><dd class="mt-1 font-semibold text-slate-800">{{ $layout['airline'] }}</dd></div>
            <div class="border-b border-slate-100 py-3"><dt class="text-xs text-slate-500">Aircraft Type</dt><dd class="mt-1 font-semibold text-slate-800">{{ $layout['aircraft_type'] }}</dd></div>
            <div class="border-b border-slate-100 py-3"><dt class="text-xs text-slate-500">Layout Name</dt><dd class="mt-1 font-semibold text-slate-800">{{ $layout['layout_name'] }}</dd></div>
            <div class="border-b border-slate-100 py-3"><dt class="text-xs text-slate-500">Total Seats</dt><dd class="mt-1 font-semibold text-slate-800">{{ number_format($layout['total_seats']) }}</dd></div>
            <div class="border-b border-slate-100 py-3"><dt class="text-xs text-slate-500">Cabin Classes</dt><dd class="mt-1 font-semibold text-slate-800">{{ implode(', ', $layout['cabins']) }}</dd></div>
            <div class="border-b border-slate-100 py-3"><dt class="text-xs text-slate-500">Status</dt><dd class="mt-1 font-semibold {{ $layout['status'] === 'Active' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $layout['status'] }}</dd></div>
            <div class="py-3 sm:col-span-2">
                <dt class="text-xs text-slate-500">Seat map configuration</dt>
                <dd class="mt-2 flex flex-wrap gap-2">
                    @foreach (['Economy', 'Business', 'First Class', 'Unavailable', 'Exit Row'] as $type)
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $type }}: {{ $seatCounts[$type] ?? 0 }}</span>
                    @endforeach
                </dd>
            </div>
        </dl>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('role.seats.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><x-icon name="arrow-left" class="h-4 w-4" />Back to Seat List</a>
        <a href="{{ route('role.seats.rules') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Manage Seat Rules</a>
    </div>
</section>
@endsection
