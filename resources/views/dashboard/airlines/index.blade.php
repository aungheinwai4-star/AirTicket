@extends('layouts.admin-dashboard')

@section('title', 'Airlines List')

@section('content')
<section class="space-y-5" aria-labelledby="airlines-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Airline Management</span>
        <span class="mx-1.5">›</span><span class="text-slate-700">View Airlines</span>
    </nav>

    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="airlines-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
                <x-icon name="plane" class="h-6 w-6 text-blue-600" />Airlines List
            </h1>
            <p class="mt-1 text-sm text-slate-500">Display all registered airlines.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.airlines.search') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50"><x-icon name="search" class="h-4 w-4" />Search &amp; Filter</a>
            <a href="{{ route('role.airlines.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"><x-icon name="plus" class="h-4 w-4" />Add Airline</a>
        </div>
    </header>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('role.airlines.index') }}" class="flex w-full max-w-xl gap-2">
            <label class="relative block flex-1">
                <span class="sr-only">Search airlines by name or IATA code</span>
                <x-icon name="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input name="search" value="{{ $filters['search'] ?? '' }}" class="min-h-10 w-full rounded-lg border-slate-200 pl-9 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Search airlines...">
            </label>
            <button type="submit" class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">Search</button>
        </form>
        <a href="{{ route('role.airlines.status') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Manage Status</a>
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[790px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">Airline Name</th><th class="px-4 py-3">IATA Code</th><th class="px-4 py-3">Website</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($airlines as $airline)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-[#18315d]">{{ $airline['name'] }}</td>
                            <td class="px-4 py-3.5 font-semibold">{{ $airline['iata_code'] }}</td>
                            <td class="px-4 py-3.5">
                                @if ($airline['website'])
                                    <a href="{{ $airline['website'] }}" target="_blank" rel="noopener noreferrer" class="text-blue-700 hover:underline">{{ \Illuminate\Support\Str::limit(parse_url($airline['website'], PHP_URL_HOST), 28) }}</a>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $airline['status'] === 'Active',
                                    'bg-rose-100 text-rose-800' => $airline['status'] === 'Inactive',
                                ])>{{ $airline['status'] }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('role.airlines.show', ['airline' => $airline['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="View {{ $airline['name'] }}" title="View details">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    <a href="{{ route('role.airlines.edit', ['airline' => $airline['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="Edit {{ $airline['name'] }}" title="Edit airline"><x-icon name="pencil" class="h-4 w-4" /></a>
                                    <a href="{{ route('role.airlines.delete.confirm', ['airline' => $airline['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-rose-50 text-rose-700 hover:bg-rose-100" aria-label="Delete {{ $airline['name'] }}" title="Delete airline"><x-icon name="trash-2" class="h-4 w-4" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">No airlines match your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-3 text-xs text-slate-500">
            <span>Showing {{ $airlines->count() }} of {{ $airlines->count() }} demo airlines</span>
            <span class="rounded-full bg-amber-50 px-2.5 py-1 font-medium text-amber-800">Demo airline data</span>
        </footer>
    </div>
</section>
@endsection
