@extends('layouts.admin-dashboard')

@section('title', 'Payment List')

@section('content')
<section class="admin-management-page space-y-4" aria-labelledby="payments-heading">
    @include('dashboard.payments.partials.feedback')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Payment Management</span>
        <span class="mx-1.5">›</span><span class="text-slate-700">Payment List</span>
    </nav>

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="payments-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
                <x-icon name="credit-card" class="h-6 w-6 text-blue-600" />Payment List
            </h1>
            <p class="mt-1 text-sm text-slate-500">Review payment transactions, check verification, and open payment details.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('payment-methods.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-violet-200 bg-violet-50 px-3 text-sm font-semibold text-violet-700 shadow-sm hover:border-violet-300 hover:bg-violet-100">
                <x-icon name="credit-card" class="h-4 w-4" />Payment Methods
            </a>
            <a href="{{ route('role.payments.verify') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 shadow-sm hover:border-blue-200 hover:bg-blue-50 hover:text-blue-800"><x-icon name="check" class="h-4 w-4" />Verify Payment</a>
            <a href="{{ route('role.payments.status') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 shadow-sm hover:border-blue-200 hover:bg-blue-50 hover:text-blue-800">Manage Status</a>
            <a href="{{ route('role.payments.history') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 shadow-sm hover:border-blue-200 hover:bg-blue-50 hover:text-blue-800"><x-icon name="clock-3" class="h-4 w-4" />Transaction History</a>
            <a href="{{ route('role.refunds.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 shadow-sm hover:border-blue-200 hover:bg-blue-50 hover:text-blue-800"><x-icon name="wallet" class="h-4 w-4" />Refunds</a>
            <a href="{{ route('role.payments.export', request()->query()) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50"><x-icon name="download" class="h-4 w-4" />Export Report</a>
        </div>
    </header>

    <form method="GET" action="{{ route('role.payments.index') }}" class="admin-filter-bar grid gap-3 sm:grid-cols-2 xl:grid-cols-[180px_170px_minmax(250px,1fr)_auto_auto]">
        <label class="text-xs font-semibold text-slate-600">Payment Method
            <select name="method" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Methods</option>
                @foreach ($methods as $method)
                    <option value="{{ $method->key }}" @selected(($filters['method'] ?? '') === $method->key)>{{ $method->label ?: $method->value }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Status
            <select name="status" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </label>
        <div class="grid grid-cols-2 gap-3">
            <label class="text-xs font-semibold text-slate-600">Date From
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="text-xs font-semibold text-slate-600">Date To
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
        </div>
        <a href="{{ route('role.payments.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
        <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
    </form>

    @include('dashboard.payments.partials.table', ['payments' => $payments])
</section>
@endsection
