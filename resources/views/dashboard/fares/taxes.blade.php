@extends('layouts.admin-dashboard')

@section('title', 'Tax & Fee Management')

@section('content')
<section class="space-y-5" aria-labelledby="fare-taxes-heading">
    @include('dashboard.fares.partials.navigation')

    <header>
        <h1 id="fare-taxes-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Tax & Fee Management</h1>
        <p class="mt-1 text-sm text-slate-500">Configure the taxes and service fees included in fare pricing.</p>
    </header>

    <form method="POST" action="{{ route('role.fares.taxes.store') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-5">
        @csrf
        <label class="text-sm font-semibold text-slate-700">Name <span class="text-rose-600">*</span>
            <input name="name" value="{{ old('name') }}" required maxlength="100" placeholder="e.g. Airport Tax" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-sm font-semibold text-slate-700">Type <span class="text-rose-600">*</span>
            <select name="type" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach (['Fixed Amount', 'Percentage'] as $type)<option value="{{ $type }}" @selected(old('type', 'Fixed Amount') === $type)>{{ $type }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-slate-700">Amount <span class="text-rose-600">*</span>
            <input type="number" name="amount" value="{{ old('amount') }}" min="0" max="999999" step="0.01" required placeholder="0.00" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-sm font-semibold text-slate-700">Status <span class="text-rose-600">*</span>
            <select name="status" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach (['Active', 'Inactive'] as $status)<option value="{{ $status }}" @selected(old('status', 'Active') === $status)>{{ $status }}</option>@endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-slate-700">Description <span class="text-rose-600">*</span>
            <input name="description" value="{{ old('description') }}" required maxlength="250" placeholder="Briefly describe this charge" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <div class="flex justify-end sm:col-span-2 xl:col-span-5">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="plus" class="h-4 w-4" />Add Tax or Fee</button>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Tax / Fee</th><th class="px-4 py-3">Description</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Amount</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($taxes as $tax)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 font-semibold text-[#18315d]">{{ $tax['name'] }}</td>
                            <td class="px-4 py-3.5">{{ $tax['description'] }}</td>
                            <td class="px-4 py-3.5">{{ $tax['type'] }}</td>
                            <td class="px-4 py-3.5 font-semibold">{{ $tax['type'] === 'Percentage' ? number_format($tax['amount'], 2).'%' : '$'.number_format($tax['amount'], 2) }}</td>
                            <td class="px-4 py-3.5"><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $tax['status'] === 'Active', 'bg-slate-100 text-slate-700' => $tax['status'] === 'Inactive'])>{{ $tax['status'] }}</span></td>
                            <td class="px-4 py-3.5">
                                <form method="POST" action="{{ route('role.fares.taxes.destroy', ['tax' => $tax['id']]) }}" class="flex justify-end" onsubmit="return confirm('Delete this tax or fee?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-md text-rose-600 hover:bg-rose-50" aria-label="Delete tax or fee"><x-icon name="trash-2" class="h-4 w-4" /></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">No taxes or fees have been configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
