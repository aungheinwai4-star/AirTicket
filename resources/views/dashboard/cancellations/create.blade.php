@extends('layouts.admin-dashboard')

@section('title', 'Request Booking Cancellation')

@section('content')
<section class="space-y-5" aria-labelledby="cancel-booking-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.cancellations.index') }}" class="hover:text-blue-700">Cancellation Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">New request</span>
    </nav>

    <h1 id="cancel-booking-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Request Booking Cancellation</h1>

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif
    @if ($previewError)
        <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $previewError }} Configure an applicable airline policy before submitting the request.</div>
    @endif

    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-bold text-[#18315d]">Booking Details</h2>
        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-500">Reference</dt><dd class="mt-1 font-semibold text-slate-800">{{ $booking->pnr ?: $booking->booking_reference }}</dd></div>
            <div><dt class="text-slate-500">Status</dt><dd class="mt-1 font-semibold text-slate-800">{{ $booking->status?->label ?: $booking->status?->value ?: 'Unknown' }}</dd></div>
            <div><dt class="text-slate-500">Passenger count</dt><dd class="mt-1 font-semibold text-slate-800">{{ $booking->passengers->count() }}</dd></div>
            <div><dt class="text-slate-500">Flight</dt><dd class="mt-1 font-semibold text-slate-800">{{ $booking->flight?->flight_number ?: 'Multiple flights' }} · {{ $booking->flight?->departure_datetime?->format('M d, Y H:i') ?: '—' }}</dd></div>
        </dl>
    </article>

    @if ($booking->status?->key !== 'confirmed')
        <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Only confirmed bookings can be submitted for cancellation review.</div>
    @else
        <form method="POST" action="{{ route('role.cancellations.store', ['booking' => $booking->pnr ?: $booking->booking_reference]) }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            @csrf
            <fieldset>
                <legend class="text-sm font-bold text-[#18315d]">Passengers</legend>
                <p class="mt-1 text-xs text-slate-500">Select the passengers affected. Other passengers and their tickets remain active.</p>
                <div class="mt-3 space-y-2">
                    @forelse ($booking->passengers as $passenger)
                        <label class="flex items-center gap-3 rounded-lg border border-slate-200 p-3 text-sm">
                            <input type="checkbox" name="passenger_ids[]" value="{{ $passenger->id }}" @checked(in_array((int) $passenger->id, old('passenger_ids', $passengerIds))) class="rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                            <span class="font-semibold text-slate-800">{{ trim($passenger->first_name.' '.$passenger->last_name) ?: 'Passenger '.$passenger->id }}</span>
                        </label>
                    @empty
                        <p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">No passenger records are attached to this booking.</p>
                    @endforelse
                </div>
                @error('passenger_ids')
                    <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                @enderror
            </fieldset>

            <label class="mt-5 block text-sm font-bold text-[#18315d]" for="source">Request source</label>
            <select id="source" name="source" required class="mt-2 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal">
                <option value="administrator" @selected(old('source', $source) === 'administrator')>Administrator-initiated</option>
                <option value="airline" @selected(old('source', $source) === 'airline')>Airline-initiated</option>
            </select>

            @if ($preview)
                <div class="mt-5 grid gap-3 rounded-lg border border-blue-100 bg-blue-50 p-4 text-sm sm:grid-cols-2">
                    <p><span class="text-slate-600">Policy cancellation fee:</span> <strong>{{ number_format($preview['cancellation_fee'] / 100, 2) }} {{ $booking->currency?->key ?: '' }}</strong></p>
                    <p><span class="text-slate-600">Estimated refundable amount:</span> <strong>{{ number_format($preview['refund_amount'] / 100, 2) }} {{ $booking->currency?->key ?: '' }}</strong></p>
                </div>
            @endif

            <label class="mt-5 block text-sm font-bold text-[#18315d]" for="reason">Cancellation reason</label>
            <textarea id="reason" name="reason" rows="4" maxlength="500" required class="mt-2 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Enter the cancellation reason">{{ old('reason') }}</textarea>
            @error('reason')
                <p class="mt-1 text-sm text-rose-700">{{ $message }}</p>
            @enderror
            <p class="mt-3 text-xs leading-5 text-slate-500">This submits a request for review. It does not immediately cancel the booking or initiate a refund.</p>
            <div class="mt-5 flex flex-wrap justify-end gap-3">
                <a href="{{ route('role.bookings.show', ['booking' => $booking->pnr ?: $booking->booking_reference]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to booking</a>
                <button type="submit" @disabled(!$preview || $passengerIds === []) class="inline-flex min-h-10 items-center justify-center rounded-lg bg-rose-600 px-5 text-sm font-semibold text-white hover:bg-rose-700 disabled:cursor-not-allowed disabled:opacity-50">Submit for review</button>
            </div>
        </form>
    @endif
</section>
@endsection
