@extends('layouts.admin-dashboard')

@section('title', 'Payment Methods')

@section('content')
<section class="admin-management-page space-y-4" aria-labelledby="payment-methods-heading">
    @include('dashboard.payments.partials.feedback')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span>
        <a href="{{ route('role.payments.index') }}" class="hover:text-blue-700">Payment Management</a>
        <span class="mx-1.5">›</span>
        <span class="text-slate-700">Payment Methods</span>
    </nav>

    <x-crud.page-heading
        title="Payment Methods"
        description="Create, edit, activate, and remove booking payment methods."
        :back-url="route('payment-methods.index')"
        back-label="Back to payments"
        :action-url="route('payment-methods.create')"
        action-label="Add Payment Method"
        action-icon="plus"
    />

    <article class="admin-data-panel overflow-hidden border bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[520px] text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr>
                        <th class="px-4 py-3">Account Details</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($methods as $method)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($method->image_path)
                                        <img src="{{ route('payment-methods.image', ['method' => $method->getKey()]) }}" alt="{{ $method->label ?: $method->value }}" class="h-10 w-10 rounded-lg border border-slate-200 object-contain">
                                    @else
                                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-50 text-blue-700"><x-icon name="credit-card" class="h-5 w-5" /></span>
                                    @endif
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ $method->label ?: $method->value }}</p>
                                        @if ($method->account_number || $method->account_holder_name)
                                            <p class="mt-1 text-xs text-slate-500">{{ $method->account_holder_name }}@if($method->account_holder_name && $method->account_number) · @endif{{ $method->account_number }}</p>
                                        @endif
                                    </div>
                                </div>
                                @if ($method->description)
                                    <p class="mt-1 max-w-md truncate text-xs text-slate-500">{{ $method->description }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $method->is_active,
                                    'bg-slate-100 text-slate-600' => ! $method->is_active,
                                ])>{{ $method->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('payment-methods.edit', ['method' => $method->getKey()]) }}" class="inline-flex h-9 items-center gap-1.5 rounded-md border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        <x-icon name="pencil" class="h-4 w-4" />Edit
                                    </a>
                                    <x-crud.delete-button
                                        :action="route('payment-methods.destroy', ['method' => $method->getKey()])"
                                        title="Delete payment method?"
                                        message="Are you sure you want to delete this payment method?"
                                        button-label="Delete"
                                        button-class="inline-flex h-9 items-center gap-1.5 rounded-md border border-rose-200 bg-white px-3 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                                        aria-label="Delete payment method"
                                    />
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-12 text-center text-sm text-slate-500">No payment methods have been created.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($methods->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $methods->links() }}</div>
        @endif
    </article>
</section>
@endsection
