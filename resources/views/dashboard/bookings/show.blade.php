@extends('layouts.admin-dashboard')

@section('title', 'Booking Details')

@section('content')
<section class="space-y-5" aria-labelledby="booking-details-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.bookings.index') }}" class="hover:text-blue-700">Booking Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Booking Details</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="booking-details-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Booking Details</h1>
            <p class="mt-1 text-sm text-slate-500">PNR: <span class="font-semibold text-slate-700">{{ $booking['reference'] }}</span></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.bookings.download', ['booking' => $booking['reference']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="download" class="h-4 w-4" />Download PDF</a>
            <a href="{{ route('role.bookings.print', ['booking' => $booking['reference']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Print</a>
        </div>
    </header>

    <div class="grid gap-5 lg:grid-cols-2">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="border-b border-slate-100 pb-3 text-base font-bold text-[#18315d]">Booking Information</h2>
            <dl class="mt-3 space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">PNR</dt><dd class="font-semibold text-slate-800">{{ $booking['reference'] }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Booking Date</dt><dd class="font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($booking['date'])->format('M d, Y') }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Status</dt><dd class="font-semibold text-slate-800">{{ $booking['status'] }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Total Amount</dt><dd class="font-semibold text-slate-800">${{ number_format($booking['amount'], 2) }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Payment Method</dt><dd class="font-semibold text-slate-800">{{ $booking['payment'] }}</dd></div>
            </dl>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="border-b border-slate-100 pb-3 text-base font-bold text-[#18315d]">Passenger Information</h2>
            <dl class="mt-3 space-y-3 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Passenger</dt><dd class="font-semibold text-slate-800">{{ $booking['passenger'] }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Email</dt><dd class="break-all text-right font-medium text-slate-700">{{ $booking['email'] }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-slate-500">Phone</dt><dd class="font-medium text-slate-700">{{ $booking['phone'] }}</dd></div>
            </dl>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="border-b border-slate-100 pb-3 text-base font-bold text-[#18315d]">Flight Information</h2>
            <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                <div><dt class="text-slate-500">Airline</dt><dd class="mt-1 font-semibold text-slate-800">{{ $booking['airline'] }}</dd></div>
                <div><dt class="text-slate-500">Flight</dt><dd class="mt-1 font-semibold text-slate-800">{{ $booking['flight'] }}</dd></div>
                <div><dt class="text-slate-500">Route</dt><dd class="mt-1 font-semibold text-slate-800">{{ $booking['route'] }}</dd></div>
                <div><dt class="text-slate-500">Departure</dt><dd class="mt-1 font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($booking['date'])->format('M d, Y') }} · {{ $booking['departure'] }}</dd></div>
            </dl>
        </article>
    </div>
    <div class="flex flex-wrap justify-end gap-2">
        <a href="{{ route('role.bookings.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to Bookings</a>
        <a href="{{ route('role.bookings.status', ['booking' => $booking['reference']]) }}" class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">Manage Booking Status</a>
    </div>
</section>
@endsection
