@extends('layouts.admin-dashboard')

@section('title', 'Flight Seat Inventory')
@section('description', 'Manage seat assignments and availability for scheduled flights.')

@section('content')
<section class="space-y-5">
    @include('dashboard.seats.partials.navigation')

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Flight Seat Inventory</h2>
            <p class="mt-1 text-sm text-slate-500">Assign aircraft seats to flights and review reservation status.</p>
        </div>
        @can('create', \App\Models\FlightSeat::class)
            <a class="btn-primary" href="{{ route('role.seats.flight-seats.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Assign flight seats
            </a>
        @endcan
    </div>

    <form method="GET" action="{{ route('role.seats.flight-seats.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
        <label class="text-xs font-semibold text-slate-600">
            Search
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Flight, seat, or airline" class="input-control mt-1.5">
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Flight
            <select name="flight_id" class="input-control mt-1.5">
                <option value="">All flights</option>
                @foreach ($flights as $flightOption)
                    <option value="{{ $flightOption->id }}" @selected((string) request('flight_id') === (string) $flightOption->id)>
                        {{ $flightOption->flight_number }} — {{ $flightOption->departureAirport?->airport_code }} to {{ $flightOption->arrivalAirport?->airport_code }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Status
            <select name="status_id" class="input-control mt-1.5">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->id }}" @selected((string) request('status_id') === (string) $status->id)>
                        {{ $status->label ?: $status->value }}
                    </option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Filter seats</button>
            <a href="{{ route('role.seats.flight-seats.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($flightseats->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[70rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium">Flight</th>
                            <th class="px-5 py-3.5 font-medium">Seat</th>
                            <th class="px-5 py-3.5 font-medium">Aircraft</th>
                            <th class="px-5 py-3.5 font-medium">Status</th>
                            <th class="px-5 py-3.5 font-medium">Bookings</th>
                            <th class="px-5 py-3.5 font-medium">Active hold</th>
                            <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($flightseats as $seat)
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-sm text-slate-800">{{ $seat->flight?->flight_number ?: '—' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $seat->flight?->departureAirport?->airport_code ?: '—' }}
                                        to {{ $seat->flight?->arrivalAirport?->airport_code ?: '—' }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $seat->flight?->departure_datetime?->format('Y-m-d H:i') ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-mono text-sm font-semibold text-slate-900">{{ $seat->aircraftSeat?->seat_number ?: '—' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $seat->aircraftSeat?->seatClass?->label ?: $seat->aircraftSeat?->seatClass?->value ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-sm text-slate-700">{{ $seat->aircraftSeat?->aircraft?->aircraft_code ?: '—' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $seat->aircraftSeat?->aircraft?->model }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <span class="text-sm font-medium text-slate-700">{{ $seat->status?->label ?: $seat->status?->value ?: '—' }}</span>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ number_format($seat->booking_seats_count) }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $seat->has_active_hold ? 'Yes' : 'No' }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a class="icon-button" href="{{ route('role.seats.flight-seats.show', ['flightSeat' => $seat->id]) }}" aria-label="View flight seat">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('update', $seat)
                                            <x-crud.edit-button
                                                :href="route('role.seats.flight-seats.edit', ['flightSeat' => $seat->id])"
                                                label="Edit flight seat"
                                            />
                                            @if ((int) $seat->booking_seats_count === 0 && ! $seat->has_seat_hold_record)
                                                <x-crud.delete-button
                                                    :action="route('role.seats.flight-seats.destroy', ['flightSeat' => $seat->id])"
                                                    title="Delete flight seat assignment?"
                                                    :message="'Remove seat ' . ($seat->aircraftSeat?->seat_number ?: '') . ' from flight ' . ($seat->flight?->flight_number ?: '') . '?'"
                                                    aria-label="Delete flight seat assignment"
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
            @if ($flightseats->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $flightseats->links() }}
                </div>
            @endif
        @else
            <x-crud.empty-state
                icon="seat"
                title="No flight seats found"
                description="Assign aircraft seats to a flight to build its seat inventory."
            >
                @can('create', \App\Models\FlightSeat::class)
                    <a class="btn-primary" href="{{ route('role.seats.flight-seats.create') }}">
                        <x-icon name="plus" class="h-4 w-4" /> Assign flight seats
                    </a>
                @endcan
            </x-crud.empty-state>
        @endif
    </div>
</section>
@endsection
