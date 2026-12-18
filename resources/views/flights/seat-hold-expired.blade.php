@extends('layouts.public')

@section('title', 'Seat Hold Expired')

@section('content')
<div class="flex flex-1 items-center bg-[#f7f8fa] px-4 py-12 sm:px-6">
    <main class="mx-auto w-full max-w-2xl">
        <section class="rounded-2xl border border-slate-200 bg-white px-6 py-10 text-center shadow-sm sm:px-10">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                <x-icon name="clock-3" class="h-8 w-8" />
            </span>
            <p class="mt-6 text-xs font-bold uppercase tracking-[0.16em] text-blue-700">Seat reservation</p>
            <h1 class="mt-2 text-2xl font-bold tracking-tight text-[#0b315f] sm:text-3xl">Your Seat Hold Has Expired</h1>
            <p class="mx-auto mt-3 max-w-lg text-sm leading-6 text-slate-600">
                Your selected seats are no longer reserved. Please select your seats again to continue your booking.
            </p>

            <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                <a href="{{ route('flights.seats', ['booking_id' => $bookingId]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-[#176ae4] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1256bd] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                    <x-icon name="seat" class="h-4 w-4" />
                    Return to Seat Selection
                </a>
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                    Back to Flight Search
                </a>
            </div>
        </section>
    </main>
</div>
@endsection
