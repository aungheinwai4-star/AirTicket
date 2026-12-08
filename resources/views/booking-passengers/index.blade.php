@extends('layouts.admin-dashboard')

@section('title', 'Booking Passengers')
@section('description', 'Manage passengers attached to booking records.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Booking Passengers</h2>
            <p class="mt-1 text-sm text-slate-500">Manage passenger details associated with bookings.</p>
        </div>
        @can('create', \App\Models\BookingPassenger::class)
            <a class="btn-primary" href="{{ route('role.booking-passengers.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Add passenger
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <form method="GET" action="{{ route('role.booking-passengers.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
        <label class="text-xs font-semibold text-slate-600">
            Search
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Name, passport, email, or reference" class="input-control mt-1.5">
        </label>
        <label class="text-xs font-semibold text-slate-600">
            Booking
            <select name="booking_id" class="input-control mt-1.5">
                <option value="">All bookings</option>
                @foreach ($bookings as $booking)
                    <option value="{{ $booking->id }}" @selected((string) request('booking_id') === (string) $booking->id)>
                        {{ $booking->booking_reference }} — {{ $booking->flight?->flight_number ?: 'No flight' }}
                    </option>
                @endforeach
            </select>
        </label>
        <div class="flex items-end gap-2">
            <button type="submit" class="btn-primary">Filter passengers</button>
            <a href="{{ route('role.booking-passengers.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($bookingPassengers->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[65rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium">Passenger</th>
                            <th class="px-5 py-3.5 font-medium">Booking</th>
                            <th class="px-5 py-3.5 font-medium">Contact</th>
                            <th class="px-5 py-3.5 font-medium">Gender / Age</th>
                            <th class="px-5 py-3.5 font-medium">Assigned items</th>
                            <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($bookingPassengers as $passenger)
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <a class="font-semibold text-sm text-blue-700 hover:underline" href="{{ route('role.booking-passengers.show', ['id' => $passenger->id]) }}">
                                        {{ $passenger->full_name }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">Passport: {{ $passenger->passport_number ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4">
                                    <a class="text-sm font-medium text-slate-700 hover:text-blue-700" href="{{ route('role.booking-records.show', ['id' => $passenger->booking_id]) }}">
                                        {{ $passenger->booking?->booking_reference ?: '—' }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $passenger->booking?->flight?->flight_number ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $passenger->email ?: '—' }}
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $passenger->phone ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $passenger->gender?->label ?: $passenger->gender?->value ?: '—' }}
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $passenger->age === null ? 'Age not provided' : $passenger->age.' years' }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ number_format($passenger->booking_seats_count) }} seat(s)
                                    <p class="mt-0.5 text-xs text-slate-500">{{ number_format($passenger->booking_add_ons_count) }} add-on(s)</p>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a class="icon-button" href="{{ route('role.booking-passengers.show', ['id' => $passenger->id]) }}" aria-label="View passenger {{ $passenger->full_name }}">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('update', $passenger)
                                            <x-crud.edit-button
                                                :href="route('role.booking-passengers.edit', ['id' => $passenger->id])"
                                                label="Edit passenger"
                                            />
                                        @endcan
                                        @can('delete', $passenger)
                                            @if ((int) $passenger->booking_seats_count === 0 && (int) $passenger->booking_add_ons_count === 0)
                                                <x-crud.delete-button
                                                    :action="route('role.booking-passengers.destroy', ['id' => $passenger->id])"
                                                    title="Delete passenger?"
                                                    :message="'Delete passenger ' . $passenger->full_name . '?'"
                                                    :aria-label="'Delete passenger ' . $passenger->full_name"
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
            @if ($bookingPassengers->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $bookingPassengers->links() }}
                </div>
            @endif
        @else
            <x-crud.empty-state
                icon="users"
                title="No booking passengers found"
                description="Add passenger details to an existing booking."
            >
                @can('create', \App\Models\BookingPassenger::class)
                    <a class="btn-primary" href="{{ route('role.booking-passengers.create') }}">
                        <x-icon name="plus" class="h-4 w-4" /> Add passenger
                    </a>
                @endcan
            </x-crud.empty-state>
        @endif
    </div>
</section>
@endsection
