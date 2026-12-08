@extends('layouts.admin-dashboard')

@section('title', 'Aircraft Seat Details')
@section('description', 'View aircraft seat details.')

@section('content')
<section class="mx-auto max-w-4xl space-y-5">
    @include('dashboard.seats.partials.navigation')

    <x-crud.page-heading
        title="Aircraft seat details"
        description="Review this seat and its aircraft assignment."
        :back-url="route('role.seats.aircraft-seats.index')"
        back-label="Back to aircraft seats"
    >
        @can('update', $data)
            <x-crud.edit-button
                :href="route('role.seats.aircraft-seats.edit', ['aircraftSeat' => $data->id])"
                label="Edit seat"
                :show-label="true"
                class="btn-secondary"
            />
        @endcan
    </x-crud.page-heading>

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Seat number</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $data->seat_number }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Aircraft</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $data->aircraft?->aircraft_code ?: '—' }} · {{ $data->aircraft?->model ?: '—' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Airline</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $data->aircraft?->airline?->name ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Cabin class</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $data->seatClass?->label ?: $data->seatClass?->value ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Seat type</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $data->seatType?->label ?: $data->seatType?->value ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Row / column</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $data->row_number ?: '—' }} / {{ $data->seat_column ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Availability</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $data->is_active ? 'Active' : 'Inactive' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Flight assignments</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ number_format($data->flight_assignment_count) }}</dd>
            </div>
        </dl>
    </div>

    @can('delete', $data)
        @if ((int) $data->flight_assignment_count === 0)
            <x-crud.delete-button
                :action="route('role.seats.aircraft-seats.destroy', ['aircraftSeat' => $data->id])"
                title="Delete aircraft seat?"
                :message="'This will permanently delete seat ' . $data->seat_number . ' from the inventory.'"
                button-label="Delete seat"
                button-class="btn-secondary text-rose-600 hover:bg-rose-50"
                icon="trash-2"
            />
        @else
            <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                This seat is assigned to a flight and cannot be deleted.
            </div>
        @endif
    @endcan
</section>
@endsection
