@extends('layouts.admin-dashboard')

@section('title', 'Download / Print Booking Details')

@section('content')
<section class="space-y-5" aria-labelledby="booking-print-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.bookings.index') }}" class="hover:text-blue-700">Booking Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Download / Print Details</span>
    </nav>
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="booking-print-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Download / Print Booking Details</h1>
            <p class="mt-1 text-sm text-slate-500">Preview the booking record before printing or downloading.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('role.bookings.download', ['booking' => $booking['reference']]) }}" class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">Download PDF</a>
            <button type="button" x-data @click="window.print()" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Print</button>
        </div>
    </header>
    <div id="booking-print-content" class="mx-auto max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
        @include('dashboard.bookings.ticket')
    </div>
</section>
<style>
    @media print {
        body * { visibility: hidden; }
        #booking-print-content, #booking-print-content * { visibility: visible; }
        #booking-print-content { position: absolute; left: 0; top: 0; width: 100%; max-width: none; border: 0; box-shadow: none; }
    }
</style>
@endsection
