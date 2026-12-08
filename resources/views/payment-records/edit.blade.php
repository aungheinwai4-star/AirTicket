@extends('layouts.admin-dashboard')

@section('title', 'Edit Payment')
@section('description', 'Update an unsettled payment or mark it refunded.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Edit payment"
        description="Update payment details while preserving settled transaction records."
        :back-url="route('role.payment-records.show', ['id' => $payment->id])"
        back-label="Back to payment details"
    />
    <x-crud.panel>
        <form action="{{ route('role.payment-records.update', ['id' => $payment->id]) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @include('payment-records._form')
            <x-crud.form-actions
                :cancel-url="route('role.payment-records.show', ['id' => $payment->id])"
                submit-label="Save changes"
                loading-label="Saving payment"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
