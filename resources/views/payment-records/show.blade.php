@extends('layouts.admin-dashboard')

@section('title', 'Payment Details')
@section('description', 'Review the payment transaction and booking balance.')

@section('content')
@php
    $statusKey = $payment->paymentStatus?->key;
    $settled = in_array($statusKey, ['paid', 'refunded'], true);
@endphp

<section class="mx-auto max-w-4xl space-y-5">
    <x-crud.page-heading
        title="Payment details"
        description="Review the transaction, booking, and calculated outstanding balance."
        :back-url="route('role.payment-records.index')"
        back-label="Back to payment records"
    >
        @can('update', $payment)
            @if ($statusKey !== 'refunded')
                <x-crud.edit-button
                    :href="route('role.payment-records.edit', ['id' => $payment->id])"
                    label="Edit payment"
                    :show-label="true"
                    class="btn-secondary"
                />
            @endif
        @endcan
    </x-crud.page-heading>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="surface-card p-6">
        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Transaction reference</dt>
                <dd class="mt-1 font-mono text-sm font-semibold text-slate-900">{{ $payment->transaction_reference ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Payment status</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $payment->paymentStatus?->label ?: $payment->paymentStatus?->value ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Booking</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    <a class="text-blue-700 hover:underline" href="{{ route('role.booking-records.show', ['id' => $payment->booking_id]) }}">
                        {{ $payment->booking?->booking_reference ?: '—' }}
                    </a>
                </dd>
                <dd class="text-xs text-slate-500">{{ $payment->booking?->flight?->flight_number ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Customer</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $payment->booking?->user?->name ?: $payment->booking?->user?->email ?: '—' }}</dd>
                <dd class="text-xs text-slate-500">{{ $payment->booking?->user?->email }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Payment method</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $payment->paymentMethod?->label ?: $payment->paymentMethod?->value ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Amount</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-900">
                    {{ $payment->currency?->value }} {{ number_format((float) $payment->amount, 2) }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Booking total / balance due</dt>
                <dd class="mt-1 text-sm text-slate-800">
                    {{ $payment->booking?->currency?->value }} {{ number_format((float) $payment->booking?->total_amount, 2) }}
                    / {{ $payment->currency?->value }} {{ number_format((float) $payment->balance_due, 2) }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Paid at</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $payment->paid_at?->format('Y-m-d H:i') ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Gateway</dt>
                <dd class="mt-1 text-sm text-slate-800">{{ $payment->gateway_name ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Gateway transaction ID</dt>
                <dd class="mt-1 font-mono text-sm text-slate-800">{{ $payment->gateway_transaction_id ?: '—' }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wide text-slate-500">Failure reason</dt>
                <dd class="mt-1 whitespace-pre-wrap text-sm text-slate-800">{{ $payment->failure_reason ?: '—' }}</dd>
            </div>
        </dl>
    </div>

    @can('delete', $payment)
        @unless ($settled)
            <x-crud.delete-button
                :action="route('role.payment-records.destroy', ['id' => $payment->id])"
                title="Delete payment?"
                :message="'Delete payment record #' . $payment->id . '? Settled or refunded payments cannot be deleted.'"
                button-label="Delete payment"
                button-class="btn-secondary text-rose-600 hover:bg-rose-50"
                icon="trash-2"
            />
        @else
            <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Paid or refunded transactions are retained for financial history and cannot be deleted.
            </div>
        @endunless
    @endcan
</section>
@endsection
