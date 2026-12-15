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
    >
        @can('update', $seatHold)
            <x-crud.edit-button
                :href="route('role.seats.holds.edit', ['id' => $seatHold->id])"
                label="Edit seat hold"
                :show-label="true"
                class="btn-secondary"
            />
        @endcan
    </x-crud.page-heading>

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
                <dd class="mt-1 text-sm font-semibold {{ $seatHold->is_active_hold ? 'text-emerald-700' : 'text-slate-600' }}">
                    {{ $seatHold->hold_status }}
                </dd>
                @if ($seatHold->is_active_hold)
                    <dd class="text-xs text-slate-500">{{ number_format($seatHold->remaining_seconds) }} second(s) remaining</dd>
                @endif
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Expires at</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $seatHold->expires_at->format('Y-m-d H:i:s') }}</dd>
            </div>
        </dl>
    </div>

    @can('delete', $seatHold)
        <x-crud.delete-button
            :action="route('role.seats.holds.destroy', ['id' => $seatHold->id])"
            title="Release seat hold?"
            :message="'Release the hold on seat ' . ($seatHold->flightSeat?->aircraftSeat?->seat_number ?: '') . '?'"
            button-label="Release seat hold"
            button-class="btn-secondary text-rose-600 hover:bg-rose-50"
        />
    @endcan
</section>
@endsection
