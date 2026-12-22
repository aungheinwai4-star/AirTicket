@extends('layouts.admin-dashboard')

@section('title', 'Add-ons List')

@section('content')
<section class="space-y-5" aria-labelledby="addons-list-heading">
    @include('dashboard.addons.partials.navigation')

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="addons-list-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Add-ons List</h1>
            <p class="mt-1 text-sm text-slate-500">Search, view, edit, or remove optional services.</p>
        </div>
        <a href="{{ route('role.addons.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
            <x-icon name="plus" class="h-4 w-4" />Add Add-on
        </a>
    </header>

    <form method="GET" action="{{ route('role.addons.index') }}" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-[minmax(180px,1fr)_180px_160px_auto]">
        <label class="sr-only" for="addon-search">Search add-ons</label>
        <input id="addon-search" name="search" value="{{ $filters['search'] ?? '' }}" class="min-h-10 rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Search add-ons...">
        <label class="sr-only" for="addon-type">Filter by type</label>
        <select id="addon-type" name="type" class="min-h-10 rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">All types</option>
            @foreach ($types->filter(fn ($type) =>
                in_array(\Illuminate\Support\Str::slug($type->label ?? ''), ['meal-selection', 'extra-baggage'], true)
                || in_array(\Illuminate\Support\Str::slug($type->value), ['meal', 'extra-baggage'], true)
            ) as $type)
                <option value="{{ $type->id }}" @selected((string) ($filters['type'] ?? '') === (string) $type->id)>{{ $type->label ?: $type->value }}</option>
            @endforeach
        </select>
        <label class="sr-only" for="addon-status">Filter by status</label>
        <select id="addon-status" name="status" class="min-h-10 rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}" @selected((string) ($filters['status'] ?? '') === (string) $status->id)>{{ $status->value }}</option>
            @endforeach
        </select>
        <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">
            <x-icon name="search" class="h-4 w-4" />Search
        </button>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">Add-on</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Price</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($addons as $addon)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $addons->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3.5">
                                <span class="flex items-center gap-3">
                                    @if ($addon['image'])
                                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('local')->temporaryUrl($addon['image'], now()->addHours(2)) }}" alt="" class="h-9 w-9 rounded-md object-cover">
                                    @else
                                        <span class="flex h-9 w-9 items-center justify-center rounded-md bg-blue-50 text-blue-700"><x-icon name="package-plus" class="h-5 w-5" /></span>
                                    @endif
                                    <span class="font-semibold text-[#18315d]">{{ $addon['name'] }}</span>
                                </span>
                            </td>
                            <td class="px-4 py-3.5">{{ $addon['type'] }}</td>
                            <td class="px-4 py-3.5 font-medium">{{ $addon['currency'] }} {{ number_format($addon['price'], 2) }}</td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $addon['status'] === 'Active',
                                    'bg-rose-100 text-rose-800' => $addon['status'] === 'Inactive',
                                ])>{{ $addon['status'] }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex justify-end gap-1.5">
                                    <a href="{{ route('role.addons.show', ['addon' => $addon['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="View {{ $addon['name'] }}" title="View details">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                    <a href="{{ route('role.addons.edit', ['addon' => $addon['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="Edit {{ $addon['name'] }}" title="Edit add-on"><x-icon name="pencil" class="h-4 w-4" /></a>
                                    <a href="{{ route('role.addons.delete.confirm', ['addon' => $addon['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-rose-50 text-rose-700 hover:bg-rose-100" aria-label="Delete {{ $addon['name'] }}" title="Delete add-on"><x-icon name="trash-2" class="h-4 w-4" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">No add-ons match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="flex items-center justify-between border-t border-slate-100 px-4 py-3 text-xs text-slate-500"><span>Showing {{ $addons->firstItem() ?? 0 }}–{{ $addons->lastItem() ?? 0 }} of {{ $addons->total() }} add-ons</span>{{ $addons->links() }}</footer>
    </div>
</section>
@endsection
