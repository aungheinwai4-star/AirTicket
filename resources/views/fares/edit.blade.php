@extends('layouts.admin-dashboard')

@section('title', 'Edit Fare')
@section('description', 'Update pricing for this flight fare.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Edit fare"
        description="Update the cabin price, currency, and availability."
        :back-url="route('role.fares.index')"
        back-label="Back to fares"
    />
    <x-crud.panel>
        <form action="{{ route('role.fares.update', ['id' => $data->id]) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @include('fares._form', ['data' => $data])
            <x-crud.form-actions
                :cancel-url="route('role.fares.index')"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
