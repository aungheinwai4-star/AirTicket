@extends('layouts.admin-dashboard')

@section('title', 'Verify Payment')

@section('content')
<section class="space-y-5" aria-labelledby="payment-verify-heading">
    @include('dashboard.payments.partials.feedback')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.payments.index') }}" class="hover:text-blue-700">Payment Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Verify Payment</span>
    </nav>

    <header>
        <h1 id="payment-verify-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Verify Payment</h1>
        <p class="mt-1 text-sm text-slate-500">Check the payment details before confirming or rejecting the transaction.</p>
    </header>

    <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-800">
        <p class="font-semibold">Please check the payment details before verifying.</p>
        <p class="mt-1 text-xs">Confirm the payment ID, amount, and booking information are correct.</p>
    </div>

    <form method="POST" action="{{ route('role.payments.verify.update') }}" class="grid items-start gap-5 lg:grid-cols-[1.1fr_0.9fr]">
        @csrf
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs font-medium text-slate-500">Payment ID</p>
                    <p class="mt-1 font-semibold text-[#18315d]">
                        @if ($payment)
                            <a href="{{ route('role.payments.show', ['payment' => $payment['payment_id']]) }}" class="hover:text-blue-700 hover:underline">{{ $payment['payment_id'] }}</a>
                        @else
                            {{ $paymentId ?: 'Enter a payment ID' }}
                        @endif
                    </p>
                </div>
                <div><p class="text-xs font-medium text-slate-500">Amount</p><p class="mt-1 font-semibold text-slate-800">{{ $payment ? $payment['currency'].' '.number_format($payment['amount'], 2) : '—' }}</p></div>
                <div><p class="text-xs font-medium text-slate-500">Method</p><p class="mt-1 font-semibold text-slate-800">{{ $payment['method_details'] ?? '—' }}</p></div>
                <div><p class="text-xs font-medium text-slate-500">Date</p><p class="mt-1 font-semibold text-slate-800">{{ $payment ? \Illuminate\Support\Carbon::parse($payment['date'])->format('M d, Y').' · '.$payment['time'] : '—' }}</p></div>
            </div>
            @if ($paymentId !== '' && !$payment)
                <p role="status" class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">No payment was found for ID {{ $paymentId }}. Check the ID and try again.</p>
            @endif
            <label class="mt-5 block text-sm font-semibold text-slate-700">Payment ID <span class="text-rose-600">*</span>
                <input name="payment_id" value="{{ old('payment_id', $payment['payment_id'] ?? $paymentId) }}" required maxlength="100" placeholder="Enter payment ID..." class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal uppercase focus:border-blue-500 focus:ring-blue-500">
                @error('payment_id')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
            </label>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-[#18315d]">Verification Decision</h2>
            <fieldset class="mt-4 space-y-3">
                <legend class="sr-only">Choose verification result</legend>
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 p-3 hover:bg-emerald-50/50">
                    <input type="radio" name="decision" value="Completed" @checked(old('decision', 'Completed') === 'Completed') class="border-slate-300 text-emerald-600 focus:ring-emerald-500">
                    <span><span class="block text-sm font-semibold text-emerald-800">Completed</span><span class="mt-0.5 block text-xs text-slate-500">Payment is valid and confirmed.</span></span>
                </label>
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 p-3 hover:bg-rose-50/50">
                    <input type="radio" name="decision" value="Rejected" @checked(old('decision') === 'Rejected') class="border-slate-300 text-rose-600 focus:ring-rose-500">
                    <span><span class="block text-sm font-semibold text-rose-800">Reject</span><span class="mt-0.5 block text-xs text-slate-500">Payment could not be verified.</span></span>
                </label>
            </fieldset>
            @error('decision')<span class="mt-2 block text-xs text-rose-700">{{ $message }}</span>@enderror
            <label class="mt-4 block text-sm font-semibold text-slate-700">Remarks <span class="font-normal text-slate-400">(Optional)</span>
                <textarea name="remarks" rows="3" maxlength="500" placeholder="Add a note about this verification..." class="mt-1.5 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">{{ old('remarks') }}</textarea>
            </label>
            <div class="mt-4 flex justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('role.payments.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />Confirm</button>
            </div>
        </article>
    </form>
</section>
@endsection
