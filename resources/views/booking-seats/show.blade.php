@extends('layouts.admin-dashboard')

@section('title', 'Booking Seat Details')
@section('description', 'Review the booking seat, fare, and ticket.')

@section('content')
<section class="mx-auto max-w-4xl space-y-5">
    <x-crud.page-heading
        title="Booking seat details"
        description="Review the passenger, flight seat, fare calculation, and ticket state."
        :back-url="route('role.booking-seats.index')"
        back-label="Back to booking seats"
    >
        @can('update', $bookingSeat)
            @if (! $bookingSeat->ticket)
                <x-crud.edit-button
                    :href="route('role.booking-seats.edit', ['id' => $bookingSeat->id])"
                    label="Edit booking seat"
                    :show-label="true"
                    class="btn-secondary"
                />
            @endif
        @endcan
    </x-crud.page-heading>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Passenger</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $bookingSeat->passenger?->first_name }} {{ $bookingSeat->passenger?->last_name }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Booking reference</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    <a class="text-blue-700 hover:underline" href="{{ route('role.booking-records.show', ['id' => $bookingSeat->passenger?->booking_id]) }}">
                        {{ $bookingSeat->passenger?->booking?->booking_reference ?: '—' }}
                    </a>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Flight</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $bookingSeat->flightSeat?->flight?->flight_number ?: '—' }}</dd>
                <dd class="text-xs text-slate-500">{{ $bookingSeat->flightSeat?->flight?->departure_datetime?->format('Y-m-d H:i') ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Assigned seat</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $bookingSeat->flightSeat?->aircraftSeat?->seat_number ?: '—' }}</dd>
                <dd class="text-xs text-slate-500">
                    {{ $bookingSeat->flightSeat?->aircraftSeat?->seatClass?->label ?: $bookingSeat->flightSeat?->aircraftSeat?->seatClass?->value ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Fare / currency</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $bookingSeat->fare?->seatClass?->label ?: $bookingSeat->fare?->seatClass?->value ?: '—' }}
                    · {{ $bookingSeat->currency?->label ?: $bookingSeat->currency?->value ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Base fare</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ number_format((float) $bookingSeat->base_fare, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Tax</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ number_format((float) $bookingSeat->tax_amount, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Service fee</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ number_format((float) $bookingSeat->service_fee, 2) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Calculated seat price</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $bookingSeat->currency?->value }} {{ number_format((float) $bookingSeat->seat_price, 2) }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Ticket</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $bookingSeat->ticket?->ticket_number ?: 'Not issued' }}</dd>
                @if ($bookingSeat->ticket)
                    <dd class="text-xs text-slate-500">
                        {{ $bookingSeat->ticket->ticketStatus?->label ?: $bookingSeat->ticket->ticketStatus?->value }}
                    </dd>
                @endif
            </div>
        </dl>
    </div>

    @can('delete', $bookingSeat)
        @if (! $bookingSeat->ticket)
            <x-crud.delete-button
                :action="route('role.booking-seats.destroy', ['id' => $bookingSeat->id])"
                title="Remove booking seat?"
                :message="'Remove seat ' . ($bookingSeat->flightSeat?->aircraftSeat?->seat_number ?: '') . ' from this booking?'"
                button-label="Remove booking seat"
                button-class="btn-secondary text-rose-600 hover:bg-rose-50"
            />
        @else
            <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                This booking seat has a ticket record and cannot be changed or removed.
            </div>
        @endif
    @endcan
</section>
@endsection
