@extends('layouts.admin-dashboard')

@section('title', 'Seat Layout List')

@section('content')
<section class="space-y-5" aria-labelledby="seat-list-heading">
    @include('dashboard.seats.partials.navigation')

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="seat-list-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Seat Layout List</h1>
            <p class="mt-1 text-sm text-slate-500">View and manage seat layouts for your aircraft.</p>
        </div>
        <a href="{{ route('role.seats.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"><x-icon name="plus" class="h-4 w-4" />Add Seat Layout</a>
    </header>

    <form method="GET" action="{{ route('role.seats.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 xl:grid-cols-[minmax(180px,1fr)_190px_180px_150px_auto]">
        <label class="sr-only" for="seat-search">Search aircraft or layout</label>
        <input id="seat-search" name="search" value="{{ $filters['search'] ?? '' }}" class="min-h-10 rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Search aircraft or layout...">
        <label class="sr-only" for="seat-airline">Filter by airline</label>
        <select id="seat-airline" name="airline" class="min-h-10 rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">All Airlines</option>
            @foreach ($airlines as $airline)
                <option value="{{ $airline->id }}" @selected((string) ($filters['airline'] ?? '') === (string) $airline->id)>{{ $airline->name }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="seat-aircraft-type">Filter by aircraft</label>
        <select id="seat-aircraft-type" name="aircraft_type" class="min-h-10 rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">All Aircraft</option>
            @foreach ($aircraftTypes as $type)
                <option value="{{ $type }}" @selected(($filters['aircraft_type'] ?? '') === $type)>{{ $type }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="seat-status">Filter by status</label>
        <select id="seat-status" name="status" class="min-h-10 rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">All Status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">Airline</th><th class="px-4 py-3">Aircraft Type</th><th class="px-4 py-3">Layout Name</th><th class="px-4 py-3">Total Seats</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($layouts as $layout)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3.5">{{ $layout['airline'] }}</td>
                            <td class="px-4 py-3.5">{{ $layout['aircraft_type'] }}</td>
                            <td class="px-4 py-3.5 font-semibold text-[#18315d]">{{ $layout['layout_name'] }}</td>
                            <td class="px-4 py-3.5">{{ number_format($layout['total_seats']) }}</td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $layout['status'] === 'Active',
                                    'bg-rose-100 text-rose-800' => $layout['status'] === 'Inactive',
                                ])>{{ $layout['status'] }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('role.seats.show', ['layout' => $layout['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="View {{ $layout['layout_name'] }}" title="View layout"><x-icon name="search" class="h-4 w-4" /></a>
                                    <a href="{{ route('role.seats.edit', ['layout' => $layout['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="Edit {{ $layout['layout_name'] }}" title="Edit layout"><x-icon name="pencil" class="h-4 w-4" /></a>
                                    <a href="{{ route('role.seats.map', ['layout' => $layout['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-indigo-50 text-indigo-700 hover:bg-indigo-100" aria-label="Design map for {{ $layout['layout_name'] }}" title="Design seat map"><x-icon name="seat" class="h-4 w-4" /></a>
                                    <a href="{{ route('role.seats.delete.confirm', ['layout' => $layout['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-rose-50 text-rose-700 hover:bg-rose-100" aria-label="Delete {{ $layout['layout_name'] }}" title="Delete layout"><x-icon name="trash-2" class="h-4 w-4" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500">No seat layouts match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-3 text-xs text-slate-500">
            <span>Showing {{ $layouts->count() }} seat layouts</span>
            <a href="{{ route('role.seats.status') }}" class="font-semibold text-blue-700 hover:underline">Manage Status</a>
        </footer>
    </div>
</section>
@endsection
