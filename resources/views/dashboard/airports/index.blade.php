@extends('layouts.admin-dashboard')

@section('title', 'Airport Management')

@section('content')
<section class="space-y-5" aria-labelledby="airport-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Airport Management</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="airport-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="map-pin" class="h-6 w-6 text-blue-600" />Airport Management</h1>
            <p class="mt-1 text-sm text-slate-500">Manage all airports in the system.</p>
        </div>
        <a href="{{ route('role.airports.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="plus" class="h-4 w-4" />Add Airport</a>
    </header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['label' => 'Total Airports', 'value' => $summary['total'], 'icon' => 'plane', 'tone' => 'blue'],
            ['label' => 'Active Airports', 'value' => $summary['active'], 'icon' => 'check-circle', 'tone' => 'green'],
            ['label' => 'Inactive Airports', 'value' => $summary['inactive'], 'icon' => 'x', 'tone' => 'rose'],
            ['label' => 'Countries', 'value' => $summary['countries'], 'icon' => 'map-pin', 'tone' => 'red'],
        ] as $stat)
            <article class="flex items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <span @class([
                    'flex h-11 w-11 shrink-0 items-center justify-center rounded-full',
                    'bg-blue-100 text-blue-700' => $stat['tone'] === 'blue',
                    'bg-emerald-100 text-emerald-700' => $stat['tone'] === 'green',
                    'bg-rose-100 text-rose-700' => $stat['tone'] === 'rose',
                    'bg-red-100 text-red-700' => $stat['tone'] === 'red',
                ])><x-icon :name="$stat['icon']" class="h-5 w-5" /></span>
                <div><p class="text-xs font-medium text-slate-500">{{ $stat['label'] }}</p><p class="mt-0.5 text-xl font-extrabold text-[#18315d]">{{ $stat['value'] }}</p></div>
            </article>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3">
            <h2 class="font-bold text-[#18315d]">Airport List</h2>
            <div class="flex gap-2">
                <form method="GET" action="{{ route('role.airports.index') }}" class="flex gap-2">
                    <label class="relative">
                        <span class="sr-only">Search airports</span>
                        <x-icon name="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input name="search" value="{{ $filters['search'] ?? '' }}" class="min-h-9 w-48 rounded-lg border-slate-200 pl-9 text-sm focus:border-blue-500 focus:ring-blue-500 sm:w-56" placeholder="Search airport...">
                    </label>
                    <button type="submit" class="sr-only">Search</button>
                </form>
                <a href="{{ route('role.airports.search') }}" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50" aria-label="Open airport filters" title="Search and filter"><x-icon name="filter" class="h-4 w-4" /></a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">Airport Name</th><th class="px-4 py-3">IATA Code</th><th class="px-4 py-3">ICAO Code</th><th class="px-4 py-3">Country</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($airports as $airport)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-[#18315d]">{{ $airport['name'] }}</td>
                            <td class="px-4 py-3.5 font-semibold">{{ $airport['iata_code'] }}</td>
                            <td class="px-4 py-3.5">{{ $airport['icao_code'] }}</td>
                            <td class="px-4 py-3.5">{{ $airport['country'] }}</td>
                            <td class="px-4 py-3.5"><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $airport['status'] === 'Active', 'bg-rose-100 text-rose-800' => $airport['status'] === 'Inactive'])>{{ $airport['status'] }}</span></td>
                            <td class="px-4 py-3.5">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('role.airports.show', ['airport' => $airport['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="View {{ $airport['name'] }}" title="View details"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg></a>
                                    <a href="{{ route('role.airports.edit', ['airport' => $airport['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="Edit {{ $airport['name'] }}" title="Edit airport"><x-icon name="pencil" class="h-4 w-4" /></a>
                                    <a href="{{ route('role.airports.delete.confirm', ['airport' => $airport['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-rose-50 text-rose-700 hover:bg-rose-100" aria-label="Delete {{ $airport['name'] }}" title="Delete airport"><x-icon name="trash-2" class="h-4 w-4" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500">No airports match your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-3 text-xs text-slate-500">
            <span>Showing {{ $airports->count() }} of {{ $airports->count() }} demo airports</span>
            <a href="{{ route('role.airports.status') }}" class="font-semibold text-blue-700 hover:underline">Manage Airport Status</a>
        </footer>
    </div>
</section>
@endsection
