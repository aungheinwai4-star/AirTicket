@extends('layouts.admin-dashboard')

@section('title', 'Payment Details')

@section('content')
<section class="mx-auto max-w-5xl space-y-4" aria-labelledby="payment-details-heading">
    @include('dashboard.payments.partials.feedback')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.payments.index') }}" class="hover:text-blue-700">Payment Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Payment Details</span>
    </nav>

    <header class="flex flex-col gap-3 border-b border-slate-200/80 pb-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-indigo-600">Payment management</p>
            <h1 id="payment-details-heading" class="mt-1 text-xl font-bold tracking-tight text-[#122b56]">Payment Details</h1>
            <p class="mt-1.5 inline-flex max-w-full items-center gap-2 rounded-lg bg-white px-2.5 py-1 text-xs text-slate-600 ring-1 ring-slate-200">
                <span class="shrink-0 font-medium">Payment ID</span>
                <span class="break-all font-mono font-semibold text-slate-800">{{ $payment['payment_id'] }}</span>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.payments.history') }}" class="btn-secondary whitespace-nowrap"><x-icon name="clock-3" class="h-4 w-4" />Transaction History</a>
            <a href="{{ route('role.refunds.index', $payment['booking_no'] !== '—' ? ['search' => $payment['booking_no']] : []) }}" class="btn-secondary whitespace-nowrap"><x-icon name="wallet" class="h-4 w-4" />Refunds</a>
            <a href="{{ route('role.payments.index') }}" class="btn-secondary whitespace-nowrap"><x-icon name="arrow-left" class="h-4 w-4" />Back to List</a>
        </div>
    </header>

    <article class="surface-card overflow-hidden">
        <div @class([
            'border-b px-4 py-3.5 sm:px-5',
            'border-emerald-100 bg-gradient-to-r from-emerald-50 via-white to-white' => in_array($payment['status'], ['Verified', 'Completed'], true),
            'border-amber-100 bg-gradient-to-r from-amber-50 via-white to-white' => $payment['status'] === 'Pending',
            'border-rose-100 bg-gradient-to-r from-rose-50 via-white to-white' => in_array($payment['status'], ['Failed', 'Rejected'], true),
            'border-violet-100 bg-gradient-to-r from-violet-50 via-white to-white' => $payment['status'] === 'Refunded',
        ])>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex min-w-0 items-center gap-3">
                    <span @class([
                        'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white shadow-sm ring-1 ring-slate-200',
                        'text-emerald-700' => in_array($payment['status'], ['Verified', 'Completed'], true),
                        'text-amber-700' => $payment['status'] === 'Pending',
                        'text-rose-700' => in_array($payment['status'], ['Failed', 'Rejected'], true),
                        'text-violet-700' => $payment['status'] === 'Refunded',
                    ])><x-icon name="credit-card" class="h-5 w-5" /></span>
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-indigo-600">Payment summary</p>
                        <h2 class="mt-0.5 text-lg font-bold tracking-tight text-slate-900">Payment {{ $payment['status'] }}</h2>
                    </div>
                </div>
                <div class="min-w-0 sm:text-right">
                    <p class="text-[11px] font-medium text-slate-500">Amount</p>
                    <p class="mt-0.5 text-lg font-bold tabular-nums text-slate-900">{{ $payment['currency'] }} {{ number_format($payment['amount'], 2) }}</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 divide-y divide-slate-200/80 md:grid-cols-3 md:divide-x md:divide-y-0">
            <section class="min-w-0 p-4 sm:p-5" aria-labelledby="payment-transaction-heading">
                <h3 id="payment-transaction-heading" class="text-sm font-semibold text-slate-900">Transaction</h3>
                <dl class="mt-3 space-y-3">
                    <div>
                        <dt class="text-xs text-slate-500">Payment method</dt>
                        <dd class="mt-0.5 break-words text-sm font-medium text-slate-800">{{ $payment['method_details'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Payment date</dt>
                        <dd class="mt-0.5 text-sm font-medium text-slate-800">{{ \Illuminate\Support\Carbon::parse($payment['date'])->format('M d, Y') }} · {{ $payment['time'] }}</dd>
                    </div>
                </dl>
                @if ($payment['status'] === 'Pending')
                    <a href="{{ route('role.payments.verify', ['payment_id' => $payment['payment_id']]) }}" class="btn-primary mt-4 min-h-9">
                        <x-icon name="check" class="h-4 w-4" />
                        Verify Payment
                    </a>
                @endif
            </section>

            <section class="min-w-0 p-4 sm:p-5" aria-labelledby="payment-customer-heading">
                <h3 id="payment-customer-heading" class="text-sm font-semibold text-slate-900">Customer</h3>
                <dl class="mt-3 space-y-3">
                    <div>
                        <dt class="text-xs text-slate-500">Name</dt>
                        <dd class="mt-0.5 break-words text-sm font-medium text-slate-800">{{ $payment['customer'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Email</dt>
                        <dd class="mt-0.5 break-all text-sm font-medium text-slate-700">{{ $payment['email'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Phone</dt>
                        <dd class="mt-0.5 break-words text-sm font-medium text-slate-700">{{ $payment['phone'] }}</dd>
                    </div>
                </dl>
            </section>

            <section class="min-w-0 p-4 sm:p-5" aria-labelledby="payment-booking-heading">
                <h3 id="payment-booking-heading" class="text-sm font-semibold text-slate-900">Booking</h3>
                <dl class="mt-3 space-y-3">
                    <div>
                        <dt class="text-xs text-slate-500">Flight</dt>
                        <dd class="mt-0.5 font-mono text-sm font-medium text-slate-800">{{ $payment['flight'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Booking No.</dt>
                        <dd class="mt-0.5 break-all font-mono text-sm font-medium text-slate-800">
                            @if ($payment['booking_no'] !== '—')
                                <a href="{{ route('role.bookings.show', ['booking' => $payment['booking_no']]) }}" class="text-blue-700 hover:underline">{{ $payment['booking_no'] }}</a>
                            @else
                                {{ $payment['booking_no'] }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Route</dt>
                        <dd class="mt-0.5 break-words text-sm font-medium text-slate-800">{{ $payment['route'] }}</dd>
                    </div>
                </dl>
            </section>
        </div>
    </div>
</section>
@endsection
