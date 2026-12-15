@extends('layouts.admin-dashboard')

@section('title', 'Search & Filter Payments')

@section('content')
<section class="space-y-5" aria-labelledby="payment-search-heading">
    @include('dashboard.payments.partials.navigation')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.payments.index') }}" class="hover:text-blue-700">Payment Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Search &amp; Filter</span>
    </nav>

    <header>
        <h1 id="payment-search-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="search" class="h-6 w-6 text-blue-600" />Search &amp; Filter Payments</h1>
        <p class="mt-1 text-sm text-slate-500">Find transactions by payment ID, customer, method, status, and date range.</p>
    </header>

    <form method="GET" action="{{ route('role.payments.search') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-3">
        <label class="text-xs font-semibold text-slate-600">Payment ID
            <input name="payment_id" value="{{ $filters['payment_id'] ?? '' }}" placeholder="Enter payment ID..." class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-xs font-semibold text-slate-600">Customer Name
            <input name="customer" value="{{ $filters['customer'] ?? '' }}" placeholder="Enter customer name..." class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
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
        <label class="text-xs font-semibold text-slate-600">Date From
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-xs font-semibold text-slate-600">Date To
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-3">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
            <a href="{{ route('role.payments.search') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    @if ($searched)
        <div>
            <h2 class="font-bold text-[#18315d]">Search Results ({{ $payments->total() }} found)</h2>
            <p class="mt-1 text-xs text-slate-500">Select a transaction to review its payment and booking information.</p>
        </div>
        @include('dashboard.payments.partials.table', ['payments' => $payments])
    @endif
</section>
@endsection
