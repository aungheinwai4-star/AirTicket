<div class="surface-card overflow-hidden">
    @if ($flights->count())
        <div class="overflow-x-auto">
            <table class="w-full min-w-[72rem] text-left">
                <thead>
                    <tr class="table-heading border-b border-slate-100">
                        <th class="px-5 py-3.5 font-medium">Flight</th>
                        <th class="px-5 py-3.5 font-medium">Airline</th>
                        <th class="px-5 py-3.5 font-medium">Route</th>
                        <th class="px-5 py-3.5 font-medium">Aircraft</th>
                        <th class="px-5 py-3.5 font-medium">Departure</th>
                        <th class="px-5 py-3.5 font-medium">Duration</th>
                        <th class="px-5 py-3.5 font-medium">Status</th>
                        <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($flights as $flight)
                        @php
                            $statusLabel = data_get($flight, 'status.label') ?: data_get($flight, 'status.value', 'Unknown');
                        @endphp
                        <tr class="transition-colors hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-sm font-semibold text-slate-800">
                                {{ $flight->flight_number }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                {{ data_get($flight, 'airline.name', '—') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                {{ data_get($flight, 'departureAirport.airport_code', '—') }}
                                <span class="text-slate-400">→</span>
                                {{ data_get($flight, 'arrivalAirport.airport_code', '—') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                {{ data_get($flight, 'aircraft.model', '—') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                {{ $flight->departure_datetime->format('Y-m-d H:i') }}
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{{ $flight->duration_label }}</td>
                            <td class="px-5 py-4">
                                <x-crud.status-badge
                                    :active="data_get($flight, 'status.key') === 'active'"
                                    :active-label="$statusLabel"
                                    :inactive-label="$statusLabel"
                                />
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a class="icon-button" href="{{ route('role.flights.show', ['id' => $flight->id]) }}" aria-label="View flight">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    @can('update', $flight)
                                        <x-crud.edit-button
                                            :href="route('role.flights.edit', ['id' => $flight->id])"
                                            label="Edit flight"
                                        />
                                        <x-crud.delete-button
                                            :action="route('role.flights.destroy', ['id' => $flight->id])"
                                            title="Delete flight?"
                                            :message="'This will move flight ' . $flight->flight_number . ' to the trash. Related records will remain intact.'"
                                            :aria-label="'Delete flight ' . $flight->flight_number"
                                        />
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($flights->hasPages())
            <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                {{ $flights->links() }}
            </div>
        @endif
    @else
        <x-crud.empty-state
            icon="plane"
            title="No flights yet"
            description="Create the first flight to start managing your schedule."
        >
            @can('create', \App\Models\Flight::class)
                <a class="btn-primary" href="{{ route('role.flights.create') }}">
                    <x-icon name="plus" class="h-4 w-4" /> Add flight
                </a>
            @endcan
        </x-crud.empty-state>
    @endif
</div>
