@extends('layouts.admin-dashboard')

@php($editing = $passenger !== null)

@section('title', $editing ? 'Edit Customer Information' : 'Add Customer')

@section('content')
<section class="space-y-5" aria-labelledby="passenger-form-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.passengers.index') }}" class="hover:text-blue-700">Customer Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">{{ $editing ? 'Edit Customer Information' : 'Add Customer' }}</span>
    </nav>
    <h1 id="passenger-form-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
        <x-icon name="pencil" class="h-6 w-6 text-blue-600" />{{ $editing ? 'Edit Customer Information' : 'Add Customer' }}
    </h1>
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="grid gap-5 lg:grid-cols-[minmax(180px,.6fr)_minmax(0,1.6fr)]">
        <aside class="flex flex-col items-center rounded-xl border border-slate-200 bg-white p-6 text-center shadow-sm">
            @include('dashboard.passengers.avatar')
            <p class="mt-3 font-bold text-[#18315d]">{{ $passenger['name'] ?? 'New Customer' }}</p>
            @if ($editing)
                <span @class([
                    'mt-2 inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                    'bg-emerald-100 text-emerald-800' => $passenger['status'] === 'Active',
                    'bg-rose-100 text-rose-800' => $passenger['status'] === 'Suspended',
                ])>{{ $passenger['status'] }}</span>
            @endif
        </aside>
        <form method="POST" action="{{ $editing ? route('role.passengers.update', ['passenger' => $passenger['id']]) : route('role.passengers.store') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-sm font-semibold text-slate-700">Full Name <span class="text-rose-600">*</span>
                    <input name="name" value="{{ old('name', $passenger['name'] ?? '') }}" required maxlength="120" autocomplete="name" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Country <span class="text-rose-600">*</span>
                    <input name="nationality" value="{{ old('nationality', $passenger['nationality'] ?? '') }}" required maxlength="80" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Email <span class="text-rose-600">*</span>
                    <input type="email" name="email" value="{{ old('email', $passenger['email'] ?? '') }}" required maxlength="150" autocomplete="email" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Date of Birth <span class="text-rose-600">*</span>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $passenger['date_of_birth'] ?? '') }}" required max="{{ now()->subDay()->toDateString() }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                </label>
                <label class="text-sm font-semibold text-slate-700">Phone <span class="text-rose-600">*</span>
                    <input type="tel" name="phone" value="{{ old('phone', $passenger['phone'] ?? '') }}" required maxlength="30" autocomplete="tel" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                </label>
                <input type="hidden" name="status" value="{{ old('status', $passenger['status'] ?? 'Active') }}">
                <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Address
                    <textarea name="address" rows="2" maxlength="255" class="mt-1.5 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">{{ old('address', $passenger['address'] ?? '') }}</textarea>
                </label>
            </div>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <a href="{{ $editing ? route('role.passengers.show', ['passenger' => $passenger['id']]) : route('role.passengers.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">{{ $editing ? 'Update Information' : 'Add Customer' }}</button>
            </div>
        </form>
    </div>
</section>
@endsection
