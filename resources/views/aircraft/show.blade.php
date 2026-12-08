@extends('layouts.admin-dashboard')

@section('title', 'Aircraft Details')
@section('description', 'View aircraft details.')

@section('content')
@php
    $aircraft = $data;
    $statusLabel = data_get($aircraft, 'status.label') ?: data_get($aircraft, 'status.value', 'Unknown');
    $currentImage = $aircraft->media->first();
    $currentImageUrl = null;

    if ($currentImage && \Illuminate\Support\Facades\Storage::disk('private')->exists($currentImage->url)) {
        $imageMimeType = $currentImage->mime_type
            ?: \Illuminate\Support\Facades\Storage::disk('private')->mimeType($currentImage->url)
            ?: 'application/octet-stream';
        $currentImageUrl = 'data:'.$imageMimeType.';base64,'.base64_encode(
            \Illuminate\Support\Facades\Storage::disk('private')->get($currentImage->url)
        );
    }
@endphp

<section class="mx-auto max-w-4xl space-y-5">
    <x-crud.page-heading
        title="Aircraft details"
        description="Review this aircraft record and its calculated active seat capacity."
        :back-url="route('role.aircraft.index')"
        back-label="Back to aircraft"
    >
        @can('update', $aircraft)
            <x-crud.edit-button
                :href="route('role.aircraft.edit', ['id' => $aircraft->id])"
                label="Edit aircraft"
                :show-label="true"
                class="btn-secondary"
            />
        @endcan
    </x-crud.page-heading>

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            @if ($currentImageUrl)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Aircraft image</dt>
                    <dd class="mt-2">
                        <img
                            src="{{ $currentImageUrl }}"
                            alt="{{ $aircraft->model }} aircraft"
                            class="h-32 w-32 rounded-xl border border-slate-200 bg-white object-contain p-2"
                        >
                    </dd>
                </div>
            @endif
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Aircraft model</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $aircraft->model }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Aircraft code / registration</dt>
                <dd class="mt-1 font-mono text-sm text-slate-800">{{ $aircraft->aircraft_code }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Airline</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $aircraft->airline?->name ?: '—' }}
                    @if ($aircraft->airline?->airline_code)
                        <span class="ml-1 font-mono text-xs text-slate-500">({{ $aircraft->airline->airline_code }})</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Manufacturer</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $aircraft->manufacturer ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Active seat capacity</dt>
                <dd class="mt-1 text-sm font-semibold tabular-nums text-slate-900">{{ $aircraft->seat_capacity }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $statusLabel }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Image file</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $currentImage?->original_filename ?: 'No image uploaded' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Description</dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $aircraft->description ?: 'No description provided.' }}</dd>
            </div>
        </dl>
    </div>

    @can('delete', $aircraft)
        <x-crud.delete-button
            :action="route('role.aircraft.destroy', ['id' => $aircraft->id])"
            title="Delete aircraft?"
            :message="'This will move ' . $aircraft->model . ' to the trash. Related records will remain intact.'"
            button-label="Delete aircraft"
            button-class="btn-secondary text-rose-600 hover:bg-rose-50"
            icon="trash-2"
        />
    @endcan
</section>
@endsection
