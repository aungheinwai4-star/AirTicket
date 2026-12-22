@extends('layouts.admin-dashboard')

@section('title', $method ? 'Edit Payment Method' : 'Create Payment Method')

@section('content')
<section class="admin-management-page space-y-4" aria-labelledby="payment-method-form-heading">
    @include('dashboard.payments.partials.feedback')

    <x-crud.page-heading
        :title="$method ? 'Edit Payment Method' : 'Create Payment Method'"
        :description="$method ? 'Update this booking payment method.' : 'Add a new payment method for booking payments.'"
        :back-url="route('payment-methods.index')"
        back-label="Back to payment methods"
    />

    <x-crud.panel>
        <form
            method="POST"
            action="{{ $method ? route('payment-methods.update', ['method' => $method->getKey()]) : route('payment-methods.store') }}"
            enctype="multipart/form-data"
            class="space-y-5"
        >
            @csrf
            @if ($method)
                @method('PUT')
            @endif

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="space-y-1.5 sm:col-span-2">
                    <label for="label" class="field-label">Display label <span class="text-rose-600">*</span></label>
                    <input id="label" name="label" value="{{ old('label', $method?->label) }}" required maxlength="255" placeholder="KBZ Pay" class="input-control">
                    <x-input-error :messages="$errors->get('label')" />
                </div>
                <div class="space-y-1.5">
                    <label for="account_number" class="field-label">Account number</label>
                    <input id="account_number" name="account_number" value="{{ old('account_number', $method?->account_number) }}" maxlength="100" placeholder="1234567890" class="input-control">
                    <x-input-error :messages="$errors->get('account_number')" />
                </div>
                <div class="space-y-1.5">
                    <label for="account_holder_name" class="field-label">Account holder name</label>
                    <input id="account_holder_name" name="account_holder_name" value="{{ old('account_holder_name', $method?->account_holder_name) }}" maxlength="255" placeholder="Account holder name" class="input-control">
                    <x-input-error :messages="$errors->get('account_holder_name')" />
                </div>
                <div class="space-y-1.5 sm:col-span-2">
                    <label for="image" class="field-label">Payment method image</label>
                    @if ($method?->image_path)
                        <img src="{{ route('payment-methods.image', ['method' => $method->getKey()]) }}" alt="{{ $method->label ?: $method->value }}" class="mb-3 h-20 w-20 rounded-lg border border-slate-200 object-contain">
                    @endif
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full rounded-lg border border-slate-200 text-sm file:mr-3 file:border-0 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700">
                    <p class="mt-1 text-xs text-slate-500">JPG, PNG, or WebP. Maximum 4 MB.</p>
                    <x-input-error :messages="$errors->get('image')" />
                </div>
                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" @checked((bool) old('is_active', $method?->is_active ?? true))>
                    Active payment method
                </label>
            </div>

            <x-crud.form-actions
                :cancel-url="route('payment-methods.index')"
                :submit-label="$method ? 'Save Changes' : 'Create Payment Method'"
                :loading-label="$method ? 'Saving...' : 'Creating...'"
            />
        </form>
    </x-crud.panel>
</section>
@endsection
