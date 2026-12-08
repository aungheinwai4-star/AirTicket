@extends('layouts.admin-dashboard')

@section('title', 'Airport Details')
@section('description', 'View airport details.')

@section('content')
@php
    $airport = $data;
    $statusLabel = data_get($airport, 'status.label') ?: data_get($airport, 'status.value', 'Unknown');
    $address = $airport->address;
    $addressLabel = collect([
        $address?->address_line_1,
        $address?->address_line_2,
        $address?->street?->name,
        $address?->ward?->name,
        $address?->township?->name,
        $address?->district?->name,
        $address?->state?->name,
        $address?->country?->name,
    ])->filter()->join(', ');
@endphp

<section class="mx-auto max-w-4xl space-y-5">
    <x-crud.page-heading
        title="Airport details"
        description="Review this airport record."
        :back-url="route('role.airports.index')"
        back-label="Back to airports"
    >
        @can('update', $airport)
            <x-crud.edit-button
                :href="route('role.airports.edit', ['id' => $airport->id])"
                label="Edit airport"
                :show-label="true"
                class="btn-secondary"
            />
        @endcan
    </x-crud.page-heading>

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Airport name</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $airport->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Airport code</dt>
                <dd class="mt-1 font-mono text-sm text-slate-800">{{ $airport->airport_code }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Address</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $addressLabel ?: 'No address available.' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $statusLabel }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Timezone</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $airport->timezone }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Latitude</dt>
                <dd class="mt-1 font-mono text-sm text-slate-800">{{ $airport->latitude ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Longitude</dt>
                <dd class="mt-1 font-mono text-sm text-slate-800">{{ $airport->longitude ?? '—' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Description</dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $airport->description ?: 'No description provided.' }}</dd>
            </div>
        </dl>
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
