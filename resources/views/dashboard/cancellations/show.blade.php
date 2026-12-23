@extends('layouts.admin-dashboard')

@section('title', 'Cancellation Details')

@section('content')
@php
    $booking = $cancellation->booking;
    $statusKey = $cancellation->status?->key;
    $currency = $booking->currency?->key ?: $booking->currency?->value ?: '—';
@endphp
<section class="space-y-5" aria-labelledby="cancellation-details-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.cancellations.index') }}" class="hover:text-blue-700">Cancellation Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Details</span>
    </nav>

    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <header class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 id="cancellation-details-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Cancellation Details</h1>
            <p class="mt-1 font-mono text-sm text-slate-500">{{ $cancellation->reference ?: 'CAN'.$cancellation->id }}</p>
        </div>
        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">{{ $cancellation->status?->label ?: 'Legacy record' }}</span>
    </header>

    <div class="grid gap-4 lg:grid-cols-2">
        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="font-bold text-[#18315d]">Booking and Request</h2>
            <dl class="mt-4 grid min-w-0 gap-2.5 text-sm sm:grid-cols-2">
                <div class="min-w-0 rounded-lg bg-slate-50 px-3 py-2.5 ring-1 ring-slate-100"><dt class="text-xs text-slate-500">Booking reference</dt><dd class="mt-1 break-all font-mono text-xs font-semibold leading-5 text-slate-900">{{ $booking->pnr ?: $booking->booking_reference }}</dd></div>
                <div class="min-w-0 rounded-lg bg-slate-50 px-3 py-2.5 ring-1 ring-slate-100"><dt class="text-xs text-slate-500">Customer</dt><dd class="mt-1 break-words font-semibold leading-5 text-slate-900">{{ $booking->user?->name ?: $booking->contact_email ?: '—' }}</dd></div>
                <div class="min-w-0 rounded-lg bg-slate-50 px-3 py-2.5 ring-1 ring-slate-100"><dt class="text-xs text-slate-500">Requested by</dt><dd class="mt-1 break-words font-semibold leading-5 text-slate-900">{{ $cancellation->cancelledBy?->name ?: $cancellation->cancelledBy?->email ?: '—' }}</dd></div>
                <div class="min-w-0 rounded-lg bg-slate-50 px-3 py-2.5 ring-1 ring-slate-100"><dt class="text-xs text-slate-500">Source</dt><dd class="mt-1 break-words font-semibold leading-5 text-slate-900">{{ ucfirst($cancellation->source ?: 'customer') }}</dd></div>
                <div class="min-w-0 rounded-lg bg-slate-50 px-3 py-2.5 ring-1 ring-slate-100"><dt class="text-xs text-slate-500">Requested</dt><dd class="mt-1 break-words font-semibold leading-5 text-slate-900">{{ $cancellation->requested_at?->format('M d, Y H:i') ?: '—' }}</dd></div>
                <div class="min-w-0 rounded-lg bg-slate-50 px-3 py-2.5 ring-1 ring-slate-100 sm:col-span-2"><dt class="text-xs text-slate-500">Customer reason</dt><dd class="mt-1 whitespace-pre-wrap break-words font-medium leading-5 text-slate-900">{{ $cancellation->reason }}</dd></div>
                @if ($cancellation->rejection_reason)
                    <div class="min-w-0 rounded-lg border border-rose-100 bg-rose-50/70 px-3 py-2.5 sm:col-span-2"><dt class="text-xs text-rose-700">Administrative rejection reason</dt><dd class="mt-1 whitespace-pre-wrap break-words font-medium leading-5 text-rose-800">{{ $cancellation->rejection_reason }}</dd></div>
                @endif
            </dl>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
            <h2 class="font-bold text-[#18315d]">Cancellation Calculation</h2>
            <dl class="mt-4 space-y-2.5 text-sm">
                <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2.5"><dt class="text-slate-500">Currency</dt><dd class="min-w-0 break-words text-right font-semibold text-slate-900">{{ $currency }}</dd></div>
                <div class="flex items-center justify-between gap-3 rounded-lg bg-slate-50 px-3 py-2.5"><dt class="text-slate-500">Cancellation fee</dt><dd class="min-w-0 break-words text-right font-semibold tabular-nums text-slate-900">{{ number_format((float) $cancellation->cancellation_fee, 2) }} {{ $currency }}</dd></div>
                <div class="flex items-center justify-between gap-3 rounded-lg border border-emerald-100 bg-emerald-50/70 px-3 py-2.5"><dt class="text-slate-600">Estimated refundable amount</dt><dd class="min-w-0 break-words text-right font-bold tabular-nums text-emerald-700">{{ number_format((float) $cancellation->refund_amount, 2) }} {{ $currency }}</dd></div>
                <div class="border-t border-slate-100 pt-3">
                    <p class="font-semibold text-slate-700">Passenger allocation</p>
                    <ul class="mt-2 space-y-1.5">
                        @foreach ($cancellation->passengers as $item)
                            <li class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 rounded-lg bg-slate-50 px-3 py-2">
                                <span class="min-w-0 break-words">{{ trim(($item->passenger?->first_name ?? '').' '.($item->passenger?->last_name ?? '')) ?: 'Passenger '.$item->booking_passenger_id }}</span>
                                <span class="min-w-0 break-words text-right tabular-nums">{{ number_format((float) $item->refund_amount, 2) }} {{ $currency }} refund</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </dl>
        </article>
    </div>

    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-bold text-[#18315d]">Affected Passengers, Tickets, and Flights</h2>
        <div class="mt-4 space-y-4">
            @foreach ($cancellation->passengers as $item)
                <div class="rounded-lg border border-slate-100 p-4">
                    <h3 class="font-semibold text-slate-900">{{ trim(($item->passenger?->first_name ?? '').' '.($item->passenger?->last_name ?? '')) ?: 'Passenger '.$item->booking_passenger_id }}</h3>
                    <p class="mt-1 text-xs text-slate-500">Passenger ID {{ $item->booking_passenger_id }} · {{ $item->cancelled_at ? 'Cancelled '.$item->cancelled_at->format('M d, Y H:i') : 'Not yet cancelled' }}</p>
                    <div class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                        @forelse ($item->passenger?->bookingSeats ?? [] as $seat)
                            <p class="text-slate-700">
                                {{ $seat->flightSeat?->flight?->flight_number ?: 'Flight' }}
                                · Seat {{ $seat->flightSeat?->aircraftSeat?->seat_number ?: '—' }}
                                · Ticket {{ $seat->ticket?->ticket_number ?: 'Not issued' }}
                                · {{ $seat->ticket?->ticketStatus?->label ?: '—' }}
                            </p>
                        @empty
                            <p class="text-slate-500">No active seat assignment is attached to this passenger.</p>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
        @if ($booking->legs->isNotEmpty())
            <div class="mt-5 border-t border-slate-100 pt-4">
                <h3 class="text-sm font-bold text-slate-700">Itinerary</h3>
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($booking->legs as $leg)
                        <li>{{ $leg->flight?->airline?->name ?: 'Airline' }} · {{ $leg->flight?->flight_number ?: '—' }} · {{ $leg->flight?->departure_datetime?->format('M d, Y H:i') ?: '—' }}</li>
                    @endforeach
                </ul>
            </div>
        @elseif ($booking->flight)
            <p class="mt-4 border-t border-slate-100 pt-4 text-sm">{{ $booking->flight->airline?->name ?: 'Airline' }} · {{ $booking->flight->flight_number }} · {{ $booking->flight->departure_datetime?->format('M d, Y H:i') }}</p>
        @endif
    </article>

    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-[#18315d]">Refund Records</h2>
            <a href="{{ route('role.refunds.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">Refund Management</a>
        </div>
        @forelse ($cancellation->refunds as $refund)
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-slate-50 p-3 text-sm">
                <span>Payment {{ $refund->payment?->transaction_reference ?: '#'.$refund->payment_id }} · {{ $refund->amount === null ? 'Awaiting approval' : number_format((float) $refund->amount, 2) }}</span>
                <span class="font-semibold">{{ $refund->status?->label ?: '—' }}</span>
                <a href="{{ route('role.refunds.show', ['refund' => $refund->id]) }}" class="font-semibold text-blue-700 hover:underline">View refund</a>
            </div>
        @empty
            <p class="mt-3 text-sm text-slate-500">No refund record is attached to this cancellation.</p>
        @endforelse
    </article>

    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="font-bold text-[#18315d]">Administrative History</h2>
        <ol class="mt-4 space-y-3">
            @forelse ($cancellation->auditLogs as $entry)
                <li class="border-l-2 border-blue-200 pl-3 text-sm">
                    <p class="font-semibold text-slate-800">{{ str_replace('.', ' ', $entry->action) }}</p>
                    <p class="text-xs text-slate-500">{{ $entry->user?->name ?: 'System / webhook' }} · {{ $entry->created_at?->format('M d, Y H:i:s') }}</p>
                </li>
            @empty
                <li class="text-sm text-slate-500">No administrative actions have been logged.</li>
            @endforelse
        </ol>
    </article>

    <div class="flex flex-wrap justify-end gap-3">
        @if ($statusKey === 'pending-review')
            <form method="POST" action="{{ route('role.cancellations.approve', ['cancellation' => $cancellation->id]) }}">
                @csrf
                <button
                    type="button"
                    aria-haspopup="dialog"
                    x-on:click="$dispatch('open-modal', 'approve-cancellation-request')"
                    class="min-h-10 rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white hover:bg-blue-800"
                >Approve request</button>
                <x-modal name="approve-cancellation-request" maxWidth="md" focusable>
                    <div role="dialog" aria-modal="true" aria-labelledby="approve-cancellation-title" aria-describedby="approve-cancellation-description" class="p-6">
                        <h2 id="approve-cancellation-title" class="text-lg font-semibold text-slate-900">Approve this cancellation request?</h2>
                        <p id="approve-cancellation-description" class="mt-2 text-sm leading-6 text-slate-600">This will approve the cancellation request for booking {{ $booking->pnr ?: $booking->booking_reference }}.</p>
                        <div class="mt-6 flex justify-end gap-2">
                            <x-secondary-button type="button" x-on:click="$dispatch('close-modal', 'approve-cancellation-request')">back</x-secondary-button>
                            <button type="submit" class="min-h-10 rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white hover:bg-blue-800"> Approve </button>
                        </div>
                    </div>
                </x-modal>
            </form>
            <form method="POST" action="{{ route('role.cancellations.reject', ['cancellation' => $cancellation->id]) }}" class="flex flex-col gap-3 rounded-xl border border-rose-100 bg-rose-50/50 p-3 sm:flex-row sm:items-end">
                @csrf
                <label for="rejection-reason" class="flex min-w-64 flex-1 flex-col gap-1.5 text-xs font-semibold text-slate-700">
                    Rejection reason
                    <input id="rejection-reason" name="reason" required maxlength="500" placeholder="Enter the reason for rejection" class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm font-normal text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-rose-400 focus:outline-none focus:ring-4 focus:ring-rose-100">
                </label>
                <button
                    type="button"
                    aria-haspopup="dialog"
                    x-on:click.prevent="$el.form.reportValidity() && $dispatch('open-modal', 'reject-cancellation-request')"
                    class="min-h-11 rounded-lg bg-rose-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700 focus:outline-none focus:ring-4 focus:ring-rose-200"
                >Reject request</button>
                <x-modal name="reject-cancellation-request" maxWidth="md" focusable>
                    <div role="dialog" aria-modal="true" aria-labelledby="reject-cancellation-title" aria-describedby="reject-cancellation-description" class="p-6">
                        <h2 id="reject-cancellation-title" class="text-lg font-semibold text-slate-900">Reject this cancellation request?</h2>
                        <p id="reject-cancellation-description" class="mt-2 text-sm leading-6 text-slate-600">The request will be rejected and any unprocessed refund for it will be cancelled.</p>
                        <div class="mt-6 flex justify-end gap-2">
                            <x-secondary-button type="button" x-on:click="$dispatch('close-modal', 'reject-cancellation-request')">Go back</x-secondary-button>
                            <button type="submit" class="min-h-10 rounded-lg bg-rose-600 px-5 text-sm font-semibold text-white hover:bg-rose-700">Confirm rejection</button>
                        </div>
                    </div>
                </x-modal>
            </form>
        @elseif ($statusKey === 'approved')
            <form method="POST" action="{{ route('role.cancellations.complete', ['cancellation' => $cancellation->id]) }}">
                @csrf
                <button
                    type="button"
                    aria-haspopup="dialog"
                    x-on:click="$dispatch('open-modal', 'complete-cancellation-request')"
                    class="min-h-10 rounded-lg bg-emerald-700 px-5 text-sm font-semibold text-white hover:bg-emerald-800"
                >Complete cancellation</button>
                <x-modal name="complete-cancellation-request" maxWidth="md" focusable>
                    <div role="dialog" aria-modal="true" aria-labelledby="complete-cancellation-title" aria-describedby="complete-cancellation-description" class="p-6">
                        <h2 id="complete-cancellation-title" class="text-lg font-semibold text-slate-900">Complete this cancellation?</h2>
                        <p id="complete-cancellation-description" class="mt-2 text-sm leading-6 text-slate-600">This will invalidate affected tickets, release seats, and queue refunds.</p>
                        <div class="mt-6 flex justify-end gap-2">
                            <x-secondary-button type="button" x-on:click="$dispatch('close-modal', 'complete-cancellation-request')">Go back</x-secondary-button>
                            <button type="submit" class="min-h-10 rounded-lg bg-emerald-700 px-5 text-sm font-semibold text-white hover:bg-emerald-800">Complete cancellation</button>
                        </div>
                    </div>
                </x-modal>
            </form>
        @endif
    </div>
</section>
@endsection
