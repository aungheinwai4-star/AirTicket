@extends('layouts.admin-dashboard')

@section('title', 'Search Airports')

@section('content')
<section class="space-y-5" aria-labelledby="airport-search-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.airports.index') }}" class="hover:text-blue-700">Airport Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Search &amp; Filter</span>
    </nav>
    <header>
        <h1 id="airport-search-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="search" class="h-6 w-6 text-blue-600" />Search &amp; Filter Airports</h1>
        <p class="mt-1 text-sm text-slate-500">Search airports by name, IATA or ICAO code, country, or status.</p>
    </header>
    <form method="GET" action="{{ route('role.airports.search') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-3">
        <label class="text-xs font-semibold text-slate-600">Airport Name
            <input name="name" value="{{ $filters['name'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Enter airport name...">
        </label>
        <label class="text-xs font-semibold text-slate-600">IATA Code
            <input name="iata_code" value="{{ $filters['iata_code'] ?? '' }}" maxlength="3" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal uppercase focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. RGN">
        </label>
        <label class="text-xs font-semibold text-slate-600">ICAO Code
            <input name="icao_code" value="{{ $filters['icao_code'] ?? '' }}" maxlength="4" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal uppercase focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. VYYY">
        </label>
        <label class="text-xs font-semibold text-slate-600">Country
            <select name="country" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Countries</option>
                @foreach ($countries as $country)
                    <option value="{{ $country }}" @selected(($filters['country'] ?? '') === $country)>{{ $country }}</option>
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
        <div class="flex items-end gap-2">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
            <a href="{{ route('role.airports.search') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </div>
    </form>
    <h2 class="text-sm font-bold text-[#18315d]">Search Results ({{ $airports->count() }} found)</h2>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[750px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">Airport Name</th><th class="px-4 py-3">IATA Code</th><th class="px-4 py-3">ICAO Code</th><th class="px-4 py-3">Country</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($airports as $airport)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3.5 font-semibold">{{ $airport['name'] }}</td><td class="px-4 py-3.5">{{ $airport['iata_code'] }}</td><td class="px-4 py-3.5">{{ $airport['icao_code'] }}</td><td class="px-4 py-3.5">{{ $airport['country'] }}</td><td class="px-4 py-3.5">{{ $airport['status'] }}</td>
                            <td class="px-4 py-3.5 text-right"><a href="{{ route('role.airports.show', ['airport' => $airport['id']]) }}" class="font-semibold text-blue-700 hover:underline">View Details</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500">No airports match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
