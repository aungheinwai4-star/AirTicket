@extends('layouts.admin-dashboard')

@section('title', 'Flight List')

@section('content')
<section class="space-y-5" aria-labelledby="flight-list-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Flight Management</span>
        <span class="mx-1.5">›</span><span class="text-slate-700">View Flight List</span>
    </nav>

    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif

    <header class="flex flex-wrap items-center justify-between gap-3">
        <h1 id="flight-list-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
            <x-icon name="plane" class="h-6 w-6 text-blue-600" /> Flight List
        </h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.flights.search') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                <x-icon name="filter" class="h-4 w-4" /> Search &amp; Filter
            </a>
            <a href="{{ route('role.flights.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                <x-icon name="plus" class="h-4 w-4" /> Add Flight
            </a>
        </div>
    </header>

    <form method="GET" action="{{ route('role.flights.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-[minmax(220px,1.5fr)_minmax(150px,1fr)_minmax(140px,1fr)_auto]">
        <label class="relative block">
            <span class="sr-only">Search by flight number or airline</span>
            <x-icon name="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input name="flight_no" value="{{ $filters['search'] }}" class="min-h-10 w-full rounded-lg border-slate-200 pl-9 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Search by flight no. or airline...">
        </label>
        <label>
            <span class="sr-only">Airline</span>
            <select name="airline" class="min-h-10 w-full rounded-lg border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Airlines</option>
                @foreach ($airlines as $airline)
                    <option value="{{ $airline }}" @selected($filters['airline'] === $airline)>{{ $airline }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="sr-only">Flight status</span>
            <select name="status" class="min-h-10 w-full rounded-lg border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Status</option>
                @foreach (['Active', 'Inactive', 'Suspended'] as $status)
                    <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">Search</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Flight No.</th>
                        <th class="px-4 py-3">Airline</th>
                        <th class="px-4 py-3">From</th>
                        <th class="px-4 py-3">To</th>
                        <th class="px-4 py-3">Departure</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($flights as $index => $flight)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 font-semibold text-slate-500">{{ $index + 1 }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-bold text-[#18315d]">{{ $flight['flight_no'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $flight['airline'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $flight['from'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $flight['to'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ \Illuminate\Support\Carbon::parse($flight['departure'])->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $flight['status'] === 'Active',
                                    'bg-amber-100 text-amber-800' => $flight['status'] === 'Inactive',
                                    'bg-rose-100 text-rose-800' => $flight['status'] === 'Suspended',
                                ])>{{ $flight['status'] }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('role.flights.show', ['flight' => $flight['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="View {{ $flight['flight_no'] }}" title="View details">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    <a href="{{ route('role.flights.edit', ['flight' => $flight['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="Edit {{ $flight['flight_no'] }}" title="Edit flight">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-sm text-slate-500">No flights match these filters. Try changing your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-3 text-xs text-slate-500">
            <span>Showing {{ $flights->count() }} of {{ $flights->count() }} demo flights</span>
            <span class="rounded-full bg-amber-50 px-2.5 py-1 font-medium text-amber-800">Demo flight data</span>
        </footer>
    </div>
</section>
@endsection
