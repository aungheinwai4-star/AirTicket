@extends('layouts.admin-dashboard')

@section('title', 'Fare List')

@section('content')
<section class="space-y-5" aria-labelledby="fare-list-heading">
    @include('dashboard.fares.partials.navigation')

    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 id="fare-list-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Fare List</h1>
            <p class="mt-1 text-sm text-slate-500">Review and manage fares by airline, route, cabin, and effective date.</p>
        </div>
        <a href="{{ route('role.fares.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">
            <x-icon name="plus" class="h-4 w-4" />Add New Fare
        </a>
    </header>

    <form method="GET" action="{{ route('role.fares.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-7">
        <label class="text-xs font-semibold text-slate-600 xl:col-span-2">Search
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Airline, route, or class" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-xs font-semibold text-slate-600">Airline
            <select name="airline" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All airlines</option>
                @foreach ($airlines as $airline)
                    <option value="{{ $airline }}" @selected(($filters['airline'] ?? '') === $airline)>{{ $airline }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Route
            <select name="route" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All routes</option>
                @foreach ($routes as $route)
                    <option value="{{ $route }}" @selected(($filters['route'] ?? '') === $route)>{{ $route }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Cabin Class
            <select name="class" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All classes</option>
                @foreach ($cabins as $cabin)
                    <option value="{{ $cabin }}" @selected(($filters['class'] ?? '') === $cabin)>{{ $cabin }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Effective From
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-xs font-semibold text-slate-600">Effective To
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-7">
            <button type="submit" class="inline-flex min-h-9 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="filter" class="h-4 w-4" />Apply Filters</button>
            <a href="{{ route('role.fares.index') }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Clear</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Airline / Route</th><th class="px-4 py-3">Cabin Class</th><th class="px-4 py-3">Base Fare</th><th class="px-4 py-3">Tax & Fees</th><th class="px-4 py-3">Total Price</th><th class="px-4 py-3">Effective Date</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($fares as $fare)
                        <tr class="text-slate-700 transition hover:bg-slate-50">
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-[#18315d]">{{ $fare['airline'] }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $fare['route'] }}</p>
                            </td>
                            <td class="px-4 py-3.5">{{ $fare['class'] }}</td>
                            <td class="px-4 py-3.5">${{ number_format($fare['base_fare'], 2) }}</td>
                            <td class="px-4 py-3.5">${{ number_format($fare['tax_fee'], 2) }}</td>
                            <td class="px-4 py-3.5 font-bold text-[#18315d]">${{ number_format($fare['total_price'], 2) }}</td>
                            <td class="px-4 py-3.5">{{ $fare['effective_date'] }}</td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $fare['status'] === 'Active',
                                    'bg-slate-100 text-slate-700' => $fare['status'] === 'Inactive',
                                ])>{{ $fare['status'] }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('role.fares.show', ['fare' => $fare['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md text-slate-500 hover:bg-blue-50 hover:text-blue-700" aria-label="View fare"><x-icon name="arrow-up-right" class="h-4 w-4" /></a>
                                    <a href="{{ route('role.fares.edit', ['fare' => $fare['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md text-slate-500 hover:bg-blue-50 hover:text-blue-700" aria-label="Edit fare"><x-icon name="pencil" class="h-4 w-4" /></a>
                                    <a href="{{ route('role.fares.delete.confirm', ['fare' => $fare['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md text-rose-600 hover:bg-rose-50" aria-label="Delete fare"><x-icon name="trash-2" class="h-4 w-4" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-sm text-slate-500">No fares match these filters. Adjust your search or create a new fare.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500">{{ count($fares) }} {{ \Illuminate\Support\Str::plural('fare', count($fares)) }}</footer>
    </div>
</section>
@endsection
