@extends('layouts.admin-dashboard')

@section('title', 'Fares')
@section('description', 'Manage flight fares by cabin and currency.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Fare List</h2>
            <p class="mt-1 text-sm text-slate-500">Manage cabin prices and fare components for scheduled flights.</p>
        </div>
        @can('create', \App\Models\Fare::class)
            <a class="btn-primary" href="{{ route('role.fares.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Add fare
            </a>
        @endcan
    </div>

    <form method="GET" action="{{ route('role.fares.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-5">
        <label class="text-xs font-semibold text-slate-600">
            Search
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Flight, airline, route, or class" class="input-control mt-1.5">
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Flight
            <select name="flight_id" class="input-control mt-1.5">
                <option value="">All flights</option>
                @foreach ($flights as $flightOption)
                    <option value="{{ $flightOption->id }}" @selected((string) request('flight_id') === (string) $flightOption->id)>
                        {{ $flightOption->flight_number }} — {{ $flightOption->departureAirport?->airport_code }} to {{ $flightOption->arrivalAirport?->airport_code }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Cabin class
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
            Currency
            <select name="currency_id" class="input-control mt-1.5">
                <option value="">All currencies</option>
                @foreach ($currencies as $currencyOption)
                    <option value="{{ $currencyOption->id }}" @selected((string) request('currency_id') === (string) $currencyOption->id)>
                        {{ $currencyOption->label ?: $currencyOption->value }}
                    </option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Filter fares</button>
            <a href="{{ route('role.fares.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($fares->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[68rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium">Flight / Route</th>
                            <th class="px-5 py-3.5 font-medium">Cabin</th>
                            <th class="px-5 py-3.5 font-medium">Base fare</th>
                            <th class="px-5 py-3.5 font-medium">Tax</th>
                            <th class="px-5 py-3.5 font-medium">Service fee</th>
                            <th class="px-5 py-3.5 font-medium">Total</th>
                            <th class="px-5 py-3.5 font-medium">Status</th>
                            <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($fares as $fare)
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <p class="font-mono text-sm font-semibold text-slate-800">{{ $fare->flight?->flight_number ?: '—' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $fare->flight?->airline?->name ?: '—' }} ·
                                        {{ $fare->flight?->departureAirport?->airport_code ?: '—' }} →
                                        {{ $fare->flight?->arrivalAirport?->airport_code ?: '—' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $fare->seatClass?->label ?: $fare->seatClass?->value ?: '—' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{{ $fare->currency?->value }} {{ number_format((float) $fare->base_fare, 2) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{{ number_format((float) $fare->tax_amount, 2) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">{{ number_format((float) $fare->service_fee, 2) }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900">{{ $fare->currency?->value }} {{ number_format((float) $fare->total_fare, 2) }}</td>
                                <td class="px-5 py-4">
                                    <x-crud.status-badge
                                        :active="$fare->is_active"
                                        active-label="Active"
                                        inactive-label="Inactive"
                                    />
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a class="icon-button" href="{{ route('role.fares.show', ['id' => $fare->id]) }}" aria-label="View fare">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('update', $fare)
                                            <x-crud.edit-button
                                                :href="route('role.fares.edit', ['id' => $fare->id])"
                                                label="Edit fare"
                                            />
                                            <x-crud.delete-button
                                                :action="route('role.fares.destroy', ['id' => $fare->id])"
                                                title="Delete fare?"
                                                :message="'Delete the fare for flight ' . ($fare->flight?->flight_number ?: 'this flight') . '? This action cannot be undone.'"
                                                :aria-label="'Delete fare for ' . ($fare->flight?->flight_number ?: 'flight')"
                                            />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($fares->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $fares->links() }}
                </div>
            @endif
        @else
            <x-crud.empty-state
                icon="tag"
                title="No fares yet"
                description="Create the first fare for a scheduled flight."
            >
                @can('create', \App\Models\Fare::class)
                    <a class="btn-primary" href="{{ route('role.fares.create') }}">
                        <x-icon name="plus" class="h-4 w-4" /> Add fare
                    </a>
                @endcan
            </x-crud.empty-state>
        @endif
    </div>
</section>
@endsection
