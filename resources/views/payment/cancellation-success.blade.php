@extends('layouts.public')

@section('title', 'Cancellation Submitted')

@section('content')
@php
    $cancellationReference = $cancellation->reference ?: 'CAN'.str_pad((string) $cancellation->getKey(), 8, '0', STR_PAD_LEFT);
    $refundReference = $refunds->first()
        ? 'REF'.str_pad((string) $refunds->first()->getKey(), 8, '0', STR_PAD_LEFT)
        : '—';
    $currency = $refunds->first()?->payment?->currency?->value ?? $booking->currency?->value ?? 'USD';
@endphp
<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] px-4 py-10 sm:px-6">
    <main class="mx-auto max-w-2xl">
        @include('payment.partials.cancellation-progress', ['activeStep' => 3])
        <section class="rounded-xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-10">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
            </div>
            <h1 class="mt-5 text-2xl font-bold text-slate-900">Cancellation Submitted</h1>
            <p class="mt-2 text-sm text-slate-600">Your request is waiting for administrator review. Your booking remains active until the cancellation is approved and completed.</p>

            <dl class="mt-7 space-y-3 rounded-xl border border-slate-200 p-4 text-left text-sm">
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Booking Reference</dt><dd class="text-right font-semibold text-slate-900">{{ $booking->pnr ?: $booking->booking_reference }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Cancellation Reference</dt><dd class="text-right font-mono font-semibold text-slate-900">{{ $cancellationReference }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Requested</dt><dd class="text-right font-semibold text-slate-900">{{ $cancellation->requested_at?->format('M d, Y · h:i A') }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Reason</dt><dd class="text-right font-semibold text-slate-900">{{ $cancellation->reason }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Cancellation Fee Estimate</dt><dd class="text-right font-semibold text-slate-700">{{ $currency }} {{ number_format((float) $cancellation->cancellation_fee, 2) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Refund Reference</dt><dd class="text-right font-mono font-semibold text-slate-900">{{ $refundReference }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Refund Estimate</dt><dd class="text-right font-semibold text-slate-700">{{ $currency }} {{ number_format((float) $cancellation->refund_amount, 2) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-500">Cancellation Status</dt><dd><span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">{{ $cancellation->status?->label ?: 'Pending Review' }}</span></dd></div>
                @foreach ($cancellationPassengers as $item)
                    <div class="flex justify-between gap-3">
                        <dt class="text-slate-500">{{ trim(($item->passenger?->first_name ?? '').' '.($item->passenger?->last_name ?? '')) ?: 'Passenger' }}</dt>
                        <dd class="text-right font-semibold text-slate-700">{{ $currency }} {{ number_format((float) $item->refund_amount, 2) }} estimated refund</dd>
                    </div>
                @endforeach
            </dl>

            <div class="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('payment.refunds.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white hover:bg-blue-800">View My Refunds</a>
                <a href="{{ route('payment.confirmation', ['booking_id' => $booking->getKey()]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to Booking</a>
            </div>
        </section>
    </main>
</div>
@endsection
