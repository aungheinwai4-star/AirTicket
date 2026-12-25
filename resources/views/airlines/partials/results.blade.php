@php
    $airlinePage = $airlines;
    $airlineRecords = $airlinePage->getCollection();
    $activeCount = $airlineRecords->filter(fn ($airline) => data_get($airline, 'status.key') === 'active')->count();
@endphp

<div class="mb-4 grid gap-3 sm:grid-cols-2">
    <div class="surface-card p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total airlines</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ $airlinePage->total() }}</p>
    </div>
    <div class="surface-card p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Active on this page</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums text-emerald-600">{{ $activeCount }}</p>
    </div>
</div>

<div class="surface-card overflow-hidden">
    @if ($airlineRecords->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full min-w-[72rem] text-left">
                <thead>
                    <tr class="table-heading border-b border-slate-100">
                        <th class="px-5 py-3.5 font-medium">ID</th>
                        <th class="px-5 py-3.5 font-medium">Image</th>
                        <th class="px-5 py-3.5 font-medium sm:px-6">Airline</th>
                        <th class="px-5 py-3.5 font-medium">Code</th>
                        <th class="px-5 py-3.5 font-medium">Status ID</th>
                        <th class="px-5 py-3.5 font-medium">Status</th>
                        <th class="px-5 py-3.5 font-medium">Description</th>
                        <th class="px-5 py-3.5 text-right font-medium sm:px-6">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($airlineRecords as $airline)
                        @php
                            $airline->loadMissing('media');
                            $statusLabel = data_get($airline, 'status.label') ?: data_get($airline, 'status.value', 'Unknown');
                            $media = $airline->media->first();
                            $imageDataUri = null;

                            if ($media && \Illuminate\Support\Facades\Storage::disk('private')->exists($media->url)) {
                                $imageMimeType = $media->mime_type
                                    ?: \Illuminate\Support\Facades\Storage::disk('private')->mimeType($media->url)
                                    ?: 'application/octet-stream';
                                $imageDataUri = 'data:'.$imageMimeType.';base64,'.base64_encode(
                                    \Illuminate\Support\Facades\Storage::disk('private')->get($media->url)
                                );
                            }
                        @endphp
                        <tr class="transition-colors hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-500">{{ $airline->id }}</td>
                            <td class="px-5 py-4">
                                @if ($imageDataUri)
                                    <img
                                        src="{{ $imageDataUri }}"
                                        alt="{{ $airline->name }} logo"
                                        class="h-10 w-10 rounded-lg border border-slate-200 bg-white object-contain p-1"
                                        loading="lazy"
                                    >
                                @else
                                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600" aria-label="No airline image">
                                        <x-icon name="plane" class="h-[18px] w-[18px]" />
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 sm:px-6">
                                <div class="flex items-center gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">{{ data_get($airline, 'name', '—') }}</p>
                                        <p class="mt-0.5 max-w-sm truncate text-xs text-slate-500">
                                            {{ data_get($airline, 'description') ?: 'No description' }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <code class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-700">
                                    {{ data_get($airline, 'airline_code', '—') }}
                                </code>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-600">{{ $airline->status_id }}</td>
                            <td class="px-5 py-4">
                                <x-crud.status-badge
                                    :active="data_get($airline, 'status.key') === 'active'"
                                    :active-label="$statusLabel"
                                    :inactive-label="$statusLabel"
                                />
                            </td>
                            <td class="max-w-xs px-5 py-4 text-sm text-slate-600" title="{{ $airline->description }}">
                                {{ $airline->description ?: '—' }}
                            </td>
                            <td class="px-5 py-4 sm:px-6">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a class="icon-button" href="{{ route('role.airlines.show', ['id' => data_get($airline, 'id')]) }}" aria-label="View airline">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    @can('update', $airline)
                                        <x-crud.edit-button
                                            :href="route('role.airlines.edit', ['id' => data_get($airline, 'id')])"
                                            label="Edit airline"
                                        />
                                        <x-crud.delete-button
                                            :action="route('role.airlines.destroy', ['id' => data_get($airline, 'id')])"
                                            title="Delete airline?"
                                            :message="'This will move ' . data_get($airline, 'name', 'this airline') . ' to the trash. Related records will remain intact.'"
                                            :aria-label="'Delete ' . data_get($airline, 'name', 'airline')"
                                        />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($airlinePage->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $airlinePage->links() }}
            </div>
        @endif
    @else
        <x-crud.empty-state
            icon="plane"
            title="No airlines yet"
            description="Create the first airline record to start managing your airline catalog."
        >
            @can('create', \App\Models\Airline::class)
                <a class="btn-primary" href="{{ route('role.airlines.create') }}">
                    <x-icon name="plus" class="h-4 w-4" /> Add airline
                </a>
            @endcan
        </x-crud.empty-state>
    @endif
</div>
