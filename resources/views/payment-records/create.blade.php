@extends('layouts.admin-dashboard')

@section('title', 'Create Payment')
@section('description', 'Record a payment against an existing booking.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Create payment"
        description="Record an amount against a booking; the service checks the remaining balance."
        :back-url="route('role.payment-records.index')"
        back-label="Back to payment records"
    />
    <x-crud.panel>
        <form action="{{ route('role.payment-records.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('payment-records._form')
            <x-crud.form-actions
                :cancel-url="route('role.payment-records.index')"
                submit-label="Create payment"
                loading-label="Creating payment"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
