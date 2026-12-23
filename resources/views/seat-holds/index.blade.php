@extends('layouts.admin-dashboard')

@section('title', 'Seat Holds')
@section('description', 'Review and manage temporary flight-seat holds.')

@section('content')
<section class="space-y-5">
    @include('dashboard.seats.partials.navigation')

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Seat Holds</h2>
            <p class="mt-1 text-sm text-slate-500">Review active reservations and release expired or unwanted holds.</p>
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <form method="GET" action="{{ route('role.seats.holds.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
        <label class="text-xs font-semibold text-slate-600">
            Search
            <input type="search" name="search" value="{{ request('search') }}" placeholder="User, flight, or seat" class="input-control mt-1.5">
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Flight
            <select name="flight_id" class="input-control mt-1.5">
                <option value="">All flights</option>
                @foreach ($flights as $flight)
                    <option value="{{ $flight->id }}" @selected((string) request('flight_id') === (string) $flight->id)>
                        {{ $flight->flight_number }}
                    </option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Hold status
            <select name="status" class="input-control mt-1.5">
                <option value="">All holds</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="expired" @selected(request('status') === 'expired')>Expired</option>
            </select>
        </label>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Filter holds</button>
            <a href="{{ route('role.seats.holds.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($seatHolds->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[65rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium">Flight seat</th>
                            <th class="px-5 py-3.5 font-medium">Held by</th>
                            <th class="px-5 py-3.5 font-medium">Expires</th>
                            <th class="px-5 py-3.5 font-medium">Status</th>
                            <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($seatHolds as $seatHold)
                            @php
                                $passenger = $seatHold->bookingPassenger;
                                $customerName = $seatHold->user?->name ?: trim(($passenger?->first_name ?? '') . ' ' . ($passenger?->last_name ?? ''));
                                $customerEmail = $seatHold->user?->email ?: $passenger?->email;
                                $customerPhone = $passenger?->phone;
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <a class="text-sm font-semibold text-blue-700 hover:underline" href="{{ route('role.seats.holds.show', ['id' => $seatHold->id]) }}">
                                        {{ $seatHold->flightSeat?->flight?->flight_number ?: '—' }}
                                        · {{ $seatHold->flightSeat?->aircraftSeat?->seat_number ?: '—' }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $seatHold->flightSeat?->aircraftSeat?->seatClass?->label ?: $seatHold->flightSeat?->aircraftSeat?->seatClass?->value ?: '—' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-sm font-medium text-slate-800">{{ $customerName ?: $customerEmail ?: '—' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $customerEmail ?: '—' }}</p>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $customerPhone ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">{{ $seatHold->expires_at->format('Y-m-d H:i:s') }}</td>
                                <td class="px-5 py-4">
                                    @if ($seatHold->is_active_hold)
                                        <div data-admin-seat-hold-countdown data-expires-at="{{ $seatHold->expires_at->getTimestamp() * 1000 }}">
                                            <span data-admin-seat-hold-active class="inline-flex rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Active</span>
                                            <span data-admin-seat-hold-expired class="hidden rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600" hidden>Expired</span>
                                            <p data-admin-seat-hold-remaining class="mt-1 text-xs text-slate-500">
                                                <time data-admin-seat-hold-time aria-live="off">{{ intdiv($seatHold->remaining_seconds, 60) }}:{{ str_pad((string) ($seatHold->remaining_seconds % 60), 2, '0', STR_PAD_LEFT) }}</time> remaining
                                            </p>
                                        </div>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">Expired</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a class="icon-button" href="{{ route('role.seats.holds.show', ['id' => $seatHold->id]) }}" aria-label="View seat hold">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('update', $seatHold)
                                            <x-crud.edit-button
                                                :href="route('role.seats.holds.edit', ['id' => $seatHold->id])"
                                                label="Edit seat hold"
                                            />
                                        @endcan
                                        @can('delete', $seatHold)
                                            <x-crud.delete-button
                                                :action="route('role.seats.holds.destroy', ['id' => $seatHold->id])"
                                                title="Release seat hold?"
                                                :message="'Release the hold on seat ' . ($seatHold->flightSeat?->aircraftSeat?->seat_number ?: '') . '?'"
                                                aria-label="Release seat hold"
                                            />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($seatHolds->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $seatHolds->links() }}
                </div>
            @endif
        @else
            <x-crud.empty-state
                icon="clock"
                title="No seat holds found"
                description="Adjust the filters to find seat holds."
            />
        @endif
    </div>
</section>
@endsection
