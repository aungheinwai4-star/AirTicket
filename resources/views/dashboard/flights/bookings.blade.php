@extends('layouts.admin-dashboard')

@section('title', 'Flight Booking Records')

@section('content')
<section class="space-y-5" aria-labelledby="booking-records-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.flights.index') }}" class="hover:text-blue-700">Flight Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">View Booking Records</span>
    </nav>
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="booking-records-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
                <x-icon name="ticket" class="h-6 w-6 text-blue-600" /> Flight Booking Records
            </h1>
            <p class="mt-1 text-sm text-slate-500">Flight No.: <span class="font-bold text-slate-700">{{ $flight['flight_no'] }}</span></p>
        </div>
        <a href="{{ route('role.flights.show', ['flight' => $flight['id']]) }}" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to Flight
        </a>
    </header>

    <form method="GET" action="{{ route('role.flights.bookings', ['flight' => $flight['id']]) }}" class="flex flex-wrap items-end justify-end gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <label class="text-xs font-semibold text-slate-600">From
            <input type="date" name="from" value="{{ request('from') }}" class="mt-1 block min-h-9 rounded-lg border-slate-200 text-sm font-normal">
        </label>
        <label class="text-xs font-semibold text-slate-600">To
            <input type="date" name="to" value="{{ request('to') }}" class="mt-1 block min-h-9 rounded-lg border-slate-200 text-sm font-normal">
        </label>
        <button type="submit" class="inline-flex min-h-9 items-center rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">Search</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">Booking ID</th>
                        <th class="px-4 py-3">Passenger Name</th>
                        <th class="px-4 py-3">Seat</th>
                        <th class="px-4 py-3">Booking Date</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($bookings as $index => $booking)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5">{{ $index + 1 }}</td>
                            <td class="px-4 py-3.5 font-semibold">{{ $booking['id'] }}</td>
                            <td class="px-4 py-3.5">{{ $booking['passenger'] }}</td>
                            <td class="px-4 py-3.5">{{ $booking['seat'] }}</td>
                            <td class="px-4 py-3.5">{{ $booking['date'] }}</td>
                            <td class="px-4 py-3.5"><span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">{{ $booking['status'] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">No booking records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500">Sample booking records for {{ $flight['flight_no'] }}. Live booking data is not connected.</footer>
    </div>
</section>
@endsection
