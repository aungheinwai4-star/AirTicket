@extends('layouts.admin-dashboard')

@section('title', 'Booking Seats')
@section('description', 'Manage seats assigned to booking passengers.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Booking Seats</h2>
            <p class="mt-1 text-sm text-slate-500">Review seat assignments, fare calculations, and ticket records.</p>
        </div>
        @can('create', \App\Models\BookingSeat::class)
            <a class="btn-primary" href="{{ route('role.booking-seats.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Assign a seat
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <form method="GET" action="{{ route('role.booking-seats.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
        <label class="text-xs font-semibold text-slate-600">
            Search
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Passenger, booking, flight, seat, or ticket" class="input-control mt-1.5">
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Flight
            <select name="flight_id" class="input-control mt-1.5">
                <option value="">All flights</option>
                @foreach ($flights as $flight)
                    <option value="{{ $flight->id }}" @selected((string) request('flight_id') === (string) $flight->id)>
                        {{ $flight->flight_number }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Passenger
            <select name="booking_passenger_id" class="input-control mt-1.5">
                <option value="">All passengers</option>
                @foreach ($passengers as $passengerOption)
                    <option value="{{ $passengerOption->id }}" @selected((string) request('booking_passenger_id') === (string) $passengerOption->id)>
                        {{ $passengerOption->first_name }} {{ $passengerOption->last_name }}
                        — {{ $passengerOption->booking?->booking_reference }}
                    </option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Filter seats</button>
            <a href="{{ route('role.booking-seats.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($bookingSeats->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[70rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium">Passenger / booking</th>
                            <th class="px-5 py-3.5 font-medium">Flight</th>
                            <th class="px-5 py-3.5 font-medium">Seat / class</th>
                            <th class="px-5 py-3.5 font-medium">Fare</th>
                            <th class="px-5 py-3.5 font-medium">Seat price</th>
                            <th class="px-5 py-3.5 font-medium">Ticket</th>
                            <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($bookingSeats as $bookingSeat)
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <a class="text-sm font-semibold text-blue-700 hover:underline" href="{{ route('role.booking-seats.show', ['id' => $bookingSeat->id]) }}">
                                        {{ $bookingSeat->passenger?->first_name }} {{ $bookingSeat->passenger?->last_name }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $bookingSeat->passenger?->booking?->booking_reference ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $bookingSeat->flightSeat?->flight?->flight_number ?: '—' }}
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $bookingSeat->flightSeat?->flight?->departure_datetime?->format('Y-m-d H:i') ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-mono text-sm font-semibold text-slate-900">{{ $bookingSeat->flightSeat?->aircraftSeat?->seat_number ?: '—' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $bookingSeat->flightSeat?->aircraftSeat?->seatClass?->label ?: $bookingSeat->flightSeat?->aircraftSeat?->seatClass?->value ?: '—' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $bookingSeat->fare?->seatClass?->label ?: $bookingSeat->fare?->seatClass?->value ?: '—' }}
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $bookingSeat->currency?->value }}</p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900">
                                    {{ $bookingSeat->currency?->value }} {{ number_format((float) $bookingSeat->seat_price, 2) }}
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $bookingSeat->ticket?->ticket_number ?: 'Not issued' }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a class="icon-button" href="{{ route('role.booking-seats.show', ['id' => $bookingSeat->id]) }}" aria-label="View booking seat">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('update', $bookingSeat)
                                            @if (! $bookingSeat->ticket)
                                                <x-crud.edit-button
                                                    :href="route('role.booking-seats.edit', ['id' => $bookingSeat->id])"
                                                    label="Edit booking seat"
                                                />
                                            @endif
                                        @endcan
                                        @can('delete', $bookingSeat)
                                            @if (! $bookingSeat->ticket)
                                                <x-crud.delete-button
                                                    :action="route('role.booking-seats.destroy', ['id' => $bookingSeat->id])"
                                                    title="Remove booking seat?"
                                                    :message="'Remove seat ' . ($bookingSeat->flightSeat?->aircraftSeat?->seat_number ?: '') . ' from this booking?'"
                                                    aria-label="Delete booking seat"
                                                />
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($bookingSeats->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $bookingSeats->links() }}
                </div>
            @endif
        @else
            <x-crud.empty-state
                icon="seat"
                title="No booking seats found"
                description="Assign an available flight seat to a passenger booking."
            >
                @can('create', \App\Models\BookingSeat::class)
                    <a class="btn-primary" href="{{ route('role.booking-seats.create') }}">
                        <x-icon name="plus" class="h-4 w-4" /> Assign a seat
                    </a>
                @endcan
            </x-crud.empty-state>
        @endif
    </div>
</section>
@endsection
