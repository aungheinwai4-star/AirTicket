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

<section class="mx-auto max-w-5xl space-y-5">
    <x-crud.page-heading
        title="Airline details"
        description="Review this airline record."
        :back-url="route('role.airlines.index')"
        back-label="Back to airlines"
    >
        @can('update', $airline)
            <a href="{{ route('role.airlines.edit', ['id' => $airline->id]) }}" class="btn-primary whitespace-nowrap">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit airline
            </a>
        @endcan
    </x-crud.page-heading>

    <div class="surface-card overflow-hidden">
        <div class="border-b border-slate-200/80 bg-gradient-to-r from-indigo-50 via-white to-sky-50 px-5 py-4 sm:px-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="flex min-w-0 items-center gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm ring-1 ring-indigo-100">
                        <x-icon name="plane" class="h-6 w-6" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Airline profile</p>
                        <h3 class="mt-1 break-words text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $airline->name }}</h3>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                            <span>Airline code</span>
                            <span class="rounded-md bg-white px-2 py-1 font-mono font-semibold text-slate-700 ring-1 ring-slate-200">{{ $airline->airline_code }}</span>
                        </div>
                    </div>
                </div>
                @if ($currentImageUrl)
                    <img
                        src="{{ $currentImageUrl }}"
                        alt="{{ $airline->name }} logo"
                        width="128"
                        height="80"
                        class="h-20 w-32 shrink-0 rounded-lg border border-slate-200 bg-white object-contain p-2 shadow-sm"
                    >
                @endif
            </div>
        </div>

        <div class="p-6 sm:p-8">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
                    <dd class="mt-2">
                        <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-1 text-sm font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-100">{{ $statusLabel }}</span>
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Logo file</dt>
                    <dd class="mt-2 break-words text-sm font-medium text-slate-800">{{ $currentImage?->original_filename ?: 'No logo uploaded' }}</dd>
                </div>
                <div class="border-t border-slate-200/80 pt-5 sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Description</dt>
                    <dd class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $airline->description ?: 'No description provided.' }}</dd>
                </div>
            </dl>
        </div>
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
