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

<section class="mx-auto max-w-5xl space-y-5">
    <x-crud.page-heading
        title="Aircraft details"
        description="Review this aircraft record and its calculated active seat capacity."
        :back-url="route('role.aircraft.index')"
        back-label="Back to aircraft"
    >
        @can('update', $aircraft)
            <a href="{{ route('role.aircraft.edit', ['id' => $aircraft->id]) }}" class="btn-primary whitespace-nowrap">
                <x-icon name="pencil" class="h-4 w-4" />
                Edit aircraft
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
                        <p class="whitespace-nowrap text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Aircraft profile</p>
                        <h3 class="mt-1 break-words text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $aircraft->model }}</h3>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-slate-500">
                            <span>Registration</span>
                            <span class="rounded-md bg-white px-2 py-1 font-mono font-semibold text-slate-700 ring-1 ring-slate-200">{{ $aircraft->aircraft_code }}</span>
                        </div>
                    </div>
                </div>
                @if ($currentImageUrl)
                    <img
                        src="{{ $currentImageUrl }}"
                        alt="{{ $aircraft->model }} aircraft"
                        width="128"
                        height="80"
                        class="shrink-0 rounded-lg border border-slate-200 bg-white object-cover shadow-sm"
                    >
                @endif
            </div>
        </div>

        <div class="p-6 sm:p-8">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Airline</dt>
                    <dd class="mt-2 text-sm font-medium text-slate-800">
                        {{ $aircraft->airline?->name ?: '—' }}
                        @if ($aircraft->airline?->airline_code)
                            <span class="ml-1 font-mono text-xs text-slate-500">({{ $aircraft->airline->airline_code }})</span>
                        @endif
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Manufacturer</dt>
                    <dd class="mt-2 text-sm font-medium text-slate-800">{{ $aircraft->manufacturer ?: '—' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Active seat capacity</dt>
                    <dd class="mt-2 text-lg font-bold tabular-nums text-slate-900">{{ $aircraft->seat_capacity }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
                    <dd class="mt-2">
                        <span class="inline-flex rounded-full bg-indigo-50 px-2.5 py-1 text-sm font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-100">{{ $statusLabel }}</span>
                    </dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-4 sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Image file</dt>
                    <dd class="mt-2 text-sm font-medium text-slate-800">{{ $currentImage?->original_filename ?: 'No image uploaded' }}</dd>
                </div>
                <div class="border-t border-slate-200/80 pt-5 sm:col-span-2">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Description</dt>
                    <dd class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $aircraft->description ?: 'No description provided.' }}</dd>
                </div>
            </dl>
        </div>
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
