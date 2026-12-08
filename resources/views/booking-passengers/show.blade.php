@extends('layouts.admin-dashboard')

@section('title', 'Booking Passenger Details')
@section('description', 'Review passenger details and booking assignments.')

@section('content')
<section class="mx-auto max-w-4xl space-y-5">
    <x-crud.page-heading
        title="Booking passenger details"
        description="Review passenger identity, contact, and booking information."
        :back-url="route('role.booking-passengers.index')"
        back-label="Back to booking passengers"
    >
        @can('update', $passenger)
            <x-crud.edit-button
                :href="route('role.booking-passengers.edit', ['id' => $passenger->id])"
                label="Edit passenger"
                :show-label="true"
                class="btn-secondary"
            />
        @endcan
    </x-crud.page-heading>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Passenger name</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">{{ $passenger->full_name }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Booking</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">
                    <a class="text-blue-700 hover:underline" href="{{ route('role.booking-records.show', ['id' => $passenger->booking_id]) }}">
                        {{ $passenger->booking?->booking_reference ?: '—' }}
                    </a>
                </dd>
                <dd class="text-xs text-slate-500">{{ $passenger->booking?->flight?->flight_number ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Gender</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $passenger->gender?->label ?: $passenger->gender?->value ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Date of birth / Age</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $passenger->date_of_birth?->format('Y-m-d') ?: '—' }}
                    @if ($passenger->age !== null)
                        <span class="text-slate-500">({{ $passenger->age }} years)</span>
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Passport number</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $passenger->passport_number ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Nationality</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $passenger->nationality ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Email</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $passenger->email ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Phone</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $passenger->phone ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Assigned seats</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ number_format($passenger->booking_seats->count()) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Assigned add-ons</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ number_format($passenger->booking_add_ons->count()) }}</dd>
            </div>
        </dl>
    </div>

    @can('delete', $passenger)
        @if ($passenger->booking_seats->isEmpty() && $passenger->booking_add_ons->isEmpty())
            <x-crud.delete-button
                :action="route('role.booking-passengers.destroy', ['id' => $passenger->id])"
                title="Delete passenger?"
                :message="'Delete passenger ' . $passenger->full_name . '?'"
                button-label="Delete passenger"
                button-class="btn-secondary text-rose-600 hover:bg-rose-50"
            />
        @else
            <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                This passenger has assigned seats or add-ons and cannot be deleted or moved to another booking.
            </div>
        @endif
    @endcan
</section>
@endsection
