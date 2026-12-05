@extends('layouts.admin-dashboard')

@section('title', $advanced ? 'Search & Filter Customers' : 'Customer List')

@section('content')
<section class="space-y-5" aria-labelledby="customers-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Customer Management</span>
        @if ($advanced)<span class="mx-1.5">›</span><span class="text-slate-700">Search &amp; Filter Customers</span>@endif
    </nav>

    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="customers-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
                <x-icon name="users-round" class="h-6 w-6 text-blue-600" />{{ $advanced ? 'Search & Filter Customers' : 'Customer List' }}
            </h1>
            <p class="mt-1 text-sm text-slate-500">Review customer profiles and account information.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if (!$advanced)
                <a href="{{ route('role.passengers.search') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50"><x-icon name="search" class="h-4 w-4" />Search &amp; Filter</a>
            @endif
            <a href="{{ route('role.passengers.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-blue-700"><x-icon name="plus" class="h-4 w-4" />Add Customer</a>
        </div>
    </header>

    <form method="GET" action="{{ $advanced ? route('role.passengers.search') : route('role.passengers.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
        @if ($advanced)
            <label class="text-xs font-semibold text-slate-600">Customer Name
                <input name="name" value="{{ $filters['name'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Enter name...">
            </label>
            <label class="text-xs font-semibold text-slate-600">Email
                <input type="text" name="email" value="{{ $filters['email'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Enter email...">
            </label>
            <label class="text-xs font-semibold text-slate-600">Country
                <select name="nationality" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Countries</option>
                    @foreach ($nationalities as $nationality)
                        <option value="{{ $nationality }}" @selected(($filters['nationality'] ?? '') === $nationality)>{{ $nationality }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-semibold text-slate-600">Status
                <select name="status" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Status</option>
                    @foreach (['Active', 'Suspended'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-semibold text-slate-600">Registration Date
                <input type="date" name="registered" value="{{ $filters['registered'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
            <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-3">
                <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
                <a href="{{ route('role.passengers.search') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        @else
            <label class="relative block sm:col-span-2">
                <span class="sr-only">Search by customer name or email</span>
                <x-icon name="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input name="search" value="{{ $filters['search'] ?? '' }}" class="min-h-10 w-full rounded-lg border-slate-200 pl-9 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Search by name, email...">
            </label>
            <label class="text-xs font-semibold text-slate-600">Status
                <select name="status" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Status</option>
                    @foreach (['Active', 'Suspended'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-semibold text-slate-600">Sort by
                <select name="sort" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                    <option value="name" @selected(($filters['sort'] ?? 'name') === 'name')>Name</option>
                    <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest</option>
                    <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Oldest</option>
                </select>
            </label>
            <div class="flex items-end">
                <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
            </div>
        @endif
    </form>

    @if ($advanced)
        <h2 class="text-sm font-bold text-[#18315d]">Search Results ({{ $passengers->count() }} found)</h2>
    @endif
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[790px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">Customer Name</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Country</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($passengers as $passenger)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-[#18315d]">{{ $passenger['name'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $passenger['email'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $passenger['nationality'] }}</td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $passenger['status'] === 'Active',
                                    'bg-rose-100 text-rose-800' => $passenger['status'] === 'Suspended',
                                ])>{{ $passenger['status'] }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('role.passengers.show', ['passenger' => $passenger['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="View {{ $passenger['name'] }}" title="View details">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    <a href="{{ route('role.passengers.edit', ['passenger' => $passenger['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="Edit {{ $passenger['name'] }}" title="Edit customer">
                                        <x-icon name="pencil" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">No customers match these filters. Try changing your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-3 text-xs text-slate-500">
            <span>Showing {{ $passengers->count() }} of {{ $passengers->count() }} demo customers</span>
            <span class="rounded-full bg-amber-50 px-2.5 py-1 font-medium text-amber-800">Demo customer data</span>
        </footer>
    </div>
</section>
@endsection
