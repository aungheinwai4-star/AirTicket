@extends('layouts.admin-dashboard')

@section('title', 'Search & Filter E-Tickets')

@section('content')
<section class="space-y-5" aria-labelledby="eticket-search-heading">
    @include('dashboard.etickets.partials.navigation')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.etickets.index') }}" class="hover:text-blue-700">E-Ticket Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Search &amp; Filter</span>
    </nav>

    <header>
        <h1 id="eticket-search-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
            <x-icon name="search" class="h-6 w-6 text-blue-600" />Search &amp; Filter E-Tickets
        </h1>
        <p class="mt-1 text-sm text-slate-500">Narrow down tickets by booking reference, passenger, airline, flight, status, or issue date.</p>
    </header>

    <form method="GET" action="{{ route('role.etickets.search') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-3">
        <label class="text-xs font-semibold text-slate-600">PNR / Booking Reference
            <input name="pnr" value="{{ $filters['pnr'] ?? '' }}" placeholder="Enter PNR..." class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-xs font-semibold text-slate-600">Passenger Name
            <input name="passenger" value="{{ $filters['passenger'] ?? '' }}" placeholder="Enter name..." class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-xs font-semibold text-slate-600">Airline
            <select name="airline" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Airlines</option>
                @foreach ($airlines as $airline)
                    <option value="{{ $airline }}" @selected(($filters['airline'] ?? '') === $airline)>{{ $airline }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Flight Number
            <input name="flight" value="{{ $filters['flight'] ?? '' }}" placeholder="Enter flight number..." class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-xs font-semibold text-slate-600">Status
            <select name="status" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>
        <div class="grid grid-cols-2 gap-3">
            <label class="text-xs font-semibold text-slate-600">Issue Date From
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="text-xs font-semibold text-slate-600">To
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
        </div>
        <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-3">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
            <a href="{{ route('role.etickets.search') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    @if ($searched)
        <div class="flex items-end justify-between gap-3">
            <div>
                <h2 class="font-bold text-[#18315d]">Search Results ({{ $tickets->total() }} found)</h2>
                <p class="mt-1 text-xs text-slate-500">Select a ticket to view its passenger and flight details.</p>
            </div>
        </div>
        @include('dashboard.etickets.partials.table', ['tickets' => $tickets])
    @endif
</section>
@endsection
