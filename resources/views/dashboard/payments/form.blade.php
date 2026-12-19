@extends('layouts.admin-dashboard')

@php($editing = isset($data))

@section('title', $editing ? 'Edit Payment' : 'Create Payment')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <div class="mb-5">
        @include('dashboard.payments.partials.feedback')
    </div>
    <x-crud.page-heading
        :title="$editing ? 'Edit payment' : 'Create payment'"
        :description="$editing ? 'Update this payment transaction.' : 'Record a payment transaction for a booking.'"
        :back-url="route('role.payments.index')"
        back-label="Back to payments"
    />
    <x-crud.panel>
        <form
            action="{{ $editing ? route('role.payments.update', ['id' => $data->id]) : route('role.payments.store') }}"
            method="POST"
            class="space-y-5"
        >
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            @include('dashboard.payments._form')
            <x-crud.form-actions
                :cancel-url="route('role.payments.index')"
                :submit-label="$editing ? 'Save payment' : 'Create payment'"
                :loading-label="$editing ? 'Saving payment' : 'Creating payment'"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
