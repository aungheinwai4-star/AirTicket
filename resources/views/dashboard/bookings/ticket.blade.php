<article class="mx-auto max-w-2xl border-2 border-blue-200 bg-white p-5 text-slate-900 sm:p-8">
    <header class="flex flex-wrap items-start justify-between gap-3 border-b-2 border-blue-700 pb-5">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-blue-700">AirNova Airlines</p>
            <h2 class="mt-2 text-2xl font-extrabold text-[#122b56]">Booking Confirmation</h2>
            <p class="mt-1 text-sm text-slate-500">Passenger travel document</p>
        </div>
        <div class="text-right">
            <p class="text-xs font-semibold uppercase text-slate-500">PNR / Booking Reference</p>
            <p class="mt-1 text-lg font-extrabold tracking-wide text-[#122b56]">{{ $booking['reference'] }}</p>
        </div>
    </header>
    <div class="mt-6 grid gap-5 sm:grid-cols-2">
        <section>
            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Passenger</h3>
            <p class="mt-2 font-bold">{{ $booking['passenger'] }}</p>
            <p class="mt-1 break-all text-sm text-slate-600">{{ $booking['email'] }}</p>
            <p class="mt-1 text-sm text-slate-600">{{ $booking['phone'] }}</p>
        </section>
        <section>
            <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">Booking</h3>
            <p class="mt-2 text-sm"><span class="font-semibold">Status:</span> {{ $booking['status'] }}</p>
            <p class="mt-1 text-sm"><span class="font-semibold">Booked:</span> {{ \Illuminate\Support\Carbon::parse($booking['date'])->format('M d, Y') }}</p>
            <p class="mt-1 text-sm"><span class="font-semibold">Payment:</span> {{ $booking['payment'] }}</p>
        </section>
    </div>
    <section class="mt-6 rounded-lg bg-blue-50 p-4">
        <h3 class="text-xs font-bold uppercase tracking-wide text-blue-900">Flight Itinerary</h3>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
            <div><p class="text-lg font-extrabold text-[#122b56]">{{ $booking['flight'] }}</p><p class="text-sm text-slate-600">{{ $booking['airline'] }}</p></div>
            <p class="text-sm font-semibold text-slate-700">{{ $booking['route'] }}</p>
        </div>
        <p class="mt-3 text-sm text-slate-600">{{ \Illuminate\Support\Carbon::parse($booking['date'])->format('M d, Y') }} · {{ $booking['departure'] }}</p>
    </section>
    <footer class="mt-6 flex items-center justify-between border-t border-slate-200 pt-4">
        <span class="text-sm font-semibold text-slate-600">Total Amount</span>
        <span class="text-xl font-extrabold text-[#122b56]">{{ $booking['currency'] }} {{ number_format($booking['amount'], 2) }}</span>
    </footer>
    <p class="mt-5 text-center text-xs text-slate-500">Demo booking details · Contact the airline to confirm live itinerary information.</p>
</article>
