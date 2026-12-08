@extends('layouts.admin-dashboard')

@section('title', 'Flight Seat Details')
@section('description', 'View flight seat assignment details.')

@section('content')
<section class="mx-auto max-w-4xl space-y-5">
    @include('dashboard.seats.partials.navigation')

    <x-crud.page-heading
        title="Flight seat details"
        description="Review the assigned aircraft seat, flight status, and reservation activity."
        :back-url="route('role.seats.flight-seats.index')"
        back-label="Back to flight seats"
    >
        @can('update', $data)
            <x-crud.edit-button
                :href="route('role.seats.flight-seats.edit', ['flightSeat' => $data->id])"
                label="Edit flight seat"
                :show-label="true"
                class="btn-secondary"
            />
        @endcan
    </x-crud.page-heading>

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Flight</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $data->flight?->flight_number ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Route</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $data->flight?->departureAirport?->airport_code ?: '—' }}
                    to {{ $data->flight?->arrivalAirport?->airport_code ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Departure</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $data->flight?->departure_datetime?->format('Y-m-d H:i') ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Aircraft</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $data->aircraftSeat?->aircraft?->aircraft_code ?: '—' }}
                    · {{ $data->aircraftSeat?->aircraft?->model ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Seat</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $data->aircraftSeat?->seat_number ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Cabin class</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $data->aircraftSeat?->seatClass?->label ?: $data->aircraftSeat?->seatClass?->value ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $data->status?->label ?: $data->status?->value ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Booking seats</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ number_format($data->booking_seats_count) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Active hold</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $data->has_active_hold ? 'Yes' : 'No' }}</dd>
            </div>
        </dl>
    </div>

    @can('delete', $data)
        @if ((int) $data->booking_seats_count === 0 && ! $data->has_seat_hold_record)
            <x-crud.delete-button
                :action="route('role.seats.flight-seats.destroy', ['flightSeat' => $data->id])"
                title="Delete flight seat assignment?"
                :message="'Remove seat ' . ($data->aircraftSeat?->seat_number ?: '') . ' from flight ' . ($data->flight?->flight_number ?: '') . '?'"
                button-label="Delete assignment"
                button-class="btn-secondary text-rose-600 hover:bg-rose-50"
                aria-label="Delete flight seat assignment"
            />
        @else
            <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                This assignment has booking or hold records and cannot be deleted.
            </div>
        @endif
    @endcan
</section>
@endsection
