@php
    $airportPage = $airports;
    $airportRecords = $airportPage->getCollection();
    $activeCount = $airportRecords->filter(fn ($airport) => data_get($airport, 'status.key') === 'active')->count();
@endphp

<div class="mb-4 grid gap-3 sm:grid-cols-2">
    <div class="surface-card p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total airports</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums text-slate-900">{{ $airportPage->total() }}</p>
    </div>
    <div class="surface-card p-4">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Active on this page</p>
        <p class="mt-2 text-2xl font-semibold tabular-nums text-emerald-600">{{ $activeCount }}</p>
    </div>
</div>

<div class="surface-card overflow-hidden">
    @if ($airportRecords->isNotEmpty())
        <div class="overflow-x-auto">
            <table class="w-full min-w-[76rem] text-left">
                <thead>
                    <tr class="table-heading border-b border-slate-100">
                        <th class="px-5 py-3.5 font-medium">ID</th>
                        <th class="px-5 py-3.5 font-medium">Airport</th>
                        <th class="px-5 py-3.5 font-medium">Code</th>
                        <th class="px-5 py-3.5 font-medium">Address</th>
                        <th class="px-5 py-3.5 font-medium">Coordinates</th>
                        <th class="px-5 py-3.5 font-medium">Timezone</th>
                        <th class="px-5 py-3.5 font-medium">Status</th>
                        <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($airportRecords as $airport)
                        @php
                            $statusLabel = data_get($airport, 'status.label') ?: data_get($airport, 'status.value', 'Unknown');
                            $addressLabel = collect([
                                data_get($airport, 'address.address_line_1'),
                                data_get($airport, 'address.township.name'),
                                data_get($airport, 'address.state.name'),
                                data_get($airport, 'address.country.name'),
                            ])->filter()->join(', ');
                        @endphp
                        <tr class="transition-colors hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-500">{{ data_get($airport, 'id') }}</td>
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold text-slate-800">{{ data_get($airport, 'name', '—') }}</p>
                                <p class="mt-0.5 max-w-sm truncate text-xs text-slate-500">{{ data_get($airport, 'description') ?: 'No description' }}</p>
                            </td>
                            <td class="px-5 py-4">
                                <code class="rounded-md bg-slate-100 px-2 py-1 text-xs text-slate-700">{{ data_get($airport, 'airport_code', '—') }}</code>
                            </td>
                            <td class="max-w-sm px-5 py-4 text-sm text-slate-600">{{ $addressLabel ?: '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-xs text-slate-600">
                                {{ data_get($airport, 'latitude') ?? '—' }}, {{ data_get($airport, 'longitude') ?? '—' }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-600">{{ data_get($airport, 'timezone', '—') }}</td>
                            <td class="px-5 py-4">
                                <x-crud.status-badge
                                    :active="data_get($airport, 'status.key') === 'active'"
                                    :active-label="$statusLabel"
                                    :inactive-label="$statusLabel"
                                />
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a class="icon-button" href="{{ route('role.airports.show', ['id' => data_get($airport, 'id')]) }}" aria-label="View airport">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    @can('manage flights')
                                        <x-crud.edit-button
                                            :href="route('role.airports.edit', ['id' => data_get($airport, 'id')])"
                                            label="Edit airport"
                                        />
                                        <x-crud.delete-button
                                            :action="route('role.airports.destroy', ['id' => data_get($airport, 'id')])"
                                            title="Delete airport?"
                                            :message="'This will move ' . data_get($airport, 'name', 'this airport') . ' to the trash. Related records will remain intact.'"
                                            :aria-label="'Delete ' . data_get($airport, 'name', 'airport')"
                                        />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($airportPage->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $airportPage->links() }}
            </div>
        @endif
    @else
        <x-crud.empty-state
            icon="map-pin"
            title="No airports yet"
            description="Create the first airport record to start managing your airport catalog."
        >
            @can('create', \App\Models\Airport::class)
                <a class="btn-primary" href="{{ route('role.airports.create') }}">
                    <x-icon name="plus" class="h-4 w-4" /> Add airport
                </a>
            @endcan
        </x-crud.empty-state>
    @endif
</div>
