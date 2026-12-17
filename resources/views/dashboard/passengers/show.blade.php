@extends('layouts.admin-dashboard')
@section('title', 'Passenger Details')
@section('content')
@php($passenger = $data)
@php($booking = $passenger->booking)
<section class="mx-auto max-w-6xl space-y-5" aria-labelledby="passenger-details-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span>
        <a href="{{ route('role.passengers.index') }}" class="hover:text-blue-700">Passenger Management</a>
        <span class="mx-1.5">›</span>
        <span class="text-slate-700">Passenger Details</span>
    </nav>

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif
    @if (session('success') || session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') ?: session('status') }}</div>
    @endif

    <header class="flex flex-col gap-4 border-b border-slate-200/80 pb-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-indigo-600">Passenger management</p>
            <h1 id="passenger-details-heading" class="mt-1 text-2xl font-bold tracking-tight text-[#122b56]">Passenger Details</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $passenger->full_name }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('update', $passenger)
                <a href="{{ route('role.passengers.edit', ['id' => $passenger->id]) }}" class="btn-primary whitespace-nowrap">
                    <x-icon name="pencil" class="h-4 w-4" />
                    Edit Passenger
                </a>
            @endcan
            <a href="{{ route('role.passengers.history', ['id' => $passenger->id]) }}" class="btn-secondary whitespace-nowrap">Booking History</a>
            @if ($booking)
                <a href="{{ route('role.booking-seats.index', ['booking_passenger_id' => $passenger->id]) }}" class="btn-secondary whitespace-nowrap text-indigo-700">
                    Manage Seat Assignments
                </a>
            @endif
        </div>
    </header>

    <div class="grid gap-5 lg:grid-cols-3">
        <section class="surface-card overflow-hidden lg:col-span-2" aria-labelledby="passenger-information-heading">
            <div class="flex items-center gap-4 border-b border-slate-200/80 bg-gradient-to-r from-indigo-50 via-white to-sky-50 px-5 py-5 sm:px-6">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white text-indigo-600 shadow-sm ring-1 ring-indigo-100">
                    <x-icon name="user-round" class="h-6 w-6" />
                </span>
                <div class="min-w-0">
                    <h2 id="passenger-information-heading" class="font-semibold text-slate-900">Passenger information</h2>
                    <p class="mt-1 truncate text-sm text-slate-500">{{ $passenger->full_name }}</p>
                </div>
            </div>

            <dl class="grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-3 sm:p-6">
                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3">
                    <dt class="text-xs font-medium text-slate-500">Full name</dt>
                    <dd class="mt-1 break-words text-sm font-semibold text-slate-900">{{ $passenger->full_name }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-3">
                    <dt class="text-xs font-medium text-slate-500">Passenger type</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ ucfirst($passenger->passenger_type ?: '—') }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-3">
                    <dt class="text-xs font-medium text-slate-500">Date of birth / age</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $passenger->date_of_birth?->format('Y-m-d') ?: '—' }}{{ $passenger->age !== null ? ' · '.$passenger->age.' years' : '' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-3">
                    <dt class="text-xs font-medium text-slate-500">Gender</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $passenger->gender?->label ?: $passenger->gender?->value ?: '—' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-3">
                    <dt class="text-xs font-medium text-slate-500">Nationality</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $passenger->nationality ?: '—' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-3">
                    <dt class="text-xs font-medium text-slate-500">Email</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $passenger->email ?: $booking?->contact_email ?: '—' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-3">
                    <dt class="text-xs font-medium text-slate-500">Phone</dt>
                    <dd class="mt-1 break-words text-sm font-medium text-slate-800">{{ $passenger->phone ?: $booking?->contact_phone ?: '—' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-3">
                    <dt class="text-xs font-medium text-slate-500">Passport number</dt>
                    <dd class="mt-1 break-words font-mono text-sm font-medium text-slate-800">{{ $passenger->passport_number ?: '—' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-3">
                    <dt class="text-xs font-medium text-slate-500">Passport issue place</dt>
                    <dd class="mt-1 text-sm font-medium text-slate-800">{{ $passenger->passport_issue_place ?: '—' }}</dd>
                </div>
                <div class="rounded-xl border border-slate-200/80 p-3">
                    <dt class="text-xs font-medium text-slate-500">Passport expiry</dt>
                    <dd class="mt-1 text-sm font-medium tabular-nums text-slate-800">{{ $passenger->passport_expiry?->format('Y-m-d') ?: '—' }}</dd>
                </div>
            </dl>
        </section>

        <section class="surface-card overflow-hidden" aria-labelledby="current-booking-heading">
            <div class="flex items-center gap-3 border-b border-slate-200/80 bg-gradient-to-r from-indigo-50 via-white to-sky-50 px-5 py-5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-indigo-600 shadow-sm ring-1 ring-indigo-100">
                    <x-icon name="ticket" class="h-5 w-5" />
                </span>
                <div>
                    <h2 id="current-booking-heading" class="font-semibold text-slate-900">Current booking</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Linked reservation</p>
                </div>
            </div>

            @if ($booking)
                <dl class="space-y-3 p-5 text-sm">
                    <div class="rounded-lg bg-indigo-50/70 p-3">
                        <dt class="text-xs font-medium text-slate-500">Booking reference</dt>
                        <dd class="mt-1 break-all font-mono font-semibold text-slate-900">{{ $booking->booking_reference }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <dt class="text-slate-500">PNR</dt>
                        <dd class="font-semibold text-slate-900">{{ $booking->pnr ?: '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <dt class="text-slate-500">Flight</dt>
                        <dd class="font-mono font-semibold text-slate-900">{{ $booking->flight?->flight_number ?: '—' }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <dt class="text-slate-500">Booking status</dt>
                        <dd>
                            <span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-200">
                                {{ $booking->status?->label ?: $booking->status?->value ?: '—' }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Booked at</dt>
                        <dd class="mt-1 font-medium leading-5 text-slate-800">{{ $booking->booked_at?->copy()->timezone(config('app.display_timezone'))->format('M d, Y H:i') ?: '—' }}</dd>
                        <p class="mt-0.5 text-xs text-slate-500">{{ config('app.display_timezone') }}</p>
                    </div>
                </dl>
            @else
                <p class="p-5 text-sm leading-6 text-slate-500">No booking is linked to this passenger.</p>
            @endif
        </section>
    </div>

    @can('delete', $passenger)
        <form method="POST" action="{{ route('role.passengers.destroy', ['id' => $passenger->id]) }}" onsubmit="return confirm('Delete this passenger record? Records with linked seats, fares, or add-ons cannot be deleted.');" class="flex justify-end">
            @csrf
            @method('DELETE')
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-rose-200 bg-white px-4 text-sm font-semibold text-rose-700 shadow-sm transition hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2">
                <x-icon name="trash-2" class="h-4 w-4" />
                Delete Passenger
            </button>
        </form>
    @endcan
</section>
@endsection
