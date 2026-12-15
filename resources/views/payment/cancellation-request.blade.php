@extends('layouts.public')

@section('title', 'Request Cancellation')

@section('content')
@php
    $firstLeg = $booking->legs->first();
    $flight = $firstLeg?->flight ?? $booking->flight;
@endphp
<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] px-4 py-8 sm:px-6">
    <main class="mx-auto max-w-3xl">
        <a href="{{ route('payment.confirmation', ['booking_id' => $bookingId]) }}" class="mb-5 inline-flex items-center gap-2 text-sm font-semibold text-blue-700 hover:text-blue-900">
            <span aria-hidden="true">←</span> Back to Booking Details
        </a>
        @include('payment.partials.cancellation-progress', ['activeStep' => 1])

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            <h1 class="text-2xl font-bold text-[#0b347b]">Request Cancellation</h1>
            <p class="mt-1 text-sm text-slate-600">Review your booking and tell us why you want to cancel.</p>

            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <article class="mt-6 rounded-xl border border-blue-100 bg-blue-50/70 p-4">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Booking</p>
                <p class="mt-1 text-sm font-bold text-slate-900">{{ $booking->pnr ?: $booking->booking_reference }}</p>
                @if ($flight)
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-bold text-slate-900">{{ $flight->departureAirport?->airport_code ?: '—' }} <span class="text-blue-600">→</span> {{ $flight->arrivalAirport?->airport_code ?: '—' }}</p>
                            <p class="text-xs text-slate-500">{{ $flight->departureAirport?->name ?: 'Departure' }} to {{ $flight->arrivalAirport?->name ?: 'Arrival' }}</p>
                        </div>
                        <div class="text-left sm:text-right">
                            <p class="text-sm font-semibold text-slate-800">{{ $flight->departure_datetime?->format('D, M d, Y') ?: '—' }}</p>
                            <p class="text-xs text-slate-500">{{ $flight->flight_number ?: '' }}</p>
                        </div>
                    </div>
                @endif
                @if ($booking->passengers->isNotEmpty())
                    <p class="mt-3 border-t border-blue-100 pt-3 text-sm text-slate-600">
                        {{ $booking->passengers->count() }} {{ \Illuminate\Support\Str::plural('passenger', $booking->passengers->count()) }}
                    </p>
                @endif
            </article>

            @if ($noEligiblePassengers)
                <div role="status" class="mt-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    No eligible passengers are available for cancellation.
                </div>
            @else
            <form method="POST" action="{{ route('payment.cancel-booking.store-summary', ['bookingId' => $bookingId]) }}" class="mt-6 space-y-6">
                @csrf
                <fieldset>
                    <legend class="text-sm font-bold text-slate-900">Passengers to cancel</legend>
                    <p class="mt-1 text-xs text-slate-500">Select one or more eligible passengers. Other passengers will keep their booking and tickets.</p>
                    <div class="mt-3 space-y-2">
                        @foreach ($availablePassengers as $passenger)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-slate-200 p-4 hover:border-blue-300 hover:bg-blue-50/50">
                                <input
                                    type="checkbox"
                                    name="passenger_ids[]"
                                    value="{{ $passenger->id }}"
                                    @checked(in_array((int) $passenger->id, array_map('intval', old('passenger_ids', $selectedPassengerIds)), true))
                                    class="mt-0.5 rounded border-slate-300 text-blue-700 focus:ring-blue-600"
                                >
                                <span>
                                    <span class="block text-sm font-semibold text-slate-900">{{ trim($passenger->first_name.' '.$passenger->last_name) ?: 'Passenger '.$passenger->id }}</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', $passenger->passenger_type ?: 'passenger')) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('passenger_ids')
                        <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                </fieldset>

                <label for="reason" class="block text-sm font-bold text-slate-900">Reason for cancellation
                    <select id="reason" name="reason" required class="mt-2 min-h-11 w-full rounded-lg border-slate-300 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Select a reason</option>
                        @foreach ($reasons as $reasonOption)
                            <option value="{{ $reasonOption }}" @selected(old('reason') === $reasonOption)>{{ $reasonOption }}</option>
                        @endforeach
                    </select>
                </label>

                <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                    <p class="font-semibold">Refund information</p>
                    <p class="mt-1 text-xs leading-5">Your estimate is calculated from the active airline fare policy and will be reviewed by an administrator. No refund is processed at this step.</p>
                </div>

                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-between">
                    <a href="{{ route('payment.confirmation', ['booking_id' => $bookingId]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back</a>
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white hover:bg-blue-800">Continue <span aria-hidden="true">→</span></button>
                </div>
            </form>
            @endif
        </section>
    </main>
</div>
@endsection
