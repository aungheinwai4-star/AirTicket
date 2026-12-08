@extends('layouts.admin-dashboard')

@section('title', 'Fare Details')
@section('description', 'Review fare details and pricing.')

@section('content')
@php
    $fare = $data;
@endphp

<section class="mx-auto max-w-4xl space-y-5">
    <x-crud.page-heading
        title="Fare Details"
        description="Review this flight's cabin fare and price breakdown."
        :back-url="route('role.fares.index')"
        back-label="Back to fares"
    >
        @can('update', $fare)
            <x-crud.edit-button
                :href="route('role.fares.edit', ['id' => $fare->id])"
                label="Edit fare"
                :show-label="true"
                class="btn-secondary"
            />
        @endcan
    </x-crud.page-heading>

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Flight</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $fare->flight?->flight_number ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Route</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $fare->flight?->departureAirport?->name ?: '—' }}
                    ({{ $fare->flight?->departureAirport?->airport_code ?: '—' }})
                    →
                    {{ $fare->flight?->arrivalAirport?->name ?: '—' }}
                    ({{ $fare->flight?->arrivalAirport?->airport_code ?: '—' }})
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Airline</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $fare->flight?->airline?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Cabin class</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $fare->seatClass?->label ?: $fare->seatClass?->value ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Departure</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $fare->flight?->departure_datetime?->format('Y-m-d H:i') ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Availability</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $fare->is_active ? 'Active' : 'Inactive' }}</dd>
            </div>
        </dl>
    </div>

    <div class="surface-card p-6">
        <h2 class="font-semibold text-slate-900">Price breakdown</h2>
        <dl class="mt-4 space-y-3 text-sm">
            <div class="flex justify-between gap-4">
                <dt class="text-slate-600">Base fare</dt>
                <dd class="font-medium text-slate-900">{{ $fare->currency?->value }} {{ number_format((float) $fare->base_fare, 2) }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-600">Tax</dt>
                <dd class="font-medium text-slate-900">{{ $fare->currency?->value }} {{ number_format((float) $fare->tax_amount, 2) }}</dd>
            </div>
            <div class="flex justify-between gap-4">
                <dt class="text-slate-600">Service fee</dt>
                <dd class="font-medium text-slate-900">{{ $fare->currency?->value }} {{ number_format((float) $fare->service_fee, 2) }}</dd>
            </div>
            <div class="flex justify-between gap-4 border-t border-slate-100 pt-3">
                <dt class="font-semibold text-slate-900">Total fare</dt>
                <dd class="text-lg font-bold text-slate-900">{{ $fare->currency?->value }} {{ number_format((float) $fare->total_fare, 2) }}</dd>
            </div>
        </dl>
    </div>

    @can('delete', $fare)
        <x-crud.delete-button
            :action="route('role.fares.destroy', ['id' => $fare->id])"
            title="Delete fare?"
            message="This fare will be permanently deleted."
            button-label="Delete fare"
            button-class="btn-secondary text-rose-600 hover:bg-rose-50"
            icon="trash-2"
        />
    @endcan
</section>
@endsection
