@extends('layouts.admin-dashboard')

@section('title', 'Search Aircraft')

@section('content')
<section class="space-y-5" aria-labelledby="aircraft-search-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.aircraft.index') }}" class="hover:text-blue-700">Aircraft Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Search &amp; Filter</span>
    </nav>
    <header>
        <h1 id="aircraft-search-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="search" class="h-6 w-6 text-blue-600" />Search &amp; Filter Aircraft</h1>
        <p class="mt-1 text-sm text-slate-500">Find aircraft by name, airline, aircraft type, or status.</p>
    </header>
    <form method="GET" action="{{ route('role.aircraft.search') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
        <label class="text-xs font-semibold text-slate-600">Aircraft Name
            <input name="name" value="{{ $filters['name'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. Boeing">
        </label>
        <label class="text-xs font-semibold text-slate-600">Airline
            <select name="airline" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Airlines</option>
                @foreach ($airlines as $airline)
                    <option value="{{ $airline }}" @selected(($filters['airline'] ?? '') === $airline)>{{ $airline }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Aircraft Type
            <select name="aircraft_type" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Types</option>
                @foreach ($aircraftTypes as $type)
                    <option value="{{ $type }}" @selected(($filters['aircraft_type'] ?? '') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Status
            <select name="status" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Statuses</option>
                @foreach (['Active', 'Inactive'] as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-4">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
            <a href="{{ route('role.aircraft.search') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </div>
    </form>
    <h2 class="text-sm font-bold text-[#18315d]">Search Results ({{ $aircraft->count() }} found)</h2>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">Aircraft Name</th><th class="px-4 py-3">Model</th><th class="px-4 py-3">Airline</th><th class="px-4 py-3">Registration No.</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($aircraft as $item)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3.5 font-semibold">{{ $item['name'] }}</td><td class="px-4 py-3.5">{{ $item['model'] }}</td>
                            <td class="px-4 py-3.5">{{ $item['airline'] }}</td><td class="px-4 py-3.5">{{ $item['registration_number'] }}</td>
                            <td class="px-4 py-3.5">{{ $item['status'] }}</td>
                            <td class="px-4 py-3.5 text-right"><a href="{{ route('role.aircraft.show', ['aircraft' => $item['id']]) }}" class="font-semibold text-blue-700 hover:underline">View Details</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500">No aircraft match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
