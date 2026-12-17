@extends('layouts.public')

@section('title', 'Refund Details')

@section('content')
@php
    $refundReference = 'REF'.str_pad((string) $refund->getKey(), 8, '0', STR_PAD_LEFT);
    $payment = $refund->payment;
    $booking = $payment?->booking;
    $statusKey = $refund->status?->key;
@endphp
<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] px-4 py-8 sm:px-6">
    <main class="mx-auto max-w-4xl">
        <a href="{{ route('payment.refunds.index') }}" class="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-blue-700 hover:text-blue-900"><span aria-hidden="true">←</span> Back to My Refunds</a>
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-blue-700">Refund Details</p>
                    <h1 class="mt-1 text-2xl font-bold text-[#0b347b]">{{ $refundReference }}</h1>
                </div>
                <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">{{ $refund->status?->label ?: 'Pending Review' }}</span>
            </div>

            <div class="mt-6 grid min-w-0 gap-8 md:grid-cols-[minmax(0,1.2fr)_minmax(0,0.8fr)]">
                <dl class="grid min-w-0 gap-4 text-sm sm:grid-cols-2">
                    <div class="min-w-0"><dt class="text-slate-500">Booking Reference</dt><dd class="mt-1 break-all font-semibold leading-5 text-slate-900 [overflow-wrap:anywhere]">{{ $booking?->pnr ?: $booking?->booking_reference ?: '—' }}</dd></div>
                    <div class="min-w-0"><dt class="text-slate-500">Payment Reference</dt><dd class="mt-1 min-w-0 break-all font-mono text-xs font-semibold leading-5 text-slate-900 [overflow-wrap:anywhere]">{{ $payment?->transaction_reference ?: 'PAY'.str_pad((string) ($payment?->getKey() ?? 0), 6, '0', STR_PAD_LEFT) }}</dd></div>
                    <div class="min-w-0"><dt class="text-slate-500">Refund Method</dt><dd class="mt-1 font-semibold text-slate-900">{{ $payment?->display_method ?: '—' }}</dd></div>
                    <div class="min-w-0"><dt class="text-slate-500">Original Payment</dt><dd class="mt-1 font-semibold text-slate-900">{{ $payment?->currency?->value ?? '—' }} {{ number_format((float) ($payment?->amount ?? 0), 2) }}</dd></div>
                    <div>
                        <dt class="text-slate-500">Refund Amount</dt>
                        <dd class="mt-1 inline-flex min-w-36 flex-col items-start rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                            @if ($refund->amount !== null)
                                <span class="font-semibold text-slate-900">{{ $payment?->currency?->key ?: $payment?->currency?->value ?: '—' }} {{ number_format((float) $refund->amount, 2) }}</span>
                                <span class="mt-0.5 text-xs text-slate-500">Allocated amount</span>
                            @elseif ($refund->bookingCancellation?->refund_amount !== null)
                                <span class="font-semibold text-slate-900">{{ $payment?->currency?->key ?: $payment?->currency?->value ?: '—' }} {{ number_format((float) $refund->bookingCancellation->refund_amount, 2) }}</span>
                                <span class="mt-0.5 text-xs text-slate-500">Estimated cancellation total</span>
                            @else
                                <span class="font-semibold text-slate-700">To be confirmed after review</span>
                            @endif
                        </dd>
                    </div>
                    <div><dt class="text-slate-500">Requested Date</dt><dd class="mt-1 font-semibold text-slate-900">{{ $refund->requested_at?->format('M d, Y · h:i A') ?: '—' }}</dd></div>
                    @if ($refund->failure_reason)
                        <div class="sm:col-span-2"><dt class="text-slate-500">Update</dt><dd class="mt-1 font-semibold text-rose-700">{{ $refund->failure_reason }}</dd></div>
                    @endif
                </dl>

                <ol class="space-y-5 border-l-2 border-slate-200 pl-5 text-sm" aria-label="Refund progress">
                    <li class="relative">
                        <span class="absolute -left-[1.72rem] top-0.5 h-3 w-3 rounded-full bg-blue-600 ring-4 ring-blue-50"></span>
                        <p class="font-bold text-slate-900">Refund Requested</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $refund->requested_at?->format('M d, Y · h:i A') ?: 'Request received' }}</p>
                    </li>
                    <li class="relative">
                        <span @class([
                            'absolute -left-[1.72rem] top-0.5 h-3 w-3 rounded-full ring-4',
                            'bg-blue-600 ring-blue-50' => in_array($statusKey, ['processing', 'completed'], true),
                            'bg-slate-300 ring-slate-100' => ! in_array($statusKey, ['processing', 'completed'], true),
                        ])></span>
                        <p class="font-bold {{ $statusKey === 'processing' || $statusKey === 'completed' ? 'text-slate-900' : 'text-slate-400' }}">Processing</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $statusKey === 'processing' ? 'Your refund is being processed.' : 'Waiting for review.' }}</p>
                    </li>
                    <li class="relative">
                        <span @class([
                            'absolute -left-[1.72rem] top-0.5 h-3 w-3 rounded-full ring-4',
                            'bg-emerald-600 ring-emerald-50' => $statusKey === 'completed',
                            'bg-slate-300 ring-slate-100' => $statusKey !== 'completed',
                        ])></span>
                        <p class="font-bold {{ $statusKey === 'completed' ? 'text-emerald-800' : 'text-slate-400' }}">Refund Completed</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $refund->processed_at?->format('M d, Y · h:i A') ?: 'Will be updated when completed.' }}</p>
                    </li>
                </ol>
            </div>
        </section>
    </main>
</div>
@endsection
