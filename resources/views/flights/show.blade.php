@extends('layouts.admin-dashboard')

@section('title', 'Flight Details')
@section('description', 'View flight details.')

@section('content')
@php
    $flight = $data;
    $statusLabel = data_get($flight, 'status.label') ?: data_get($flight, 'status.value', 'Unknown');
@endphp

<section class="mx-auto max-w-4xl space-y-5">
    <x-crud.page-heading
        title="Flight details"
        description="Review this flight and its calculated duration."
        :back-url="route('role.flights.index')"
        back-label="Back to flights"
    >
        @can('update', $flight)
            <x-crud.edit-button
                :href="route('role.flights.edit', ['id' => $flight->id])"
                label="Edit flight"
                :show-label="true"
                class="btn-secondary"
            />
        @endcan
    </x-crud.page-heading>

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Flight number</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $flight->flight_number }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Airline</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $flight->airline?->name ?: '—' }}
                    @if ($flight->airline?->airline_code)
                        <span class="ml-1 font-mono text-xs text-slate-500">({{ $flight->airline->airline_code }})</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Aircraft</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $flight->aircraft?->model ?: '—' }}
                    @if ($flight->aircraft?->aircraft_code)
                        <span class="ml-1 font-mono text-xs text-slate-500">({{ $flight->aircraft->aircraft_code }})</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $statusLabel }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Departure</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $flight->departureAirport?->name ?: '—' }}
                    @if ($flight->departureAirport?->airport_code)
                        <span class="font-mono text-xs text-slate-500">({{ $flight->departureAirport->airport_code }})</span>
                    @endif
                    <span class="block text-xs text-slate-500">{{ $flight->departure_datetime->format('Y-m-d H:i') }}</span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Arrival</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $flight->arrivalAirport?->name ?: '—' }}
                    @if ($flight->arrivalAirport?->airport_code)
                        <span class="font-mono text-xs text-slate-500">({{ $flight->arrivalAirport->airport_code }})</span>
                    @endif
                    <span class="block text-xs text-slate-500">{{ $flight->arrival_datetime->format('Y-m-d H:i') }}</span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Duration</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $flight->duration_label }}</dd>
            </div>
        </dl>
    </div>

    @can('delete', $flight)
        <x-crud.delete-button
            :action="route('role.flights.destroy', ['id' => $flight->id])"
            title="Delete flight?"
            :message="'This will move flight ' . $flight->flight_number . ' to the trash. Related records will remain intact.'"
            button-label="Delete flight"
            button-class="btn-secondary text-rose-600 hover:bg-rose-50"
            icon="trash-2"
        />
    @endcan
</section>
@endsection
