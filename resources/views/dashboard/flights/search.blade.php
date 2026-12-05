@extends('layouts.admin-dashboard')

@section('title', 'Search & Filter Flights')

@section('content')
<section class="space-y-5" aria-labelledby="flight-search-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.flights.index') }}" class="hover:text-blue-700">Flight Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Search &amp; Filter Flights</span>
    </nav>
    <header>
        <h1 id="flight-search-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
            <x-icon name="search" class="h-6 w-6 text-blue-600" /> Search &amp; Filter Flights
        </h1>
        <p class="mt-1 text-sm text-slate-500">Find flights by number, airline, route, departure date, or status.</p>
    </header>

    <form method="GET" action="{{ route('role.flights.index') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="grid gap-5 md:grid-cols-2">
            <label class="block text-sm font-semibold text-slate-700">
                Flight Number
                <input name="flight_no" value="{{ $filters['flight_no'] ?? '' }}" class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Enter flight number...">
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                Airline
                <select name="airline" class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Airlines</option>
                    @foreach ($airlines as $airline)
                        <option value="{{ $airline }}" @selected(($filters['airline'] ?? '') === $airline)>{{ $airline }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                From
                <input name="from" value="{{ $filters['from'] ?? '' }}" class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Departure city or airport">
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                To
                <input name="to" value="{{ $filters['to'] ?? '' }}" class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Destination city or airport">
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                Departure Date
                <input type="date" name="departure_date" value="{{ $filters['departure_date'] ?? '' }}" class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                Status
                <select name="status" class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Status</option>
                    @foreach (['Active', 'Inactive', 'Suspended'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="mt-7 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('role.flights.search') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">
                <x-icon name="search" class="h-4 w-4" /> Search
            </button>
        </div>
    </form>
    <p class="text-xs text-slate-500">Filters search the current demo flight list. Production flight records are not connected.</p>
</section>
@endsection
