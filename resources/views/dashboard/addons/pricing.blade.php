@extends('layouts.admin-dashboard')

@section('title', 'Add-on Pricing')

@section('content')
<section class="space-y-5" aria-labelledby="addon-pricing-heading">
    @include('dashboard.addons.partials.navigation')

    <header>
        <h1 id="addon-pricing-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Airline Pricing</h1>
        <p class="mt-1 text-sm text-slate-500">Set service prices per airline and effective date.</p>
    </header>

    <form method="POST" action="{{ route('role.addons.pricing.store') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-6">
        @csrf
        <label class="text-sm font-semibold text-slate-700 xl:col-span-2">Add-on <span class="text-rose-600">*</span>
            <select name="add_on_id" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach ($addons as $addon)
                    <option value="{{ $addon['id'] }}" @selected((string) old('add_on_id') === (string) $addon['id'])>{{ $addon['name'] }} ({{ $addon['currency'] }})</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-slate-700 xl:col-span-2">Airline <span class="text-rose-600">*</span>
            <select name="airline_id" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach ($airlines as $airline)
                    <option value="{{ $airline->id }}" @selected((string) old('airline_id') === (string) $airline->id)>{{ $airline->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-slate-700">Price in add-on currency <span class="text-rose-600">*</span>
            <input type="number" name="price" value="{{ old('price') }}" required min="0" max="999999" step="0.01" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="0.00">
        </label>
        <label class="text-sm font-semibold text-slate-700">Status <span class="text-rose-600">*</span>
            <select name="status_id" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach ($statuses as $status)
                    <option value="{{ $status->id }}" @selected((string) old('status_id', $status->key === 'active' ? $status->id : '') === (string) $status->id)>{{ $status->value }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-slate-700">Effective From <span class="text-rose-600">*</span>
            <input type="date" name="effective_from" value="{{ old('effective_from', now()->toDateString()) }}" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-sm font-semibold text-slate-700">Effective To
            <input type="date" name="effective_to" value="{{ old('effective_to') }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <div class="flex items-end justify-end sm:col-span-2 xl:col-span-6">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="plus" class="h-4 w-4" />Add Price Rule</button>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[800px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Add-on</th><th class="px-4 py-3">Airline</th><th class="px-4 py-3">Price</th><th class="px-4 py-3">Effective From</th><th class="px-4 py-3">Effective To</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($priceRules as $rule)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 font-semibold text-[#18315d]">{{ $addons[$rule['addon_id']]['name'] ?? 'Deleted add-on' }}</td>
                            <td class="px-4 py-3.5">{{ $rule['airline'] }}</td>
                            <td class="px-4 py-3.5 font-semibold">{{ $addons[$rule['addon_id']]['currency'] ?? '' }} {{ number_format($rule['price'], 2) }}</td>
                            <td class="px-4 py-3.5">{{ $rule['effective_from'] }}</td>
                            <td class="px-4 py-3.5">{{ $rule['effective_to'] ?: 'No end date' }}</td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => strtolower($rule['status']) === 'active',
                                    'bg-rose-100 text-rose-800' => strtolower($rule['status']) === 'inactive',
                                ])>{{ $rule['status'] }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <form method="POST" action="{{ route('role.addons.pricing.destroy', ['rule' => $rule['id']]) }}" class="flex justify-end" onsubmit="return confirm('Delete this airline price rule?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-rose-50 text-rose-700 hover:bg-rose-100" aria-label="Delete price rule"><x-icon name="trash-2" class="h-4 w-4" /></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500">No airline price rules have been added.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500">{{ count($priceRules) }} price rules</footer>
    </div>
</section>
@endsection
