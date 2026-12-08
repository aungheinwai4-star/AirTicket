@extends('layouts.admin-dashboard')

@section('title', 'Booking Details')
@section('description', 'Review a database-backed booking.')

@section('content')
@php
    $statusLabel = $booking->status?->label ?: $booking->status?->value ?: '—';
@endphp

<section class="mx-auto max-w-4xl space-y-5">
    <x-crud.page-heading
        title="Booking details"
        description="Review booking, customer, flight, and calculated amount."
        :back-url="route('role.booking-records.index')"
        back-label="Back to booking records"
    >
        @can('update', $booking)
            <x-crud.edit-button
                :href="route('role.booking-records.edit', ['id' => $booking->id])"
                label="Edit booking"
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

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Booking reference</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $booking->booking_reference }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">PNR</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $booking->pnr ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $booking->user?->name ?: $booking->user?->email ?: '—' }}</dd>
                <dd class="text-xs text-slate-500">{{ $booking->user?->email }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Flight</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $booking->flight?->flight_number ?: '—' }}</dd>
                <dd class="text-xs text-slate-500">{{ $booking->flight?->airline?->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $statusLabel }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Currency / Total</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $booking->currency?->value }} {{ number_format((float) $booking->total_amount, 2) }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Booked at</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $booking->booked_at?->format('Y-m-d H:i') ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Cancelled at</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $booking->cancelled_at?->format('Y-m-d H:i') ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Passengers</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $booking->passengers->count() }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Payments</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $booking->payments->count() }}</dd>
            </div>
        </dl>
    </div>

    @can('delete', $booking)
        <x-crud.delete-button
            :action="route('role.booking-records.destroy', ['id' => $booking->id])"
            title="Delete booking?"
            :message="'Delete booking ' . $booking->booking_reference . '? Bookings with passengers or payments must be cancelled instead.'"
            button-label="Delete booking"
            button-class="btn-secondary text-rose-600 hover:bg-rose-50"
            icon="trash-2"
        />
    @endcan
</section>
@endsection
