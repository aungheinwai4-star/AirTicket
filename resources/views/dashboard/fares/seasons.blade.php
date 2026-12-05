@extends('layouts.admin-dashboard')

@section('title', 'Seasonal Pricing')

@section('content')
<section class="space-y-5" aria-labelledby="seasonal-pricing-heading">
    @include('dashboard.fares.partials.navigation')

    <header>
        <h1 id="seasonal-pricing-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Seasonal Pricing</h1>
        <p class="mt-1 text-sm text-slate-500">Schedule fare adjustments for peak, holiday, and low-travel seasons.</p>
    </header>

    <form method="POST" action="{{ route('role.fares.seasons.store') }}" class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 xl:grid-cols-5">
        @csrf
        <label class="text-sm font-semibold text-slate-700">Season Name <span class="text-rose-600">*</span>
            <input name="season_type" value="{{ old('season_type') }}" required maxlength="80" placeholder="e.g. Holiday Season" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-sm font-semibold text-slate-700">Start Date <span class="text-rose-600">*</span>
            <input type="date" name="start_date" value="{{ old('start_date') }}" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-sm font-semibold text-slate-700">End Date <span class="text-rose-600">*</span>
            <input type="date" name="end_date" value="{{ old('end_date') }}" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-sm font-semibold text-slate-700">Fare Adjustment (%) <span class="text-rose-600">*</span>
            <input type="number" name="adjustment" value="{{ old('adjustment') }}" min="-100" max="500" step="0.01" required placeholder="e.g. 15 or -10" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label class="text-sm font-semibold text-slate-700">Status <span class="text-rose-600">*</span>
            <select name="status" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach (['Active', 'Inactive'] as $status)<option value="{{ $status }}" @selected(old('status', 'Active') === $status)>{{ $status }}</option>@endforeach
            </select>
        </label>
        <div class="flex justify-end sm:col-span-2 xl:col-span-5">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="plus" class="h-4 w-4" />Add Seasonal Price</button>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Season</th><th class="px-4 py-3">Travel Period</th><th class="px-4 py-3">Adjustment</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($seasons as $season)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 font-semibold text-[#18315d]">{{ $season['season_type'] }}</td>
                            <td class="px-4 py-3.5">{{ $season['start_date'] }} <span class="px-1 text-slate-400">to</span> {{ $season['end_date'] }}</td>
                            <td class="px-4 py-3.5 font-semibold {{ $season['adjustment'] < 0 ? 'text-emerald-700' : 'text-amber-700' }}">{{ $season['adjustment'] > 0 ? '+' : '' }}{{ number_format($season['adjustment'], 2) }}%</td>
                            <td class="px-4 py-3.5"><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $season['status'] === 'Active', 'bg-slate-100 text-slate-700' => $season['status'] === 'Inactive'])>{{ $season['status'] }}</span></td>
                            <td class="px-4 py-3.5">
                                <form method="POST" action="{{ route('role.fares.seasons.destroy', ['season' => $season['id']]) }}" class="flex justify-end" onsubmit="return confirm('Delete this seasonal price?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-md text-rose-600 hover:bg-rose-50" aria-label="Delete seasonal price"><x-icon name="trash-2" class="h-4 w-4" /></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-slate-500">No seasonal pricing is configured.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
