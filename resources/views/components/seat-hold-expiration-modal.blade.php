<dialog
    data-seat-hold-expired-modal
    aria-labelledby="seat-hold-expired-title"
    aria-describedby="seat-hold-expired-message"
    class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-slate-200 bg-white p-0 text-left shadow-2xl backdrop:bg-slate-950/60"
>
    <div class="p-6 text-center sm:p-8">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-50 text-amber-600 ring-1 ring-amber-100">
            <x-icon name="clock-3" class="h-7 w-7" />
        </span>
        <h2 id="seat-hold-expired-title" class="mt-5 text-2xl font-bold tracking-tight text-[#0b315f]">
            Seat Hold Expired
        </h2>
        <p id="seat-hold-expired-message" class="mt-3 text-sm leading-6 text-slate-600">
            Your 10-minute seat reservation has expired. Your selected seat is now available for other customers.
        </p>
        <button
            type="button"
            data-seat-hold-expired-confirm
            autofocus
            class="mt-5 inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-[#176ae4] px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1256bd] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 sm:w-auto"
        >
            OK – Back to Seat Selection
        </button>
    </div>
</dialog>
