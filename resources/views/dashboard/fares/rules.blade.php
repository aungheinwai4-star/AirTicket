@extends('layouts.admin-dashboard')

@section('title', 'Fare Rules')

@section('content')
<section class="space-y-5" aria-labelledby="fare-rules-heading">
    @include('dashboard.fares.partials.navigation')

    <header>
        <h1 id="fare-rules-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Fare Rules Management</h1>
        <p class="mt-1 text-sm text-slate-500">Set the baggage, refund, and change conditions applied to your fares.</p>
    </header>

    <form method="POST" action="{{ route('role.fares.rules.update') }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" x-data="{ activeTab: 'baggage' }">
        @csrf
        @method('PUT')
        <div class="border-b border-slate-200 px-5 pt-4">
            <nav class="flex flex-wrap gap-2" role="tablist" aria-label="Fare rule categories">
                @foreach ([
                    ['id' => 'baggage', 'label' => 'Baggage Rules'],
                    ['id' => 'refund', 'label' => 'Refund Policy'],
                    ['id' => 'changes', 'label' => 'Change Policy'],
                    ['id' => 'other', 'label' => 'Other Rules'],
                ] as $tab)
                    <button type="button" role="tab" @click="activeTab = '{{ $tab['id'] }}'" :aria-selected="activeTab === '{{ $tab['id'] }}'" :class="activeTab === '{{ $tab['id'] }}' ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-slate-700'" class="min-h-10 rounded-t-lg border-b-2 px-3 text-sm font-semibold transition-colors">{{ $tab['label'] }}</button>
                @endforeach
            </nav>
        </div>

        <div class="p-5 sm:p-6">
            <div x-show="activeTab === 'baggage'" role="tabpanel" class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="font-bold text-[#18315d]">Baggage Allowance</h2>
                    <p class="mt-1 text-xs text-slate-500">Configure the included checked baggage and excess baggage price.</p>
                </div>
                <label class="text-sm font-semibold text-slate-700">Included baggage (kg)
                    <input type="number" name="baggage_allowance" value="{{ old('baggage_allowance', $rules['baggage_allowance']) }}" min="0" max="200" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @error('baggage_allowance')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-semibold text-slate-700">Extra baggage fee (USD per kg)
                    <input type="number" name="extra_baggage_fee" value="{{ old('extra_baggage_fee', $rules['extra_baggage_fee']) }}" min="0" max="999999" step="0.01" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @error('extra_baggage_fee')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
            </div>

            <div x-show="activeTab === 'refund'" role="tabpanel" class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="font-bold text-[#18315d]">Refund Policy</h2>
                    <p class="mt-1 text-xs text-slate-500">Set whether the ticket can be refunded and the applicable fee.</p>
                </div>
                <label class="text-sm font-semibold text-slate-700">Refund policy
                    <select name="refund_policy" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                        @foreach (['Refundable with fee', 'Fully refundable', 'Non-refundable'] as $policy)
                            <option value="{{ $policy }}" @selected(old('refund_policy', $rules['refund_policy']) === $policy)>{{ $policy }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold text-slate-700">Refund fee (USD)
                    <input type="number" name="refund_fee" value="{{ old('refund_fee', $rules['refund_fee']) }}" min="0" max="999999" step="0.01" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                </label>
            </div>

            <div x-show="activeTab === 'changes'" role="tabpanel" class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <h2 class="font-bold text-[#18315d]">Change Policy</h2>
                    <p class="mt-1 text-xs text-slate-500">Define the conditions and fees for changing a booking.</p>
                </div>
                <label class="text-sm font-semibold text-slate-700">Change policy
                    <select name="change_policy" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                        @foreach (['Changes allowed', 'Changes allowed with restrictions', 'Changes not allowed'] as $policy)
                            <option value="{{ $policy }}" @selected(old('change_policy', $rules['change_policy']) === $policy)>{{ $policy }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold text-slate-700">Change fee (USD)
                    <input type="number" name="change_fee" value="{{ old('change_fee', $rules['change_fee']) }}" min="0" max="999999" step="0.01" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                </label>
            </div>

            <div x-show="activeTab === 'other'" role="tabpanel" class="space-y-4">
                <div>
                    <h2 class="font-bold text-[#18315d]">Additional Conditions</h2>
                    <p class="mt-1 text-xs text-slate-500">Add any other important restrictions or information for passengers.</p>
                </div>
                <label class="block text-sm font-semibold text-slate-700">Other fare rules
                    <textarea name="other_rules" rows="4" maxlength="1000" class="mt-1.5 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">{{ old('other_rules', $rules['other_rules']) }}</textarea>
                </label>
            </div>
        </div>

        <footer class="flex justify-end border-t border-slate-100 bg-slate-50/60 px-5 py-4">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />Save Fare Rules</button>
        </footer>
    </form>
</section>
@endsection
