@extends('layouts.admin-dashboard')

@section('title', 'Refund Management')

@section('content')
<section class="space-y-5" aria-labelledby="refunds-heading">
    @include('dashboard.payments.partials.feedback')
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.payments.index') }}" class="hover:text-blue-700">Payment Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Refunds</span>
    </nav>
    <header>
        <h1 id="refunds-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Refund Management</h1>
        <p class="mt-1 text-sm text-slate-500">Refunds are sent only to the original Stripe Payment Intent. A refund is completed only after Stripe confirms it.</p>
    </header>

    <form method="GET" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm md:grid-cols-6">
        <label class="md:col-span-2">
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Search</span>
            <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Refund, cancellation or booking reference" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm">
        </label>
        <label>
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</span>
            <select name="status" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm">
                <option value="">All statuses</option>
                @foreach (['pending-review' => 'Pending Review', 'pending' => 'Pending', 'processing' => 'Processing', 'completed' => 'Completed', 'failed' => 'Failed', 'cancelled' => 'Cancelled'] as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Airline</span>
            <select name="airline_id" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm">
                <option value="">All airlines</option>
                @foreach ($airlines as $airline)
                    <option value="{{ $airline->id }}" @selected((string) ($filters['airline_id'] ?? '') === (string) $airline->id)>{{ $airline->name }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">From</span>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm">
        </label>
        <label>
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">To</span>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm">
        </label>
        <div class="flex items-end gap-2 md:col-span-6">
            <button type="submit" class="inline-flex min-h-10 items-center rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white hover:bg-blue-800">Apply filters</button>
            <a href="{{ route('role.refunds.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-700">Clear</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Refund</th>
                        <th class="px-4 py-3">Cancellation / Booking</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Payment Intent</th>
                        <th class="px-4 py-3">Amount</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Requested</th>
                        <th class="px-4 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($refunds as $refund)
                        @php
                            $key = $refund->status?->key ?: 'unknown';
                            $badgeClass = match ($key) {
                                'completed' => 'bg-emerald-100 text-emerald-800',
                                'failed' => 'bg-rose-100 text-rose-800',
                                'processing' => 'bg-blue-100 text-blue-800',
                                'pending', 'pending-review' => 'bg-amber-100 text-amber-800',
                                'cancelled', 'rejected' => 'bg-slate-100 text-slate-700',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-mono font-semibold">REF{{ str_pad((string) $refund->id, 8, '0', STR_PAD_LEFT) }}</td>
                            <td class="px-4 py-3">
                                <div class="font-semibold">{{ $refund->bookingCancellation?->reference ?: '—' }}</div>
                                @php($bookingReference = $refund->payment?->booking?->pnr ?: $refund->payment?->booking?->booking_reference)
                                @if ($bookingReference)
                                    <a href="{{ route('role.bookings.show', ['booking' => $bookingReference]) }}" class="text-xs text-blue-700 hover:underline">{{ $bookingReference }}</a>
                                @else
                                    <div class="text-xs text-slate-500">—</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $refund->payment?->booking?->user?->name ?: $refund->payment?->booking?->contact_email ?: '—' }}</td>
                            <td class="max-w-[13rem] truncate px-4 py-3 font-mono text-xs text-slate-600">
                                @if ($refund->payment)
                                    <a href="{{ route('role.payments.show', ['payment' => $refund->payment->transaction_reference ?: $refund->payment->gateway_transaction_id ?: $refund->payment->getKey()]) }}" class="hover:text-blue-700 hover:underline">
                                        {{ $refund->payment->gateway_transaction_id ?: $refund->payment->transaction_reference ?: 'Payment details' }}
                                    </a>
                                @else
                                    Unavailable
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold">{{ $refund->amount === null ? 'Awaiting approval' : number_format((float) $refund->amount, 2).' '.($refund->payment?->currency?->key ?: '') }}</td>
                            <td class="whitespace-nowrap px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $badgeClass }}">{{ $refund->status?->label ?: 'Unknown' }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $refund->requested_at?->format('M d, Y H:i') ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <a href="{{ route('role.refunds.show', ['refund' => $refund->id]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="View refund" title="View refund">
                                    <x-icon name="eye" class="h-4 w-4" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">No refunds match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $refunds->links() }}</div>
    </div>
</section>
@endsection
