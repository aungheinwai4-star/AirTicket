@extends('layouts.public')

@section('title', 'My Bookings')

@section('content')
<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] px-4 py-8 sm:px-6">
    <main class="mx-auto max-w-6xl">
        <header class="mb-6">
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-700">AIRNOVA Account</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-[#0b347b]">My Bookings</h1>
            <p class="mt-1 text-sm text-slate-600">View your flight bookings, payment status, and itinerary.</p>
        </header>

        <section class="space-y-4">
            @forelse ($bookings as $booking)
                @php
                    $bookingStatus = $booking->status?->label ?: $booking->status?->value ?: 'Unknown';
                    $bookingStatusKey = $booking->status?->key;
                    $payment = $booking->payments->sortByDesc('id')->first();
                    $paymentStatus = $payment?->paymentStatus?->label
                        ?: $payment?->paymentStatus?->value
                        ?: 'Not submitted';
                    $paymentMethod = $payment?->paymentMethod?->label
                        ?: $payment?->paymentMethod?->value;
                @endphp
                <article class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 px-5 py-4">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Booking reference</p>
                            <h2 class="mt-1 font-mono text-lg font-bold text-[#0b347b]">{{ $booking->booking_reference }}</h2>
                            <p class="mt-1 text-xs text-slate-500">
                                Booked {{ $booking->booked_at?->format('M d, Y') ?? 'date unavailable' }}
                            </p>
                        </div>
                        <span @class([
                            'inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-emerald-100 text-emerald-800' => in_array($bookingStatusKey, ['confirmed', 'completed'], true),
                            'bg-amber-100 text-amber-800' => $bookingStatusKey === 'pending',
                            'bg-rose-100 text-rose-800' => in_array($bookingStatusKey, ['cancelled', 'refunded'], true),
                            'bg-slate-100 text-slate-700' => ! in_array($bookingStatusKey, ['confirmed', 'completed', 'pending', 'cancelled', 'refunded'], true),
                        ])>{{ $bookingStatus }}</span>
                    </header>

                    <div class="grid gap-5 px-5 py-4 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
                        <div class="space-y-3">
                            @forelse ($booking->legs as $leg)
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                                    <span class="font-semibold text-slate-900">
                                        {{ $leg->flight?->departureAirport?->airport_code ?? '—' }}
                                        <span class="mx-1 text-slate-400">→</span>
                                        {{ $leg->flight?->arrivalAirport?->airport_code ?? '—' }}
                                    </span>
                                    <span class="text-slate-600">
                                        {{ $leg->flight?->departure_datetime?->format('D, M d, Y · h:i A') ?? 'Schedule unavailable' }}
                                    </span>
                                    @if ($leg->flight?->flight_number)
                                        <span class="text-xs text-slate-500">{{ $leg->flight->airline?->name }} · {{ $leg->flight->flight_number }}</span>
                                    @endif
                                    @if ($leg->direction === 'return')
                                        <span class="rounded bg-blue-50 px-2 py-0.5 text-xs font-semibold text-blue-700">Return</span>
                                    @endif
                                </div>
                            @empty
                                <p class="text-sm text-slate-500">Flight itinerary is unavailable.</p>
                            @endforelse
                        </div>

                        <div class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm md:min-w-64">
                            <div>
                                <p class="text-xs text-slate-500">Passengers</p>
                                <p class="mt-1 font-medium text-slate-800">
                                    {{ $booking->passengers->count() }}
                                    {{ \Illuminate\Support\Str::plural('passenger', $booking->passengers->count()) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Total</p>
                                <p class="mt-1 font-semibold text-slate-900">
                                    {{ $booking->currency?->key ?: $booking->currency?->value ?: '—' }}
                                    {{ number_format((float) $booking->total_amount, 2) }}
                                </p>
                            </div>
                            <div class="col-span-2">
                                <p class="text-xs text-slate-500">Payment</p>
                                <p class="mt-1 font-medium text-slate-800">
                                    {{ $paymentMethod ? $paymentMethod.' · ' : '' }}{{ $paymentStatus }}
                                </p>
                            </div>
                        </div>
                    </div>

                    @if ($payment || $bookingStatusKey === 'pending')
                        <footer class="flex justify-end border-t border-slate-100 bg-slate-50 px-5 py-3">
                            @if ($payment)
                                <a href="{{ route('payment.confirmation', ['booking_id' => $booking->getKey()]) }}" class="text-sm font-semibold text-blue-700 hover:underline">
                                    View booking and payment
                                </a>
                            @else
                                <a href="{{ route('payment.select', ['booking_id' => $booking->getKey()]) }}" class="text-sm font-semibold text-blue-700 hover:underline">
                                    Continue payment
                                </a>
                            @endif
                        </footer>
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm">
                    <h2 class="text-lg font-semibold text-slate-900">No bookings yet</h2>
                    <p class="mt-2 text-sm text-slate-600">Your flight bookings will appear here after you book.</p>
                    <a href="{{ route('home') }}#flights" class="mt-5 inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white hover:bg-blue-800">
                        Search flights
                    </a>
                </div>
            @endforelse
        </section>

        @if ($bookings->hasPages())
            <div class="mt-5 rounded-xl border border-slate-200 bg-white px-4 py-3">
                {{ $bookings->links() }}
            </div>
        @endif
    </main>
</div>
@endsection
