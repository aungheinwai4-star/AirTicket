@extends('layouts.admin-dashboard')

@section('title', 'Flight Details')

@section('content')
<section class="space-y-5" aria-labelledby="flight-details-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.flights.index') }}" class="hover:text-blue-700">Flight Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">View Flight Details</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    <header class="flex flex-wrap items-center justify-between gap-3">
        <h1 id="flight-details-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
            <x-icon name="plane" class="h-6 w-6 text-blue-600" /> Flight Details
        </h1>
        <a href="{{ route('role.flights.index') }}" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            <x-icon name="arrow-left" class="h-4 w-4" /> Back to List
        </a>
    </header>

    <div class="grid gap-5 xl:grid-cols-[minmax(260px,.8fr)_minmax(0,1.4fr)]">
        <div class="space-y-4">
            <div class="flex min-h-[230px] flex-col items-center justify-center overflow-hidden rounded-xl bg-gradient-to-br from-sky-300 via-blue-500 to-blue-800 p-8 text-white shadow-sm">
                <span class="mb-4 flex h-24 w-24 items-center justify-center rounded-full bg-white/15">
                    <x-icon name="plane" class="h-16 w-16 rotate-[-12deg]" />
                </span>
                <p class="text-lg font-bold">{{ $flight['flight_no'] }}</p>
                <p class="text-sm text-blue-100">{{ $flight['airline'] }}</p>
            </div>
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-bold text-[#18315d]">Seat Configuration</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Economy</dt><dd class="font-semibold">{{ $flight['economy'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Business</dt><dd class="font-semibold">{{ $flight['business'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">First Class</dt><dd class="font-semibold">{{ $flight['first_class'] }}</dd></div>
                </dl>
            </article>
        </div>

        <div class="space-y-4">
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-bold text-[#18315d]">Flight Information</h2>
                <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs text-slate-500">Flight No.</dt><dd class="mt-1 font-semibold">{{ $flight['flight_no'] }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Airline</dt><dd class="mt-1 font-semibold">{{ $flight['airline'] }}</dd></div>
                    <div><dt class="text-xs text-slate-500">From</dt><dd class="mt-1 font-semibold">{{ $flight['from'] }}</dd></div>
                    <div><dt class="text-xs text-slate-500">To</dt><dd class="mt-1 font-semibold">{{ $flight['to'] }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Departure</dt><dd class="mt-1 font-semibold">{{ \Illuminate\Support\Carbon::parse($flight['departure'])->format('Y-m-d H:i') }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Arrival</dt><dd class="mt-1 font-semibold">{{ \Illuminate\Support\Carbon::parse($flight['arrival'])->format('Y-m-d H:i') }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Status</dt><dd class="mt-1"><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $flight['status'] === 'Active', 'bg-amber-100 text-amber-800' => $flight['status'] === 'Inactive', 'bg-rose-100 text-rose-800' => $flight['status'] === 'Suspended'])>{{ $flight['status'] }}</span></dd></div>
                    <div><dt class="text-xs text-slate-500">Bookings</dt><dd class="mt-1 font-semibold">{{ $flight['bookings'] }}</dd></div>
                </dl>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-bold text-[#18315d]">Additional Information</h2>
                <p class="mt-3 text-sm text-slate-500">Aircraft</p>
                <p class="mt-1 text-sm font-semibold">{{ $flight['aircraft'] }}</p>
            </article>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('role.flights.edit', ['flight' => $flight['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="pencil" class="h-4 w-4" /> Edit Flight</a>
                <a href="{{ route('role.flights.status', ['flight' => $flight['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Manage Status</a>
                <a href="{{ route('role.flights.bookings', ['flight' => $flight['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><x-icon name="ticket" class="h-4 w-4" /> Booking Records</a>
            </div>
        </div>
    </div>
    <p class="text-xs text-slate-500">This is sample flight information for the admin interface preview.</p>
</section>
@endsection
