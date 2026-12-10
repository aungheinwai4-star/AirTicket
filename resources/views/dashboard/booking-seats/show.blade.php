@extends('layouts.admin-dashboard')

@section('title', 'Passenger Seat Assignment')

@section('content')
<section class="mx-auto max-w-3xl space-y-5" aria-labelledby="booking-seat-detail-heading">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="booking-seat-detail-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Passenger Seat Assignment</h1>
            <p class="mt-1 text-sm text-slate-500">Booking {{ $data->passenger?->booking?->pnr ?: $data->passenger?->booking?->booking_reference }}</p>
        </div>
        <a href="{{ route('role.booking-seats.index', ['booking_passenger_id' => $data->booking_passenger_id]) }}" class="text-sm font-semibold text-blue-700 hover:underline">Back to assignments</a>
    </header>
    <dl class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 text-sm sm:grid-cols-2">
        <div><dt class="text-slate-500">Passenger</dt><dd class="mt-1 font-semibold">{{ trim(($data->passenger?->first_name ?? '').' '.($data->passenger?->last_name ?? '')) }}</dd></div>
        <div><dt class="text-slate-500">Booking</dt><dd class="mt-1 font-semibold">{{ $data->passenger?->booking?->pnr ?: $data->passenger?->booking?->booking_reference }}</dd></div>
        <div><dt class="text-slate-500">Flight</dt><dd class="mt-1 font-semibold">{{ $data->flightSeat?->flight?->flight_number }}</dd></div>
        <div><dt class="text-slate-500">Assigned seat</dt><dd class="mt-1 font-semibold">{{ $data->flightSeat?->aircraftSeat?->seat_number }}</dd></div>
        <div><dt class="text-slate-500">Seat class</dt><dd class="mt-1 font-semibold">{{ $data->flightSeat?->aircraftSeat?->seatClass?->label ?: $data->flightSeat?->aircraftSeat?->seatClass?->value }}</dd></div>
        <div><dt class="text-slate-500">Fare</dt><dd class="mt-1 font-semibold">{{ $data->currency?->value }} {{ number_format((float) $data->seat_price, 2) }}</dd></div>
        <div><dt class="text-slate-500">Ticket</dt><dd class="mt-1 font-semibold">{{ $data->ticket?->ticket_number ?: 'No ticket issued' }}</dd></div>
    </dl>
    @if (! $data->ticket)
        <a href="{{ route('role.booking-seats.edit', ['id' => $data->id]) }}" class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white">Edit Assignment</a>
    @endif
</section>
@endsection
