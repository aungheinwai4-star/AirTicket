@extends('layouts.admin-dashboard')

@php($advanced = request()->routeIs('role.passengers.search'))

@section('title', 'Passenger List')

@section('content')
<section class="admin-management-page space-y-4" aria-labelledby="passengers-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Passenger Management</span>
        @if ($advanced)<span class="mx-1.5">›</span><span class="text-slate-700">Search Passengers</span>@endif
    </nav>
    @if (session('success') || session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') ?: session('status') }}</div>
    @endif
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div><h1 id="passengers-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="users-round" class="h-6 w-6 text-blue-600" />Passenger List</h1><p class="mt-1 text-sm text-slate-500">Manage passenger records attached to bookings.</p></div>
    </header>
    <form method="GET" action="{{ route('role.passengers.search') }}" class="passenger-filter-bar admin-filter-bar grid gap-2 sm:grid-cols-2 lg:grid-cols-[minmax(240px,1.55fr)_minmax(150px,1fr)_minmax(150px,1fr)_auto]">
        <label class="relative text-xs font-semibold text-slate-600">Passenger or booking
            <x-icon name="search" class="pointer-events-none absolute left-3 bottom-[13px] h-4 w-4 text-slate-400" />
            <input name="search" value="{{ $filters['search'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 pl-9 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Name, passport, email, PNR...">
        </label>
        <label class="text-xs font-semibold text-slate-600">Booking
            <select name="booking_id" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">All bookings</option>
                @foreach ($bookings as $booking)
                    <option value="{{ $booking->id }}" @selected((string) ($filters['booking_id'] ?? '') === (string) $booking->id)>{{ $booking->booking_reference }}{{ $booking->pnr ? ' · '.$booking->pnr : '' }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Booking status
            <select name="status" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->key }}" @selected(($filters['status'] ?? '') === $status->key)>{{ $status->label ?: $status->value }}</option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end gap-2"><button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Apply</button><a href="{{ route('role.passengers.index') }}" class="inline-flex min-h-10 items-center whitespace-nowrap rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Clear filters</a></div>
    </form>
    <div class="admin-data-panel overflow-hidden border bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]"><tr><th class="px-4 py-3">Passenger</th><th class="px-4 py-3">Booking / PNR</th><th class="px-4 py-3">Flight</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Country</th><th class="px-4 py-3">Booking Status</th><th class="px-4 py-3 text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($passengers as $passenger)
                        @php($booking = $passenger->booking)
                        @php($bookingStatus = $booking?->status?->label ?: $booking?->status?->value ?: '—')
                        @php($bookingStatusKey = strtolower($booking?->status?->key ?: $bookingStatus))
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-[#18315d]">{{ $passenger->full_name }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $booking?->booking_reference ?: '—' }}{{ $booking?->pnr ? ' · '.$booking->pnr : '' }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $booking?->flight?->flight_number ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $passenger->email ?: $booking?->contact_email ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $passenger->nationality ?: '—' }}</td>
                            <td class="px-4 py-3.5"><span @class([
                                'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                'bg-amber-100 text-amber-800' => $bookingStatusKey === 'pending',
                                'bg-emerald-100 text-emerald-800' => $bookingStatusKey === 'confirmed',
                                'bg-rose-100 text-rose-800' => in_array($bookingStatusKey, ['cancelled', 'canceled'], true),
                                'bg-slate-100 text-slate-700' => ! in_array($bookingStatusKey, ['pending', 'confirmed', 'cancelled', 'canceled'], true),
                            ])>{{ $bookingStatus }}</span></td>
                            <td class="px-4 py-3.5"><div class="flex justify-end gap-1.5"><a href="{{ route('role.passengers.show', ['id' => $passenger->id]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="View {{ $passenger->full_name }}" title="Passenger details"><x-icon name="eye" class="h-4 w-4" /></a></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500">No passenger records found. Passenger records appear after a booking is created.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($passengers->hasPages())<footer class="border-t border-slate-100 px-4 py-3">{{ $passengers->links() }}</footer>@endif
        <footer class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500">Showing {{ $passengers->firstItem() ?? 0 }}–{{ $passengers->lastItem() ?? 0 }} of {{ $passengers->total() }} passenger records</footer>
    </div>
</section>
@endsection