@extends('layouts.admin-dashboard')

@section('title', 'Airport Details')
@section('description', 'View airport details.')

@section('content')
@php
    $airport = $data;
    $statusLabel = data_get($airport, 'status.label') ?: data_get($airport, 'status.value', 'Unknown');
    $address = $airport->address;
    $addressDetails = [
        ['label' => 'Address line 1', 'value' => $address?->address_line_1],
        ['label' => 'Address line 2', 'value' => $address?->address_line_2],
        ['label' => 'Building', 'value' => $address?->building_name],
        ['label' => 'Unit number', 'value' => $address?->unit_number],
        ['label' => 'Landmark', 'value' => $address?->landmark],
        ['label' => 'Postal code', 'value' => $address?->postal_code],
        ['label' => 'Street', 'value' => $address?->street?->name],
        ['label' => 'Ward', 'value' => $address?->ward?->name],
        ['label' => 'Township', 'value' => $address?->township?->name],
        ['label' => 'District / City', 'value' => $address?->district?->name],
        ['label' => 'State / Region', 'value' => $address?->state?->name],
        ['label' => 'Country', 'value' => $address?->country?->name],
    ];
@endphp

<section class="mx-auto max-w-5xl space-y-5">
    <x-crud.page-heading
        title="Airport details"
        description="Review this airport record."
        :back-url="route('role.airports.index')"
        back-label="Back to airports"
    >
        @can('update', $airport)
            <a href="{{ route('role.airports.edit', ['id' => $airport->id]) }}" class="btn-primary whitespace-nowrap">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit airport
            </a>
        @endcan
    </x-crud.page-heading>

    <div class="surface-card overflow-hidden">
        <div class="border-b border-slate-200/80 bg-gradient-to-r from-indigo-50 via-white to-sky-50 px-6 py-6 sm:px-8">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white text-indigo-600 shadow-sm ring-1 ring-indigo-100">
                        <x-icon name="map-pin" class="h-7 w-7" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Airport profile</p>
                        <h3 class="mt-1 truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $airport->name }}</h3>
                        <p class="mt-1 text-sm text-slate-500">Airport code <span class="ml-1 rounded-md bg-white px-2 py-1 font-mono font-semibold text-slate-700 ring-1 ring-slate-200">{{ $airport->airport_code }}</span></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-6 sm:p-8">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 sm:col-span-2">
                    <h4 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Address details</h4>
                    <dl class="mt-4 grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($addressDetails as $detail)
                            <div class="min-w-0">
                                <dt class="text-xs font-medium text-slate-500">{{ $detail['label'] }}</dt>
                                <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $detail['value'] ?: '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
                    <dd class="mt-2">
                        <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-1 text-sm font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-100">{{ $statusLabel }}</span>
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Timezone</dt>
                    <dd class="mt-2 text-sm font-medium text-slate-800">{{ $airport->timezone }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Latitude</dt>
                    <dd class="mt-2 font-mono text-sm font-medium tabular-nums text-slate-800">{{ $airport->latitude ?? '—' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Longitude</dt>
                    <dd class="mt-2 font-mono text-sm font-medium tabular-nums text-slate-800">{{ $airport->longitude ?? '—' }}</dd>
                </div>
                <div class="border-t border-slate-200/80 pt-5 sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Description</dt>
                    <dd class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $airport->description ?: 'No description provided.' }}</dd>
                </div>
            </dl>
        </div>
    </div>

    @can('delete', $airport)
        <x-crud.delete-button
            :action="route('role.airports.destroy', ['id' => $airport->id])"
            title="Delete airport?"
            :message="'This will move ' . $airport->name . ' to the trash. Related records will remain intact.'"
            button-label="Delete airport"
            button-class="btn-secondary text-rose-600 hover:bg-rose-50"
            icon="trash-2"
        />
    @endcan
</section>
@endsection
