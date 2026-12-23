@extends('layouts.admin-dashboard')

@section('title', 'Seat Hold Details')
@section('description', 'Review a held flight seat and its expiration.')

@section('content')
<section class="mx-auto max-w-4xl space-y-5">
    @include('dashboard.seats.partials.navigation')

    <x-crud.page-heading
        title="Seat hold details"
        description="Review the customer, seat, and calculated hold state."
        :back-url="route('role.seats.holds.index')"
        back-label="Back to seat holds"
    />

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @php
        $passenger = $seatHold->bookingPassenger;
        $customerName = $seatHold->user?->name ?: trim(($passenger?->first_name ?? '') . ' ' . ($passenger?->last_name ?? ''));
        $customerEmail = $seatHold->user?->email ?: $passenger?->email;
        $customerPhone = $passenger?->phone;
    @endphp

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Flight</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $seatHold->flightSeat?->flight?->flight_number ?: '—' }}</dd>
                <dd class="text-xs text-slate-500">{{ $seatHold->flightSeat?->flight?->departure_datetime?->format('Y-m-d H:i') ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Seat</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $seatHold->flightSeat?->aircraftSeat?->seat_number ?: '—' }}</dd>
                <dd class="text-xs text-slate-500">
                    {{ $seatHold->flightSeat?->aircraftSeat?->seatClass?->label ?: $seatHold->flightSeat?->aircraftSeat?->seatClass?->value ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $customerName ?: '—' }}</dd>
                <dd class="text-xs text-slate-500">{{ $customerEmail ?: '—' }}</dd>
                <dd class="text-xs text-slate-500">{{ $customerPhone ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Hold status</dt>
                @if ($seatHold->is_active_hold)
                    <dd data-admin-seat-hold-countdown data-expires-at="{{ $seatHold->expires_at->getTimestamp() * 1000 }}" class="mt-1">
                        <span data-admin-seat-hold-active class="text-sm font-semibold text-emerald-700">Active</span>
                        <span data-admin-seat-hold-expired class="hidden text-sm font-semibold text-slate-600" hidden>Expired</span>
                        <span data-admin-seat-hold-remaining class="block text-xs text-slate-500">
                            <time data-admin-seat-hold-time aria-live="off">{{ intdiv($seatHold->remaining_seconds, 60) }}:{{ str_pad((string) ($seatHold->remaining_seconds % 60), 2, '0', STR_PAD_LEFT) }}</time> remaining
                        </span>
                    </dd>
                @else
                    <dd class="mt-1 text-sm font-semibold text-slate-600">Expired</dd>
                @endif
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Expires at</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $seatHold->expires_at->format('Y-m-d H:i:s') }}</dd>
            </div>
        </dl>
    </div>

</section>
@endsection
