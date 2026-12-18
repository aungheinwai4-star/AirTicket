@extends('layouts.admin-dashboard')

@section('title', 'Fare Details')
@section('description', 'Review fare details and pricing.')

@section('content')
@php
    $fare = $data;
    $cabinClass = $fare->seatClass?->label ?: $fare->seatClass?->value ?: 'Cabin class';
    $currencyCode = $fare->currency?->value ?: '—';
@endphp

<section class="mx-auto max-w-5xl space-y-5">
    <x-crud.page-heading
        title="Fare Details"
        description="Review this flight's cabin fare and price breakdown."
        :back-url="route('role.fares.index')"
        back-label="Back to fares"
    >
        @can('update', $fare)
            <a href="{{ route('role.fares.edit', ['id' => $fare->id]) }}" class="inline-flex min-h-10 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit fare
            </a>
        @endcan
    </x-crud.page-heading>

    <div class="surface-card overflow-hidden">
        <div class="border-b border-slate-200/80 bg-gradient-to-r from-blue-50 via-white to-sky-50 px-5 py-5 sm:px-7">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white text-blue-600 shadow-sm ring-1 ring-blue-100">
                        <x-icon name="ticket" class="h-6 w-6" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-blue-600">Cabin fare</p>
                        <h3 class="mt-1 text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $cabinClass }}</h3>
                        <p class="mt-1 text-sm text-slate-600">
                            Flight <span class="font-mono font-semibold text-slate-800">{{ $fare->flight?->flight_number ?: '—' }}</span>
                            <span class="mx-1 text-slate-400">·</span>
                            {{ $fare->flight?->airline?->name ?: 'Airline unavailable' }}
                            @if ($fare->flight?->airline?->airline_code)
                                <span class="font-mono text-xs text-slate-500">({{ $fare->flight->airline->airline_code }})</span>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="inline-flex rounded-full bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">
                        {{ $fare->is_promotional ? 'Promotional fare' : 'Standard fare' }}
                    </span>
                    <span class="inline-flex rounded-full bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 ring-1 ring-inset ring-blue-100">
                        {{ $fare->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
            </div>
        </div>

        <div class="grid gap-5 p-5 sm:p-7 lg:grid-cols-2">
            <div>
                <h2 class="font-semibold text-slate-900">Flight route</h2>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div class="min-w-0 rounded-xl border border-slate-200/80 border-l-4 border-l-blue-400 bg-slate-50/70 p-3 sm:p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Departure</p>
                        <p class="mt-2 font-mono text-lg font-bold text-slate-900">{{ $fare->flight?->departureAirport?->airport_code ?: '—' }}</p>
                        <p class="mt-1 break-words text-sm font-medium leading-5 text-slate-700">{{ $fare->flight?->departureAirport?->name ?: 'Airport unavailable' }}</p>
                        <p class="mt-2 text-xs font-medium tabular-nums text-slate-500">{{ $fare->flight?->departure_datetime?->format('Y-m-d H:i') ?: '—' }}</p>
                    </div>
                    <div class="min-w-0 rounded-xl border border-slate-200/80 border-l-4 border-l-sky-400 bg-slate-50/70 p-3 sm:p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Arrival</p>
                        <p class="mt-2 font-mono text-lg font-bold text-slate-900">{{ $fare->flight?->arrivalAirport?->airport_code ?: '—' }}</p>
                        <p class="mt-1 break-words text-sm font-medium leading-5 text-slate-700">{{ $fare->flight?->arrivalAirport?->name ?: 'Airport unavailable' }}</p>
                        <p class="mt-2 text-xs font-medium tabular-nums text-slate-500">{{ $fare->flight?->arrival_datetime?->format('Y-m-d H:i') ?: '—' }}</p>
                    </div>
                </div>
            </div>

            <section class="rounded-xl border border-slate-200/80 bg-white p-4 sm:p-5">
                <h2 class="font-semibold text-slate-900">Price breakdown</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-600">Base fare</dt>
                        <dd class="text-right font-medium tabular-nums text-slate-900">{{ $currencyCode }} {{ number_format((float) $fare->base_fare, 2) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-600">Tax</dt>
                        <dd class="text-right font-medium tabular-nums text-slate-900">{{ $currencyCode }} {{ number_format((float) $fare->tax_amount, 2) }}</dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-600">Service fee</dt>
                        <dd class="text-right font-medium tabular-nums text-slate-900">{{ $currencyCode }} {{ number_format((float) $fare->service_fee, 2) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 rounded-lg bg-blue-50 px-3 py-3">
                        <dt class="font-semibold text-slate-900">Total fare</dt>
                        <dd class="text-right text-lg font-bold tabular-nums text-blue-700">{{ $currencyCode }} {{ number_format((float) $fare->total_fare, 2) }}</dd>
                    </div>
                </dl>
            </section>
        </div>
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
