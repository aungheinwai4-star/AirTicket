@php
    $aircraftPage = $aircraft;
    $aircraftRecords = $aircraftPage->getCollection();
    $activeCount = $aircraftRecords->filter(fn ($item) => data_get($item, 'status.key') === 'active')->count();
@endphp

<div class="mb-4 grid gap-3 sm:grid-cols-2">
    <div class="surface-card p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total aircraft</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ $aircraftPage->total() }}</p>
    </div>
    <div class="surface-card p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Active on this page</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums text-emerald-600">{{ $activeCount }}</p>
    </div>
</div>

<div class="surface-card overflow-hidden">
    @if ($aircraftRecords->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full min-w-[78rem] text-left">
                <thead>
                    <tr class="table-heading border-b border-slate-100">
                        <th class="px-5 py-3.5 font-medium">ID</th>
                        <th class="px-5 py-3.5 font-medium">Image</th>
                        <th class="px-5 py-3.5 font-medium">Aircraft</th>
                        <th class="px-5 py-3.5 font-medium">Code</th>
                        <th class="px-5 py-3.5 font-medium">Airline</th>
                        <th class="px-5 py-3.5 font-medium">Active seats</th>
                        <th class="px-5 py-3.5 font-medium">Status</th>
                        <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($aircraftRecords as $item)
                        @php
                            $statusLabel = data_get($item, 'status.label') ?: data_get($item, 'status.value', 'Unknown');
                            $media = $item->media->first();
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
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-500">{{ $item->id }}</td>
                            <td class="px-5 py-4">
                                @if ($imageDataUri)
                                    <img
                                        src="{{ $imageDataUri }}"
                                        alt="{{ $item->model }} aircraft"
                                        class="h-10 w-10 rounded-lg border border-slate-200 bg-white object-contain p-1"
                                        loading="lazy"
                                    >
                                @else
                                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600" aria-label="No aircraft image">
                                        <x-icon name="plane" class="h-[18px] w-[18px]" />
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold text-slate-800">{{ $item->model }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $item->manufacturer ?: 'Manufacturer not set' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <code class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-700">{{ $item->aircraft_code }}</code>
                            </td>
                            <td class="px-5 py-4 text-sm text-slate-700">{{ data_get($item, 'airline.name', '—') }}</td>
                            <td class="px-5 py-4 text-sm font-semibold tabular-nums text-slate-700">{{ $seatCapacityByAircraftId[$item->id] ?? 0 }}</td>
                            <td class="px-5 py-4">
                                <x-crud.status-badge
                                    :active="data_get($item, 'status.key') === 'active'"
                                    :active-label="$statusLabel"
                                    :inactive-label="$statusLabel"
                                />
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a class="icon-button" href="{{ route('role.aircraft.show', ['id' => $item->id]) }}" aria-label="View aircraft">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    @can('manage flights')
                                        <x-crud.edit-button
                                            :href="route('role.aircraft.edit', ['id' => $item->id])"
                                            label="Edit aircraft"
                                        />
                                        <x-crud.delete-button
                                            :action="route('role.aircraft.destroy', ['id' => $item->id])"
                                            title="Delete aircraft?"
                                            :message="'This will move ' . $item->model . ' to the trash. Related records will remain intact.'"
                                            :aria-label="'Delete ' . $item->model"
                                        />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($aircraftPage->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $aircraftPage->links() }}
            </div>
        @endif
    @else
        <x-crud.empty-state
            icon="plane"
            title="No aircraft yet"
            description="Create the first aircraft record to start managing your fleet."
        >
            @can('create', \App\Models\Aircraft::class)
                <a class="btn-primary" href="{{ route('role.aircraft.create') }}">
                    <x-icon name="plus" class="h-4 w-4" /> Add aircraft
                </a>
            @endcan
        </x-crud.empty-state>
    @endif
</div>
