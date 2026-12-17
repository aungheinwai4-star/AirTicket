@extends('layouts.admin-dashboard')

@section('title', 'Flight Details')
@section('description', 'View flight details.')

@section('content')
@php
    $flight = $data;
    $statusLabel = data_get($flight, 'status.label') ?: data_get($flight, 'status.value', 'Unknown');
@endphp

<section class="mx-auto max-w-5xl space-y-5">
    <x-crud.page-heading
        title="Flight details"
        description="Review this flight and its calculated duration."
        :back-url="route('role.flights.index')"
        back-label="Back to flights"
    >
        @can('update', $flight)
            <a href="{{ route('role.flights.edit', ['id' => $flight->id]) }}" class="btn-primary whitespace-nowrap">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit flight
            </a>
        @endcan
    </x-crud.page-heading>

    <div class="surface-card overflow-hidden">
        <div class="border-b border-slate-200/80 bg-gradient-to-r from-indigo-50 via-white to-sky-50 px-5 py-4 sm:px-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm ring-1 ring-indigo-100">
                        <x-icon name="plane" class="h-6 w-6" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Flight itinerary</p>
                        <h3 class="mt-1 font-mono text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $flight->flight_number }}</h3>
                    </div>
                </div>
                <span class="inline-flex rounded-full bg-indigo-50 px-3 py-1.5 text-sm font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-100">{{ $statusLabel }}</span>
            </div>
        </div>

        <div class="space-y-5 p-5 sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Flight route</p>
                    <p class="mt-1 text-sm text-slate-600">Departure and arrival schedule</p>
                </div>
                <span class="inline-flex items-center gap-2 rounded-full bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-100">
                    <x-icon name="clock-3" class="h-4 w-4" />
                    {{ $flight->duration_label }}
                </span>
            </div>

            <div class="relative grid grid-cols-2 gap-x-10 gap-y-3">
                <span class="pointer-events-none absolute left-1/2 top-1/2 z-10 flex h-8 w-8 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white text-indigo-600 shadow-sm ring-1 ring-indigo-100">
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </span>
                <section class="min-w-0 rounded-xl border border-slate-200/80 border-l-4 border-l-indigo-400 bg-slate-50/70 p-3 sm:p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Departure</p>
                    <p class="mt-2 font-mono text-lg font-bold tracking-tight text-slate-900">{{ $flight->departureAirport?->airport_code ?: '—' }}</p>
                    <p class="mt-1 break-words text-sm font-medium leading-5 text-slate-700">{{ $flight->departureAirport?->name ?: 'Airport unavailable' }}</p>
                    <p class="mt-2 break-words text-xs font-medium tabular-nums text-slate-500">{{ $flight->departure_datetime->format('Y-m-d H:i') }}</p>
                </section>

                <section class="min-w-0 rounded-xl border border-slate-200/80 border-l-4 border-l-sky-400 bg-slate-50/70 p-3 sm:p-4">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Arrival</p>
                    <p class="mt-2 font-mono text-lg font-bold tracking-tight text-slate-900">{{ $flight->arrivalAirport?->airport_code ?: '—' }}</p>
                    <p class="mt-1 break-words text-sm font-medium leading-5 text-slate-700">{{ $flight->arrivalAirport?->name ?: 'Airport unavailable' }}</p>
                    <p class="mt-2 break-words text-xs font-medium tabular-nums text-slate-500">{{ $flight->arrival_datetime->format('Y-m-d H:i') }}</p>
                </section>
            </div>

            <dl class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Airline</dt>
                    <dd class="mt-2 text-sm font-medium text-slate-800">
                        {{ $flight->airline?->name ?: '—' }}
                        @if ($flight->airline?->airline_code)
                            <span class="ml-1 font-mono text-xs text-slate-500">({{ $flight->airline->airline_code }})</span>
                        @endif
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Aircraft</dt>
                    <dd class="mt-2 text-sm font-medium text-slate-800">
                        {{ $flight->aircraft?->model ?: '—' }}
                        @if ($flight->aircraft?->aircraft_code)
                            <span class="ml-1 font-mono text-xs text-slate-500">({{ $flight->aircraft->aircraft_code }})</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </div>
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
