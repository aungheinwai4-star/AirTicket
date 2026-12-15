@extends('layouts.admin-dashboard')

@section('title', 'Payment Details')

@section('content')
<section class="space-y-5" aria-labelledby="payment-details-heading">
    @include('dashboard.payments.partials.navigation')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.payments.index') }}" class="hover:text-blue-700">Payment Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Payment Details</span>
    </nav>

    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 id="payment-details-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Payment Details</h1>
            <p class="mt-1 text-sm text-slate-500">Payment ID: <span class="font-semibold text-slate-700">{{ $payment['payment_id'] }}</span></p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.payments.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><x-icon name="arrow-left" class="h-4 w-4" />Back to List</a>
        </div>
    </header>

    <div class="grid items-start gap-5 lg:grid-cols-[0.8fr_1.2fr]">
        <article @class([
            'rounded-xl border p-5 shadow-sm sm:p-6',
            'border-emerald-100 bg-gradient-to-br from-emerald-50 to-white' => $payment['status'] === 'Verified',
            'border-amber-100 bg-gradient-to-br from-amber-50 to-white' => $payment['status'] === 'Pending',
            'border-rose-100 bg-gradient-to-br from-rose-50 to-white' => in_array($payment['status'], ['Failed', 'Rejected'], true),
            'border-violet-100 bg-gradient-to-br from-violet-50 to-white' => $payment['status'] === 'Refunded',
        ])>
            <div class="text-center">
                <span @class([
                    'mx-auto flex h-14 w-14 items-center justify-center rounded-full',
                    'bg-emerald-100 text-emerald-700' => $payment['status'] === 'Verified',
                    'bg-amber-100 text-amber-700' => $payment['status'] === 'Pending',
                    'bg-rose-100 text-rose-700' => in_array($payment['status'], ['Failed', 'Rejected'], true),
                    'bg-violet-100 text-violet-700' => $payment['status'] === 'Refunded',
                ])><x-icon name="check-circle" class="h-8 w-8" /></span>
                <h2 class="mt-3 text-lg font-bold text-[#18315d]">Payment {{ $payment['status'] }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ $payment['payment_id'] }}</p>
            </div>
            <dl class="mt-5 space-y-3 border-t border-slate-200/70 pt-4 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Amount</dt><dd class="font-bold text-[#18315d]">{{ $payment['currency'] }} {{ number_format($payment['amount'], 2) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Payment Method</dt><dd class="font-semibold text-slate-800">{{ $payment['method_details'] }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Payment Date</dt><dd class="text-right font-medium text-slate-800">{{ \Illuminate\Support\Carbon::parse($payment['date'])->format('M d, Y') }} · {{ $payment['time'] }}</dd></div>
            </dl>
            @if ($payment['status'] === 'Pending')
                <a href="{{ route('role.payments.verify', ['payment_id' => $payment['payment_id']]) }}" class="mt-5 inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />Verify Payment</a>
            @endif
        </article>

        <div class="space-y-5">
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="border-b border-slate-100 pb-3 font-bold text-[#18315d]">Customer Information</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex gap-3"><dt class="w-20 shrink-0 text-slate-500">Name</dt><dd class="font-semibold text-slate-800">{{ $payment['customer'] }}</dd></div>
                    <div class="flex gap-3"><dt class="w-20 shrink-0 text-slate-500">Email</dt><dd class="break-all font-medium text-slate-700">{{ $payment['email'] }}</dd></div>
                    <div class="flex gap-3"><dt class="w-20 shrink-0 text-slate-500">Phone</dt><dd class="font-medium text-slate-700">{{ $payment['phone'] }}</dd></div>
                </dl>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="border-b border-slate-100 pb-3 font-bold text-[#18315d]">Booking Information</h2>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Flight</dt><dd class="mt-1 font-semibold text-slate-800">{{ $payment['flight'] }}</dd></div>
                    <div><dt class="text-slate-500">Booking No.</dt><dd class="mt-1 font-semibold text-slate-800">{{ $payment['booking_no'] }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Route</dt><dd class="mt-1 font-semibold text-slate-800">{{ $payment['route'] }}</dd></div>
                </dl>
            </article>
        </div>
    </div>
</section>
@endsection
