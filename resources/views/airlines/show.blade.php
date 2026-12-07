@extends('layouts.admin-dashboard')

@section('title', 'Airline Details')
@section('description', 'View airline details.')

@section('content')
@php
    $airline = $data;
    $statusLabel = data_get($airline, 'status.label') ?: data_get($airline, 'status.value', 'Unknown');
    $currentImage = $airline->media->first();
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
        title="Airline details"
        description="Review this airline record."
        :back-url="route('role.airlines.index')"
        back-label="Back to airlines"
    >
        @can('update', $airline)
            <x-crud.edit-button
                :href="route('role.airlines.edit', ['id' => $airline->id])"
                label="Edit airline"
                :show-label="true"
                class="btn-secondary"
            />
        @endcan
    </x-crud.page-heading>

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            @if ($currentImageUrl)
                <div class="sm:col-span-2">
                    <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Airline image</dt>
                    <dd class="mt-2">
                        <img
                            src="{{ $currentImageUrl }}"
                            alt="{{ $airline->name }} logo"
                            class="h-32 w-32 rounded-xl border border-slate-200 bg-white object-contain p-2"
                        >
                    </dd>
                </div>
            @endif
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Airline name</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $airline->name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Airline code</dt>
                <dd class="mt-1 font-mono text-sm text-slate-800">{{ $airline->airline_code }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Status</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $statusLabel }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Logo file</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $currentImage?->original_filename ?: 'No logo uploaded' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Description</dt>
                <dd class="mt-1 whitespace-pre-line text-sm text-slate-700">
                    {{ $airline->description ?: 'No description provided.' }}
                </dd>
            </div>
        </dl>
    </div>

    @can('delete', $airline)
        <x-crud.delete-button
            :action="route('role.airlines.destroy', ['id' => $airline->id])"
            title="Delete airline?"
            :message="'This will move ' . $airline->name . ' to the trash. Related records will remain intact.'"
            button-label="Delete airline"
            button-class="btn-secondary text-rose-600 hover:bg-rose-50"
            icon="trash-2"
        />
    @endcan
</section>
@endsection
