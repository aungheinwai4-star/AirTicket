@extends('layouts.admin-dashboard')

@section('title', 'E-Ticket List')

@section('content')
<section class="space-y-5" aria-labelledby="eticket-list-heading">
    @include('dashboard.etickets.partials.navigation')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">E-Ticket Management</span>
    </nav>

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="eticket-list-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
                <x-icon name="ticket" class="h-6 w-6 text-blue-600" />E-Ticket List
            </h1>
            <p class="mt-1 text-sm text-slate-500">Search issued tickets, view passenger documents, and manage ticket status.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.etickets.lookup') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                <x-icon name="arrow-up-right" class="h-4 w-4" />View Details
            </a>
        </div>
    </header>

    <form method="GET" action="{{ route('role.etickets.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[minmax(240px,1fr)_200px_180px_auto]">
        <label class="relative block">
            <span class="sr-only">Search by PNR or passenger</span>
            <x-icon name="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
            <input name="search" value="{{ $filters['search'] ?? '' }}" class="min-h-10 w-full rounded-lg border-slate-200 pl-9 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Search by PNR, passenger...">
        </label>
        <label class="sr-only" for="eticket-airline-filter">Airline</label>
        <select id="eticket-airline-filter" name="airline" class="min-h-10 w-full rounded-lg border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
            <option value="">All Airlines</option>
            @foreach ($airlines as $airline)
                <option value="{{ $airline }}" @selected(($filters['airline'] ?? '') === $airline)>{{ $airline }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="eticket-status-filter">Status</label>
        <select id="eticket-status-filter" name="status" class="min-h-10 w-full rounded-lg border-slate-200 text-sm text-slate-700 focus:border-blue-500 focus:ring-blue-500">
            <option value="">All Statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
            @endforeach
        </select>
        <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
        <a href="{{ route('role.etickets.search') }}" class="inline-flex min-h-10 items-center justify-center gap-2 text-sm font-semibold text-blue-700 hover:text-blue-800 sm:col-span-2 xl:col-span-4">
            <x-icon name="filter" class="h-4 w-4" />Advanced search &amp; filters
        </a>
    </form>

    @include('dashboard.etickets.partials.table', ['tickets' => $tickets])
</section>
@endsection
