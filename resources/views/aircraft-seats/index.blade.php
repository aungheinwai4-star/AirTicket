@extends('layouts.admin-dashboard')

@section('title', 'Aircraft Seat Inventory')
@section('description', 'Manage seats configured for each aircraft.')

@section('content')
<section class="space-y-5">
    @include('dashboard.seats.partials.navigation')

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Aircraft Seat Inventory</h2>
            <p class="mt-1 text-sm text-slate-500">Manage seat numbers, cabin classes, and aircraft assignments.</p>
        </div>
        @can('create', \App\Models\AircraftSeat::class)
            <a class="btn-primary" href="{{ route('role.seats.aircraft-seats.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Add aircraft seat
            </a>
        @endcan
    </div>

    <form method="GET" action="{{ route('role.seats.aircraft-seats.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-5">
        <label class="text-xs font-semibold text-slate-600">
            Search
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Seat, aircraft, or airline" class="input-control mt-1.5">
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Aircraft
            <select name="aircraft_id" class="input-control mt-1.5">
                <option value="">All aircraft</option>
                @foreach ($aircraft as $aircraftOption)
                    <option value="{{ $aircraftOption->id }}" @selected((string) request('aircraft_id') === (string) $aircraftOption->id)>
                        {{ $aircraftOption->aircraft_code }} — {{ $aircraftOption->model }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Seat class
            <select name="seat_class_id" class="input-control mt-1.5">
                <option value="">All classes</option>
                @foreach ($seatClasses as $seatClass)
                    <option value="{{ $seatClass->id }}" @selected((string) request('seat_class_id') === (string) $seatClass->id)>
                        {{ $seatClass->label ?: $seatClass->value }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Availability
            <select name="is_active" class="input-control mt-1.5">
                <option value="">All statuses</option>
                <option value="1" @selected(request('is_active') === '1')>Active</option>
                <option value="0" @selected(request('is_active') === '0')>Inactive</option>
            </select>
        </label>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Filter seats</button>
            <a href="{{ route('role.seats.aircraft-seats.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($aircraftseats->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[68rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium">Aircraft</th>
                            <th class="px-5 py-3.5 font-medium">Seat</th>
                            <th class="px-5 py-3.5 font-medium">Cabin class</th>
                            <th class="px-5 py-3.5 font-medium">Seat type</th>
                            <th class="px-5 py-3.5 font-medium">Flight assignments</th>
                            <th class="px-5 py-3.5 font-medium">Status</th>
                            <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($aircraftseats as $seat)
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <p class="font-semibold text-sm text-slate-800">{{ $seat->aircraft?->aircraft_code ?: '—' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $seat->aircraft?->airline?->name }} · {{ $seat->aircraft?->model }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-mono text-sm font-semibold text-slate-900">{{ $seat->seat_number }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Row {{ $seat->row_number ?: '—' }} · Column {{ $seat->seat_column ?: '—' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $seat->seatClass?->label ?: $seat->seatClass?->value ?: '—' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $seat->seatType?->label ?: $seat->seatType?->value ?: '—' }}</td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ number_format($seat->flight_seats_count) }}</td>
                                <td class="px-5 py-4">
                                    <x-crud.status-badge
                                        :active="$seat->is_active"
                                        active-label="Active"
                                        inactive-label="Inactive"
                                    />
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a class="icon-button" href="{{ route('role.seats.aircraft-seats.show', ['aircraftSeat' => $seat->id]) }}" aria-label="View seat {{ $seat->seat_number }}">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('update', $seat)
                                            <x-crud.edit-button
                                                :href="route('role.seats.aircraft-seats.edit', ['aircraftSeat' => $seat->id])"
                                                label="Edit seat"
                                            />
                                            @if ((int) $seat->flight_seats_count === 0)
                                                <x-crud.delete-button
                                                    :action="route('role.seats.aircraft-seats.destroy', ['aircraftSeat' => $seat->id])"
                                                    title="Delete aircraft seat?"
                                                    :message="'Delete seat ' . $seat->seat_number . ' from aircraft ' . ($seat->aircraft?->aircraft_code ?: 'this aircraft') . '?'"
                                                    :aria-label="'Delete seat ' . $seat->seat_number"
                                                />
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($aircraftseats->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $aircraftseats->links() }}
                </div>
            @endif
        @else
            <x-crud.empty-state
                icon="seat"
                title="No aircraft seats found"
                description="Add a seat to an aircraft to begin building its seat inventory."
            >
                @can('create', \App\Models\AircraftSeat::class)
                    <a class="btn-primary" href="{{ route('role.seats.aircraft-seats.create') }}">
                        <x-icon name="plus" class="h-4 w-4" /> Add aircraft seat
                    </a>
                @endcan
            </x-crud.empty-state>
        @endif
    </div>
</section>
@endsection
