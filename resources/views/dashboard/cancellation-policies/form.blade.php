@extends('layouts.admin-dashboard')

@section('title', $policy ? 'Edit Cancellation Policy' : 'Create Cancellation Policy')

@section('content')
<section class="mx-auto max-w-4xl space-y-5" aria-labelledby="policy-form-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.cancellation-policies.index') }}" class="hover:text-blue-700">Cancellation Policies</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">{{ $policy ? 'Edit' : 'Create' }}</span>
    </nav>
    <h1 id="policy-form-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">{{ $policy ? 'Edit Cancellation Policy' : 'Create Cancellation Policy' }}</h1>
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ $policy ? route('role.cancellation-policies.update', ['policy' => $policy->id]) : route('role.cancellation-policies.store') }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @if ($policy) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Airline
                <select name="airline_id" required class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal">
                    <option value="">Select airline</option>
                    @foreach ($options['airlines'] as $airline)
                        <option value="{{ $airline->id }}" @selected((string) old('airline_id', $policy?->airline_id) === (string) $airline->id)>{{ $airline->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Fare (optional; highest specificity)
                <select name="fare_id" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal">
                    <option value="">All fares</option>
                    @foreach ($options['fares'] as $fare)
                        <option value="{{ $fare->id }}" @selected((string) old('fare_id', $policy?->fare_id) === (string) $fare->id)>#{{ $fare->id }} · {{ $fare->flight?->flight_number }} · {{ $fare->seatClass?->label ?: $fare->seatClass?->value }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Seat class (optional)
                <select name="seat_class_id" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal">
                    <option value="">All seat classes</option>
                    @foreach ($options['seatClasses'] as $seatClass)
                        <option value="{{ $seatClass->id }}" @selected((string) old('seat_class_id', $policy?->seat_class_id) === (string) $seatClass->id)>{{ $seatClass->label ?: $seatClass->value }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Fixed-fee currency (required for fixed fees)
                <select name="currency_id" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal">
                    <option value="">Select currency</option>
                    @foreach ($options['currencies'] as $currency)
                        <option value="{{ $currency->id }}" @selected((string) old('currency_id', $policy?->currency_id) === (string) $currency->id)>{{ $currency->key }} · {{ $currency->label ?: $currency->value }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <label class="text-sm font-semibold text-slate-700">Minimum hours before departure
                <input type="number" min="0" name="minimum_hours_before_departure" value="{{ old('minimum_hours_before_departure', $policy?->minimum_hours_before_departure ?? 0) }}" required class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal">
            </label>
            <label class="text-sm font-semibold text-slate-700">Fee type
                <select name="fee_type" required class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal">
                    <option value="fixed" @selected(old('fee_type', $policy?->fee_type ?: 'fixed') === 'fixed')>Fixed amount</option>
                    <option value="percentage" @selected(old('fee_type', $policy?->fee_type) === 'percentage')>Percentage</option>
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Fee amount
                <input type="number" min="0" step="0.01" name="fee_amount" value="{{ old('fee_amount', $policy?->fee_amount ?? '0.00') }}" required class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal">
            </label>
        </div>

        <fieldset>
            <legend class="text-sm font-bold text-slate-800">Refundable components</legend>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach ([
                    'refundable_base_fare' => 'Base fare',
                    'refundable_taxes' => 'Taxes',
                    'refundable_service_fees' => 'Service fees',
                    'refundable_seat_fees' => 'Seat fees',
                    'refundable_add_ons' => 'Add-ons',
                    'airline_initiated_full_refund' => 'Full refund when cancellation is airline-initiated',
                ] as $field => $label)
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm text-slate-700">
                        <input type="checkbox" name="{{ $field }}" value="1" @checked((bool) old($field, $policy?->{$field} ?? ($field === 'refundable_taxes'))) class="rounded border-slate-300 text-blue-700 focus:ring-blue-600">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Effective from
                <input type="datetime-local" name="effective_from" value="{{ old('effective_from', $policy?->effective_from?->format('Y-m-d\TH:i')) }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal">
            </label>
            <label class="text-sm font-semibold text-slate-700">Effective until
                <input type="datetime-local" name="effective_until" value="{{ old('effective_until', $policy?->effective_until?->format('Y-m-d\TH:i')) }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal">
            </label>
        </div>
        <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
            <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $policy?->is_active ?? true)) class="rounded border-slate-300 text-blue-700 focus:ring-blue-600">
            Active policy
        </label>
        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('role.cancellation-policies.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700">Cancel</a>
            <button type="submit" class="min-h-10 rounded-lg bg-blue-700 px-5 text-sm font-semibold text-white hover:bg-blue-800">Save policy</button>
        </div>
    </form>
</section>
@endsection
