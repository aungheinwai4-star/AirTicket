@extends('layouts.public')

@section('title', 'Cancellation Summary')

@section('content')
<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] px-4 py-8 sm:px-6">
    <main class="mx-auto max-w-3xl">
        @include('payment.partials.cancellation-progress', ['activeStep' => 2])
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold text-[#0b347b]">Cancellation Summary</h1>
            <p class="mt-1 text-sm text-slate-600">Check the details before confirming your cancellation.</p>

            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
            @endif

            <dl class="mt-6 divide-y divide-slate-100 rounded-xl border border-slate-200 px-4">
                <div class="flex flex-wrap justify-between gap-2 py-4 text-sm">
                    <dt class="text-slate-600">Booking reference</dt>
                    <dd class="font-semibold text-slate-900">{{ $booking->pnr ?: $booking->booking_reference }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-4 text-sm">
                    <dt class="text-slate-600">Cancellation type</dt>
                    <dd class="font-semibold text-slate-900">{{ count($selectedPassengerIds) === $booking->passengers->count() ? 'Full booking' : 'Selected passengers only' }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-4 text-sm">
                    <dt class="text-slate-600">Passengers</dt>
                    <dd class="text-right font-semibold text-slate-900">
                        {{ $booking->passengers->whereIn('id', $selectedPassengerIds)->map(fn ($passenger) => trim($passenger->first_name.' '.$passenger->last_name))->filter()->join(', ') }}
                    </dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-4 text-sm">
                    <dt class="text-slate-600">Reason</dt>
                    <dd class="font-semibold text-slate-900">{{ $reason }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-4 text-sm">
                    <dt class="text-slate-600">Original payment</dt>
                    <dd class="font-semibold text-slate-900">{{ $currency }} {{ number_format($originalPayment, 2) }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-4 text-sm">
                    <dt class="text-slate-600">Cancellation fee</dt>
                    <dd class="font-semibold text-slate-700">{{ $currency }} {{ number_format($calculation['cancellation_fee'] / 100, 2) }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-4 text-base font-bold">
                    <dt class="text-emerald-800">Refund amount</dt>
                    <dd class="text-emerald-800">{{ $currency }} {{ number_format($calculation['refund_amount'] / 100, 2) }}</dd>
                </div>
                <div class="flex flex-wrap justify-between gap-2 py-4 text-sm">
                    <dt class="text-slate-600">Non-refundable amount</dt>
                    <dd class="font-semibold text-slate-700">{{ $currency }} {{ number_format($calculation['non_refundable_amount'] / 100, 2) }}</dd>
                </div>
            </dl>

            <div class="mt-5 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                <p class="font-semibold">What happens next?</p>
                <p class="mt-1 text-xs leading-5">Your cancellation request will be reviewed by an administrator. Your booking and tickets remain active until the request is approved and completed. Any refund is sent to the original payment method only after review.</p>
            </div>

            <form method="POST" action="{{ route('payment.cancel-booking.store', ['bookingId' => $bookingId]) }}" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                @csrf
                <a href="{{ route('payment.cancel-booking.create', ['bookingId' => $bookingId]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back</a>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white hover:bg-blue-800">Confirm Cancellation</button>
            </form>
        </section>
    </main>
</div>
@endsection
