@extends('layouts.admin-dashboard')

@section('title', 'Fare Discounts')

@section('content')
<section class="space-y-5" aria-labelledby="fare-discounts-heading">
    @include('dashboard.fares.partials.navigation')

    <header>
        <h1 id="fare-discounts-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Discounts Management</h1>
        <p class="mt-1 text-sm text-slate-500">Create promotional offers and manage their validity and availability.</p>
    </header>

    <form method="POST" action="{{ route('role.fares.discounts.store') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-7">
        @csrf
        <label class="text-sm font-semibold text-slate-700 xl:col-span-2">Discount Name <span class="text-rose-600">*</span>
            <input name="name" value="{{ old('name') }}" required maxlength="100" placeholder="e.g. Early Bird Offer" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-sm font-semibold text-slate-700">Discount Type <span class="text-rose-600">*</span>
            <select name="type" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach (['Percentage', 'Fixed Amount'] as $type)<option value="{{ $type }}" @selected(old('type', 'Percentage') === $type)>{{ $type }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-slate-700">Value <span class="text-rose-600">*</span>
            <input type="number" name="value" value="{{ old('value') }}" min="0" max="999999" step="0.01" required placeholder="0" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-sm font-semibold text-slate-700">Applies To <span class="text-rose-600">*</span>
            <select name="applies_to" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach (['All Routes', 'Selected Routes'] as $option)<option value="{{ $option }}" @selected(old('applies_to', 'All Routes') === $option)>{{ $option }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-slate-700">Valid Until
            <input type="date" name="valid_until" value="{{ old('valid_until') }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-sm font-semibold text-slate-700">Status <span class="text-rose-600">*</span>
            <select name="status" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach (['Active', 'Inactive'] as $status)<option value="{{ $status }}" @selected(old('status', 'Active') === $status)>{{ $status }}</option>@endforeach
            </select>
        </label>
        <div class="flex items-end justify-end sm:col-span-2 xl:col-span-7">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="plus" class="h-4 w-4" />Add Discount</button>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Discount</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Value</th><th class="px-4 py-3">Applies To</th><th class="px-4 py-3">Valid Until</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($discounts as $discount)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 font-semibold text-[#18315d]">{{ $discount['name'] }}</td>
                            <td class="px-4 py-3.5">{{ $discount['type'] }}</td>
                            <td class="px-4 py-3.5 font-semibold">{{ $discount['type'] === 'Percentage' ? number_format($discount['value'], 2).'%' : '$'.number_format($discount['value'], 2) }}</td>
                            <td class="px-4 py-3.5">{{ $discount['applies_to'] }}</td>
                            <td class="px-4 py-3.5">{{ $discount['valid_until'] ?: 'No expiry' }}</td>
                            <td class="px-4 py-3.5"><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $discount['status'] === 'Active', 'bg-slate-100 text-slate-700' => $discount['status'] === 'Inactive'])>{{ $discount['status'] }}</span></td>
                            <td class="px-4 py-3.5">
                                <form method="POST" action="{{ route('role.fares.discounts.destroy', ['discount' => $discount['id']]) }}" class="flex justify-end" onsubmit="return confirm('Delete this discount?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-md text-rose-600 hover:bg-rose-50" aria-label="Delete discount"><x-icon name="trash-2" class="h-4 w-4" /></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-sm text-slate-500">No discounts have been configured yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500">{{ count($discounts) }} {{ \Illuminate\Support\Str::plural('discount', count($discounts)) }}</footer>
    </div>
</section>
@endsection
