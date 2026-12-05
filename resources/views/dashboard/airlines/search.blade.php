@extends('layouts.admin-dashboard')

@section('title', 'Search Airlines')

@section('content')
<section class="space-y-5" aria-labelledby="airline-search-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.airlines.index') }}" class="hover:text-blue-700">Airline Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Search &amp; Filter</span>
    </nav>
    <header>
        <h1 id="airline-search-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="search" class="h-6 w-6 text-blue-600" />Search &amp; Filter Airlines</h1>
        <p class="mt-1 text-sm text-slate-500">Find airlines by name, IATA code, country, or status.</p>
    </header>
    <form method="GET" action="{{ route('role.airlines.search') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
        <label class="text-xs font-semibold text-slate-600">Airline Name
            <input name="name" value="{{ $filters['name'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Search by airline name...">
        </label>
        <label class="text-xs font-semibold text-slate-600">IATA Code
            <input name="iata_code" value="{{ $filters['iata_code'] ?? '' }}" maxlength="3" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal uppercase focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. MAI">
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
        <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-4">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
            <a href="{{ route('role.airlines.search') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </div>
    </form>
    <h2 class="text-sm font-bold text-[#18315d]">Search Results ({{ $airlines->count() }} found)</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($airlines as $airline)
            <article class="flex min-h-[220px] flex-col items-center rounded-xl border border-slate-200 bg-white p-5 text-center shadow-sm">
                <span class="flex h-16 w-16 items-center justify-center rounded-full bg-amber-50 text-amber-600"><x-icon name="plane" class="h-9 w-9" /></span>
                <h3 class="mt-3 text-base font-bold text-[#18315d]">{{ $airline['name'] }}</h3>
                <p class="mt-1 text-sm font-semibold text-slate-500">{{ $airline['iata_code'] }}</p>
                <span @class([
                    'mt-2 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                    'bg-emerald-100 text-emerald-800' => $airline['status'] === 'Active',
                    'bg-rose-100 text-rose-800' => $airline['status'] === 'Inactive',
                ])>{{ $airline['status'] }}</span>
                <a href="{{ route('role.airlines.show', ['airline' => $airline['id']]) }}" class="mt-auto inline-flex min-h-9 w-full items-center justify-center gap-2 rounded-lg bg-blue-50 px-4 text-sm font-semibold text-blue-800 hover:bg-blue-100"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>View Details</a>
            </article>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 sm:col-span-2 xl:col-span-3">No airlines match these filters.</p>
        @endforelse
    </div>
</section>
@endsection
