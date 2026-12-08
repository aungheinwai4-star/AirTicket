@extends('layouts.admin-dashboard')

@section('title', 'Payment Records')
@section('description', 'Manage database-backed booking payments.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Payment Records</h2>
            <p class="mt-1 text-sm text-slate-500">Database-backed transactions and booking balances.</p>
        </div>
        @can('create', \App\Models\Payment::class)
            <a class="btn-primary" href="{{ route('role.payment-records.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Create payment
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <form method="GET" action="{{ route('role.payment-records.index') }}" class="surface-card grid gap-3 p-4 sm:grid-cols-4">
        <div class="sm:col-span-2">
            <label for="search" class="sr-only">Search payments</label>
            <input id="search" name="search" type="search" value="{{ request('search') }}" class="input-control" placeholder="Search reference, booking, gateway, or customer">
        </div>
        <div>
            <label for="booking_id" class="sr-only">Booking</label>
            <select id="booking_id" name="booking_id" class="input-control">
                <option value="">All bookings</option>
                @foreach ($bookings as $booking)
                    <option value="{{ $booking->id }}" @selected((string) request('booking_id') === (string) $booking->id)>
                        {{ $booking->booking_reference }} — {{ $booking->user?->name ?: $booking->user?->email }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="payment_status_id" class="sr-only">Payment status</label>
            <select id="payment_status_id" name="payment_status_id" class="input-control">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->id }}" @selected((string) request('payment_status_id') === (string) $status->id)>
                        {{ $status->label ?: $status->value }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2 sm:col-span-4">
            <button type="submit" class="btn-primary">Filter payments</button>
            <a href="{{ route('role.payment-records.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($payments->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[62rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium">Transaction / booking</th>
                            <th class="px-5 py-3.5 font-medium">Customer</th>
                            <th class="px-5 py-3.5 font-medium">Method</th>
                            <th class="px-5 py-3.5 font-medium">Status</th>
                            <th class="px-5 py-3.5 font-medium">Amount</th>
                            <th class="px-5 py-3.5 font-medium">Paid at</th>
                            <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($payments as $payment)
                            @php
                                $statusKey = $payment->paymentStatus?->key;
                                $isSettled = in_array($statusKey, ['paid', 'refunded'], true);
                            @endphp
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <a class="font-mono text-sm font-semibold text-blue-700 hover:underline"
                                       href="{{ route('role.payment-records.show', ['id' => $payment->id]) }}">
                                        {{ $payment->transaction_reference ?: 'Payment #' . $payment->id }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Booking {{ $payment->booking?->booking_reference ?: '—' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $payment->booking?->user?->name ?: $payment->booking?->user?->email ?: '—' }}
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $payment->paymentMethod?->label ?: $payment->paymentMethod?->value ?: '—' }}
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $payment->paymentStatus?->label ?: $payment->paymentStatus?->value ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900">
                                    {{ $payment->currency?->value }} {{ number_format((float) $payment->amount, 2) }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                    {{ $payment->paid_at?->format('Y-m-d H:i') ?: '—' }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a class="icon-button"
                                           href="{{ route('role.payment-records.show', ['id' => $payment->id]) }}"
                                           aria-label="View payment {{ $payment->transaction_reference ?: $payment->id }}">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('update', $payment)
                                            @if ($statusKey !== 'refunded')
                                                <x-crud.edit-button
                                                    :href="route('role.payment-records.edit', ['id' => $payment->id])"
                                                    label="Edit payment"
                                                />
                                            @endif
                                        @endcan
                                        @can('delete', $payment)
                                            @unless ($isSettled)
                                                <x-crud.delete-button
                                                    :action="route('role.payment-records.destroy', ['id' => $payment->id])"
                                                    title="Delete payment?"
                                                    :message="'Delete payment record #' . $payment->id . '? Settled or refunded payments cannot be deleted.'"
                                                    :aria-label="'Delete payment ' . $payment->id"
                                                />
                                            @endunless
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($payments->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $payments->links() }}
                </div>
            @endif
        @else
            <x-crud.empty-state
                icon="credit-card"
                title="No payment records found"
                description="Create a database-backed payment or adjust your filters."
            >
                @can('create', \App\Models\Payment::class)
                    <a class="btn-primary" href="{{ route('role.payment-records.create') }}">
                        <x-icon name="plus" class="h-4 w-4" /> Create payment
                    </a>
                @endcan
            </x-crud.empty-state>
        @endif
    </div>
</section>
@endsection
