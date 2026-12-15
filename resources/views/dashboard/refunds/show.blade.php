@extends('layouts.admin-dashboard')

@section('title', 'Refund Details')

@section('content')
@php
    $payment = $refund->payment;
    $booking = $payment?->booking;
    $currency = $payment?->currency?->key ?: $payment?->currency?->value ?: '—';
    $status = $refund->status?->key;
@endphp
<section class="space-y-5" aria-labelledby="refund-details-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.refunds.index') }}" class="hover:text-blue-700">Refund Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Details</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 id="refund-details-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Refund Details</h1>
            <p class="mt-1 font-mono text-sm text-slate-500">REF{{ str_pad((string) $refund->id, 8, '0', STR_PAD_LEFT) }}</p>
        </div>
        <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800">{{ $refund->status?->label ?: 'Unknown' }}</span>
    </header>

    <div class="grid gap-5 lg:grid-cols-2">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-[#18315d]">Original Payment</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Booking</dt><dd class="font-semibold">{{ $booking?->pnr ?: $booking?->booking_reference ?: '—' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Customer</dt><dd class="font-semibold">{{ $booking?->user?->name ?: $booking?->contact_email ?: '—' }}</dd></div>
                <div class="grid grid-cols-[auto_minmax(0,1fr)] items-start gap-3"><dt class="text-slate-500">Payment reference</dt><dd class="min-w-0 break-all text-right font-mono text-xs font-semibold">{{ $payment?->transaction_reference ?: '—' }}</dd></div>
                <div class="flex flex-col gap-1"><dt class="text-slate-500">Stripe Payment Intent ID</dt><dd class="break-all font-mono text-xs font-semibold">{{ $payment?->gateway_name === 'stripe' ? $payment?->gateway_transaction_id : 'Not a Stripe payment' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Payment method</dt><dd class="font-semibold">{{ $payment?->display_method ?: '—' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Original payment amount</dt><dd class="font-semibold">{{ number_format((float) ($payment?->amount ?? 0), 2) }} {{ $currency }}</dd></div>
            </dl>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-[#18315d]">Refund Transaction</h2>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Cancellation reference</dt><dd class="font-mono font-semibold">{{ $refund->bookingCancellation?->reference ?: '—' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Refund amount</dt><dd class="font-bold text-emerald-700">{{ $refund->amount === null ? 'Awaiting approval' : number_format((float) $refund->amount, 2).' '.$currency }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Method</dt><dd class="font-semibold">{{ $payment?->gateway_name ?: '—' }}</dd></div>
                <div class="flex flex-col gap-1"><dt class="text-slate-500">Stripe Refund ID</dt><dd class="break-all font-mono text-xs font-semibold">{{ $refund->gateway_refund_id ?: 'Not assigned' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Stripe status</dt><dd class="font-semibold">{{ $refund->stripe_status ?: '—' }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Requested / processed</dt><dd class="text-right font-semibold">{{ $refund->requested_at?->format('M d, Y H:i') ?: '—' }}<br>{{ $refund->processed_at?->format('M d, Y H:i') ?: 'Not completed' }}</dd></div>
            </dl>
            @if ($refund->failure_reason)
                <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800"><strong>Failure reason:</strong> {{ $refund->failure_reason }}</div>
            @endif
        </article>
    </div>

    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-[#18315d]">Processing History</h2>
                <p class="mt-1 text-xs text-slate-500">Each retry has its own idempotency key and provider response.</p>
            </div>
            @if (in_array($status, ['pending', 'failed', 'processing'], true))
                <form method="POST" action="{{ route('role.refunds.process', ['refund' => $refund->id]) }}" onsubmit="return confirm('Send or safely retry this refund with Stripe?');">
                    @csrf
                    <button class="min-h-10 rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white hover:bg-blue-800">{{ $status === 'failed' ? 'Retry failed refund' : ($status === 'processing' ? 'Retry safely' : 'Process refund') }}</button>
                </form>
            @endif
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr><th class="px-3 py-2">Attempt</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Stripe refund ID</th><th class="px-3 py-2">Requested</th><th class="px-3 py-2">Processed</th><th class="px-3 py-2">Failure</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($refund->attempts as $attempt)
                        <tr>
                            <td class="px-3 py-3">{{ $attempt->attempt_number }}</td>
                            <td class="px-3 py-3">{{ ucfirst($attempt->status) }}{{ $attempt->gateway_status ? ' · '.$attempt->gateway_status : '' }}</td>
                            <td class="break-all px-3 py-3 font-mono text-xs">{{ $attempt->gateway_refund_id ?: '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-3">{{ $attempt->requested_at?->format('M d, Y H:i:s') ?: '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-3">{{ $attempt->processed_at?->format('M d, Y H:i:s') ?: 'Awaiting confirmation' }}</td>
                            <td class="max-w-xs px-3 py-3 text-rose-700">{{ $attempt->failure_reason ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No Stripe processing attempts have been made.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-bold text-[#18315d]">Audit History</h2>
        <ol class="mt-3 space-y-3">
            @forelse ($refund->auditLogs as $entry)
                <li class="border-l-2 border-blue-200 pl-3 text-sm">
                    <p class="font-semibold">{{ str_replace('.', ' ', $entry->action) }}</p>
                    <p class="text-xs text-slate-500">{{ $entry->user?->name ?: 'System / webhook' }} · {{ $entry->created_at?->format('M d, Y H:i:s') }}</p>
                </li>
            @empty
                <li class="text-sm text-slate-500">No refund actions have been logged.</li>
            @endforelse
        </ol>
    </article>
</section>
@endsection
