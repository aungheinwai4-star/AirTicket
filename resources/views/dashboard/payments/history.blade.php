@extends('layouts.admin-dashboard')

@section('title', 'Payment History')

@section('content')
<section class="space-y-5" aria-labelledby="payment-history-heading">
    @include('dashboard.payments.partials.feedback')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.payments.index') }}" class="hover:text-blue-700">Payment Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Payment History</span>
    </nav>

    <header>
        <h1 id="payment-history-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Payment History</h1>
        <p class="mt-1 text-sm text-slate-500">Review payment transactions by status and date.</p>
    </header>

    <form method="GET" action="{{ route('role.payments.history') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[200px_1fr_1fr_auto_auto]">
        <label class="text-xs font-semibold text-slate-600">Status
            <select name="status" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Date From
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-xs font-semibold text-slate-600">Date To
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <a href="{{ route('role.payments.history') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
        <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
    </form>

    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 class="font-bold text-[#18315d]">Recent Transactions</h2>
            <p class="mt-1 text-xs text-slate-500">Showing payment records matching your selected filters.</p>
        </div>
        <a href="{{ route('role.payments.export', request()->query()) }}" class="inline-flex min-h-9 items-center gap-2 text-sm font-semibold text-blue-700 hover:text-blue-800"><x-icon name="download" class="h-4 w-4" />Export History</a>
    </div>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Payment ID</th><th class="px-4 py-3">Action</th><th class="px-4 py-3">Old Status</th><th class="px-4 py-3">New Status</th><th class="px-4 py-3">Admin</th><th class="px-4 py-3">Date / Time</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($history as $record)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-[#18315d]">
                                <a href="{{ route('role.payments.show', ['payment' => $record['payment_id']]) }}" class="rounded-sm hover:text-blue-700 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                    {{ $record['payment_id'] }}
                                </a>
                            </td>
                            <td class="px-4 py-3.5">{{ $record['remarks'] !== '' ? 'Verification updated' : 'Status updated' }}</td>
                            <td class="px-4 py-3.5">{{ $record['previous_status'] }}</td>
                            <td class="px-4 py-3.5">{{ $record['status'] }}</td>
                            <td class="px-4 py-3.5">{{ $record['user'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ \Illuminate\Support\Carbon::parse($record['date'])->format('M d, Y · h:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">No payment history records match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
