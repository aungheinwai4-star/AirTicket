@extends('layouts.admin-dashboard')

@section('title', 'Cancellation Policies')

@section('content')
<section class="space-y-5" aria-labelledby="cancellation-policies-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Cancellation Policies</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 id="cancellation-policies-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Cancellation Policies</h1>
            <p class="mt-1 text-sm text-slate-500">Configure airline, fare, and seat-class cancellation rules. Estimates are snapshotted when a request is submitted.</p>
        </div>
        <a href="{{ route('role.cancellation-policies.create') }}" class="inline-flex min-h-10 items-center rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white hover:bg-blue-800">Add policy</a>
    </header>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Airline / Scope</th><th class="px-4 py-3">Deadline</th><th class="px-4 py-3">Refundable components</th><th class="px-4 py-3">Cancellation fee</th><th class="px-4 py-3">Effective</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($policies as $policy)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $policy->airline?->name ?: '—' }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ $policy->fare ? 'Fare '.$policy->fare_id.' · '.($policy->fare->flight?->flight_number ?: '') : ($policy->seatClass?->label ?: $policy->seatClass?->value ?: 'All fares') }}
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">{{ $policy->minimum_hours_before_departure }} hours</td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                {{ collect([
                                    'base fare' => $policy->refundable_base_fare,
                                    'taxes' => $policy->refundable_taxes,
                                    'service fees' => $policy->refundable_service_fees,
                                    'seat fees' => $policy->refundable_seat_fees,
                                    'add-ons' => $policy->refundable_add_ons,
                                ])->filter()->keys()->join(', ') ?: 'None' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-semibold">{{ ucfirst($policy->fee_type) }} · {{ number_format((float) $policy->fee_amount, 2) }}{{ $policy->fee_type === 'percentage' ? '%' : ' '.($policy->currency?->key ?: '') }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">{{ $policy->effective_from?->format('M d, Y') ?: 'Any date' }} – {{ $policy->effective_until?->format('M d, Y') ?: 'No end date' }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $policy->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">{{ $policy->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3"><a href="{{ route('role.cancellation-policies.edit', ['policy' => $policy->id]) }}" class="font-semibold text-blue-700 hover:underline">Edit</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">No cancellation policies configured. Cancellation requests remain blocked until an applicable policy is created.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $policies->links() }}</div>
    </div>
</section>
@endsection
