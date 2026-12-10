@extends('layouts.admin-dashboard')

@section('title', 'Passenger Seat Assignments')

@section('content')
<section class="space-y-5" aria-labelledby="booking-seats-heading">
    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="booking-seats-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Passenger Seat Assignments</h1>
            <p class="mt-1 text-sm text-slate-500">View and manage seats assigned to passengers on their booking flights.</p>
        </div>
        <a href="{{ route('role.booking-seats.create', request()->only('booking_id', 'booking_passenger_id')) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">Assign a Seat</a>
    </header>

    <form method="GET" action="{{ route('role.booking-seats.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 xl:grid-cols-[minmax(180px,1fr)_220px_220px_auto]">
        @if (request()->filled('booking_id'))<input type="hidden" name="booking_id" value="{{ request('booking_id') }}">@endif
        @if (request()->filled('booking_passenger_id'))<input type="hidden" name="booking_passenger_id" value="{{ request('booking_passenger_id') }}">@endif
        <label class="sr-only" for="booking-seat-search">Search passenger, booking, flight, or seat</label>
        <input id="booking-seat-search" name="search" value="{{ request('search') }}" class="min-h-10 rounded-lg border-slate-200 text-sm" placeholder="Search passenger, booking, flight, seat...">
        <label class="sr-only" for="booking-seat-flight">Filter by flight</label>
        <select id="booking-seat-flight" name="flight_id" class="min-h-10 rounded-lg border-slate-200 text-sm">
            <option value="">All flights</option>
            @foreach ($flights as $flight)
                <option value="{{ $flight->id }}" @selected((string) request('flight_id') === (string) $flight->id)>{{ $flight->flight_number }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="booking-seat-passenger">Filter by passenger</label>
        <select id="booking-seat-passenger" name="booking_passenger_id" class="min-h-10 rounded-lg border-slate-200 text-sm">
            <option value="">All passengers</option>
            @foreach ($passengers as $passenger)
                <option value="{{ $passenger->id }}" @selected((string) request('booking_passenger_id') === (string) $passenger->id)>{{ trim($passenger->first_name.' '.$passenger->last_name) }} ({{ $passenger->booking?->booking_reference }})</option>
            @endforeach
        </select>
        <button type="submit" class="min-h-10 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">Filter</button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Passenger</th><th class="px-4 py-3">Booking</th><th class="px-4 py-3">Flight</th><th class="px-4 py-3">Assigned seat</th><th class="px-4 py-3">Fare</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($bookingseats as $bookingSeat)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 font-semibold">{{ trim($bookingSeat->passenger?->first_name.' '.$bookingSeat->passenger?->last_name) ?: '—' }}</td>
                            <td class="px-4 py-3.5">{{ $bookingSeat->passenger?->booking?->pnr ?: $bookingSeat->passenger?->booking?->booking_reference ?: '—' }}</td>
                            <td class="px-4 py-3.5">{{ $bookingSeat->flightSeat?->flight?->flight_number ?: '—' }}</td>
                            <td class="px-4 py-3.5">{{ $bookingSeat->flightSeat?->aircraftSeat?->seat_number ?: '—' }}</td>
                            <td class="px-4 py-3.5">{{ $bookingSeat->currency?->value }} {{ number_format((float) $bookingSeat->seat_price, 2) }}</td>
                            <td class="px-4 py-3.5">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('role.booking-seats.show', ['id' => $bookingSeat->id]) }}" class="font-semibold text-blue-700 hover:underline">View</a>
                                    @if (! $bookingSeat->ticket)
                                        <a href="{{ route('role.booking-seats.edit', ['id' => $bookingSeat->id]) }}" class="font-semibold text-blue-700 hover:underline">Edit</a>
                                        <form method="POST" action="{{ route('role.booking-seats.destroy', ['id' => $bookingSeat->id]) }}" onsubmit="return confirm('Remove this passenger seat assignment?');">
                                            @csrf @method('DELETE')
                                            <button class="font-semibold text-rose-700 hover:underline">Remove</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-500">Ticketed</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-500">No passenger seat assignments match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-100 px-4 py-3">{{ $bookingseats->links() }}</footer>
    </div>
</section>
@endsection
