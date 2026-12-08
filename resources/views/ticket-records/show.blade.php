@extends('layouts.admin-dashboard')

@section('title', 'Ticket Details')
@section('description', 'Review the ticket, passenger, and booking seat.')

@section('content')
@php($statusKey = $ticket->ticketStatus?->key)

<section class="mx-auto max-w-4xl space-y-5">
    <x-crud.page-heading
        title="Ticket details"
        description="Review the ticket record and its associated booking seat."
        :back-url="route('role.ticket-records.index')"
        back-label="Back to ticket records"
    >
        @can('update', $ticket)
            @if ($statusKey === 'issued')
                <x-crud.edit-button
                    :href="route('role.ticket-records.edit', ['id' => $ticket->id])"
                    label="Edit ticket"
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
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Ticket number</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $ticket->ticket_number }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Ticket status</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $ticket->ticketStatus?->label ?: $ticket->ticketStatus?->value ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Booking reference / PNR</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    <a class="text-blue-700 hover:underline" href="{{ route('role.booking-records.show', ['id' => $ticket->bookingSeat?->passenger?->booking_id]) }}">
                        {{ $ticket->bookingSeat?->passenger?->booking?->booking_reference ?: '—' }}
                    </a>
                    / {{ $ticket->bookingSeat?->passenger?->booking?->pnr ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Passenger</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $ticket->bookingSeat?->passenger?->first_name }} {{ $ticket->bookingSeat?->passenger?->last_name }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Flight</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $ticket->bookingSeat?->flightSeat?->flight?->flight_number ?: '—' }}
                </dd>
                <dd class="text-xs text-slate-500">
                    {{ $ticket->bookingSeat?->flightSeat?->flight?->departure_datetime?->format('Y-m-d H:i') ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Assigned seat / class</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">
                    {{ $ticket->bookingSeat?->flightSeat?->aircraftSeat?->seat_number ?: '—' }}
                </dd>
                <dd class="text-xs text-slate-500">
                    {{ $ticket->bookingSeat?->flightSeat?->aircraftSeat?->seatClass?->label ?: $ticket->bookingSeat?->flightSeat?->aircraftSeat?->seatClass?->value ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Seat price</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $ticket->bookingSeat?->currency?->value }} {{ number_format((float) $ticket->bookingSeat?->seat_price, 2) }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Issued at</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $ticket->issued_at?->format('Y-m-d H:i') ?: '—' }}</dd>
            </div>
        </dl>
    </div>

    @can('delete', $ticket)
        @if ($statusKey === 'issued')
            <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Issued tickets cannot be deleted. Cancel or refund this ticket first.
            </div>
        @else
            <x-crud.delete-button
                :action="route('role.ticket-records.destroy', ['id' => $ticket->id])"
                title="Delete ticket record?"
                :message="'Delete ticket ' . $ticket->ticket_number . '? This action cannot be undone.'"
                button-label="Delete ticket"
                button-class="btn-secondary text-rose-600 hover:bg-rose-50"
                icon="trash-2"
            />
        @endif
    @endcan
</section>
@endsection
