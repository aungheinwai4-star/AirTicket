@extends('layouts.admin-dashboard')

@section('title', 'Manage Payment Status')

@section('content')
<section class="space-y-5" aria-labelledby="payment-status-heading">
    @include('dashboard.payments.partials.feedback')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.payments.index') }}" class="hover:text-blue-700">Payment Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Manage Payment Status</span>
    </nav>

    <header>
        <h1 id="payment-status-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Manage Payment Status</h1>
        <p class="mt-1 text-sm text-slate-500">Update one or more transaction statuses, then save your changes.</p>
    </header>

    <form method="POST" action="{{ route('role.payments.status.update') }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @csrf
        @method('PUT')
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Payment ID</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Current Status</th><th class="px-4 py-3">Set Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($payments as $payment)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-[#18315d]">
                                <a href="{{ route('role.payments.show', ['payment' => $payment['payment_id']]) }}" class="rounded-sm hover:text-blue-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                    {{ $payment['payment_id'] }}
                                </a>
                            </td>
                            <td class="px-4 py-3.5">{{ $payment['customer'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-semibold">{{ $payment['currency'] }} {{ number_format($payment['amount'], 2) }}</td>
                            <td class="px-4 py-3.5">{{ $payment['status'] }}</td>
                            <td class="px-4 py-3.5">
                                <label class="sr-only" for="payment-status-{{ $payment['payment_id'] }}">Status for {{ $payment['payment_id'] }}</label>
                                <select id="payment-status-{{ $payment['payment_id'] }}" name="statuses[{{ $payment['payment_id'] }}]" class="min-h-9 rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                                    @foreach ($statuses as $status)
                                        <option value="{{ $status }}" @selected(old('statuses.'.$payment['payment_id'], $payment['status']) === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($payments->hasPages())
            <footer class="flex justify-end border-t border-slate-100 px-4 py-3">
                {{ $payments->links() }}
            </footer>
        @endif
        <footer class="flex justify-end border-t border-slate-100 px-4 py-3">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />Save Status Changes</button>
        </footer>
    </form>
</section>
@endsection
