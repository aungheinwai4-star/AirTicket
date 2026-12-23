@extends('layouts.admin-dashboard')

@section('title', 'Refund Details')

@section('content')
@php
    $payment = $refund->payment;
    $booking = $payment?->booking;
    $currency = $payment?->currency?->key ?: $payment?->currency?->value ?: '—';
    $status = $refund->status?->key;
    $isKbzTestPayment = $payment?->gateway_name === 'kbz-test';
    $canSimulateKbzTestRefund = $isKbzTestPayment
        && app()->environment(['local', 'testing'])
        && $payment?->paymentStatus?->key === 'paid';
    $canProcessRefund = $payment?->gateway_name === 'stripe' || $canSimulateKbzTestRefund;
@endphp
<section class="mx-auto max-w-5xl space-y-5" aria-labelledby="refund-details-heading">
    @include('dashboard.payments.partials.feedback')
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.payments.index') }}" class="hover:text-blue-700">Payment Management</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.refunds.index') }}" class="hover:text-blue-700">Refunds</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Details</span>
    </nav>
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 id="refund-details-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Refund Details</h1>
            <p class="mt-1 font-mono text-sm text-slate-500">REF{{ str_pad((string) $refund->id, 8, '0', STR_PAD_LEFT) }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($payment)
                <a href="{{ route('role.payments.show', ['payment' => $payment->transaction_reference ?: $payment->gateway_transaction_id ?: $payment->getKey()]) }}" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-blue-200 bg-white px-3 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                    <x-icon name="credit-card" class="h-4 w-4" />Original Payment
                </a>
            @endif
            @if ($booking && ($booking->pnr || $booking->booking_reference))
                <a href="{{ route('role.bookings.show', ['booking' => $booking->pnr ?: $booking->booking_reference]) }}" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-blue-200 bg-white px-3 text-sm font-semibold text-blue-700 hover:bg-blue-50">
                    <x-icon name="ticket" class="h-4 w-4" />Booking
                </a>
            @endif
            <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800">{{ $refund->status?->label ?: 'Unknown' }}</span>
        </div>
    </header>

    <article class="surface-card overflow-hidden shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-gradient-to-r from-indigo-50 via-white to-sky-50 px-4 py-3.5 sm:px-5">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-indigo-600">Transaction overview</p>
                <p class="mt-0.5 text-sm font-semibold text-slate-800">Original payment &amp; refund transaction</p>
            </div>
            <div class="min-w-[11rem] rounded-lg border border-slate-200/80 bg-white/80 px-3 py-2 sm:text-right">
                <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Refund amount</p>
                <p class="mt-0.5 text-base font-bold tabular-nums text-slate-900">{{ $refund->amount === null ? 'Awaiting approval' : number_format((float) $refund->amount, 2).' '.$currency }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 divide-y divide-slate-200/80 md:grid-cols-2 md:divide-x md:divide-y-0">
            <section class="min-w-0 p-4 sm:p-5" aria-labelledby="original-payment-heading">
                <h2 id="original-payment-heading" class="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-900">
                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-500" aria-hidden="true"></span>
                    Original Payment
                </h2>
                <dl class="grid grid-cols-1 gap-1.5 text-sm">
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2">
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Booking</dt>
                        <dd class="mt-0.5 break-words text-sm font-medium leading-4 text-slate-800">
                            @if ($booking && ($booking->pnr || $booking->booking_reference))
                                <a href="{{ route('role.bookings.show', ['booking' => $booking->pnr ?: $booking->booking_reference]) }}" class="text-blue-700 hover:underline">{{ $booking->pnr ?: $booking->booking_reference }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2"><dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Customer</dt><dd class="mt-0.5 break-words text-sm font-medium leading-4 text-slate-800">{{ $booking?->user?->name ?: $booking?->contact_email ?: '—' }}</dd></div>
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2">
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Payment reference</dt>
                        <dd class="mt-0.5 break-all font-mono text-xs font-medium leading-4 text-slate-800">
                            @if ($payment)
                                <a href="{{ route('role.payments.show', ['payment' => $payment->transaction_reference ?: $payment->gateway_transaction_id ?: $payment->getKey()]) }}" class="text-blue-700 hover:underline">{{ $payment->transaction_reference ?: $payment->gateway_transaction_id ?: 'PAY'.str_pad((string) $payment->getKey(), 6, '0', STR_PAD_LEFT) }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2"><dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Original payment transaction ID</dt><dd class="mt-0.5 break-all font-mono text-xs font-medium leading-4 text-slate-800">{{ $payment?->gateway_transaction_id ?: '—' }}</dd></div>
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2"><dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Payment method</dt><dd class="mt-0.5 text-sm font-medium leading-4 text-slate-800">{{ $payment?->display_method ?: '—' }}</dd></div>
                    <div class="min-w-0 rounded-lg border border-indigo-100 bg-indigo-50/70 px-3 py-2"><dt class="text-[10px] font-semibold uppercase tracking-wide text-indigo-700">Original amount</dt><dd class="mt-0.5 text-sm font-semibold tabular-nums leading-4 text-slate-900">{{ number_format((float) ($payment?->amount ?? 0), 2) }} {{ $currency }}</dd></div>
                </dl>
            </section>

            <section class="min-w-0 p-4 sm:p-5" aria-labelledby="refund-transaction-heading">
                <h2 id="refund-transaction-heading" class="mb-3 flex items-center gap-2 text-sm font-semibold text-slate-900">
                    <span class="h-1.5 w-1.5 rounded-full bg-sky-500" aria-hidden="true"></span>
                    Refund Transaction
                </h2>
                <dl class="grid grid-cols-1 gap-1.5 text-sm">
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2"><dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Cancellation ref.</dt><dd class="mt-0.5 break-all font-mono text-xs font-medium leading-4 text-slate-800">{{ $refund->bookingCancellation?->reference ?: '—' }}</dd></div>
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2"><dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Refund status</dt><dd class="mt-0.5 text-sm font-medium leading-4 text-slate-800">{{ $refund->status?->label ?: 'Unknown' }}</dd></div>
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2"><dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Method</dt><dd class="mt-0.5 text-sm font-medium leading-4 text-slate-800">{{ $payment?->gateway_name ?: '—' }}</dd></div>
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2"><dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Provider refund reference</dt><dd class="mt-0.5 break-all font-mono text-xs font-medium leading-4 text-slate-800">{{ $refund->gateway_refund_id ?: 'Not assigned' }}</dd></div>
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2"><dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Provider status</dt><dd class="mt-0.5 text-sm font-medium leading-4 text-slate-800">{{ $refund->stripe_status ?: '—' }}</dd></div>
                    <div class="min-w-0 rounded-lg border border-slate-100 bg-slate-50/70 px-3 py-2">
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Requested / processed</dt>
                        <dd class="mt-0.5 text-xs font-medium leading-4 text-slate-800">
                            {{ $refund->requested_at?->format('M d, Y H:i') ?: '—' }}<br>
                            <span class="text-slate-500">{{ $refund->processed_at?->format('M d, Y H:i') ?: 'Not completed' }}</span>
                        </dd>
                    </div>
                </dl>
                @if ($refund->failure_reason)
                    <p class="mt-3 border-l-2 border-rose-400 pl-3 text-xs text-rose-700"><strong>Failure reason:</strong> {{ $refund->failure_reason }}</p>
                @endif
            </section>
        </div>
    </article>

    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-[#18315d]">Processing History</h2>
                <p class="mt-1 text-xs text-slate-500">Each retry has its own idempotency key and provider response.</p>
            </div>
            @if (in_array($status, ['pending', 'failed', 'processing'], true) && $canProcessRefund)
                @php($refundActionLabel = $isKbzTestPayment ? 'Simulate KBZ Pay test refund' : ($status === 'failed' ? 'Retry failed refund' : ($status === 'processing' ? 'Retry safely' : 'Process refund')))
                @php($refundConfirmation = $isKbzTestPayment ? 'Simulate this KBZ Pay test refund? No money will be transferred.' : 'Send or safely retry this refund with Stripe?')
                <form method="POST" action="{{ route('role.refunds.process', ['refund' => $refund->id]) }}">
                    @csrf
                    <button
                        type="button"
                        aria-haspopup="dialog"
                        x-on:click="$dispatch('open-modal', 'process-refund-confirmation')"
                        class="min-h-10 rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white hover:bg-blue-800"
                    >{{ $refundActionLabel }}</button>
                    <x-modal name="process-refund-confirmation" maxWidth="md" focusable>
                        <div role="dialog" aria-modal="true" aria-labelledby="process-refund-title" aria-describedby="process-refund-description" class="p-6">
                            <h2 id="process-refund-title" class="text-lg font-semibold text-slate-900">Confirm refund processing?</h2>
                            <p id="process-refund-description" class="mt-2 text-sm leading-6 text-slate-600">{{ $refundConfirmation }}</p>
                            <div class="mt-6 flex justify-end gap-2">
                                <x-secondary-button type="button" x-on:click="$dispatch('close-modal', 'process-refund-confirmation')"> back</x-secondary-button>
                                <button type="submit" class="min-h-10 rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white hover:bg-blue-800">{{ $refundActionLabel }}</button>
                            </div>
                        </div>
                    </x-modal>
                </form>
            @elseif (in_array($status, ['pending', 'failed', 'processing'], true) && $isKbzTestPayment)
                <p role="status" class="max-w-xl rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    @if (! app()->environment(['local', 'testing']))
                        KBZ Pay test refund simulation is disabled outside local and testing environments. No money will be transferred.
                    @else
                        Only paid KBZ Pay test transactions can be simulated. No money will be transferred.
                    @endif
                </p>
            @endif
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase text-slate-500">
                    <tr><th class="px-3 py-2">Attempt</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Provider refund reference</th><th class="px-3 py-2">Requested</th><th class="px-3 py-2">Processed</th><th class="px-3 py-2">Failure</th></tr>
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
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No refund processing attempts have been made.</td></tr>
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
