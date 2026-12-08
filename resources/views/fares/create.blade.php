@extends('layouts.admin-dashboard')

@section('title', 'Create Fare')
@section('description', 'Set fare pricing for a flight and cabin class.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Add New Fare"
        description="Select a flight and cabin class, then enter fare components."
        :back-url="route('role.fares.index')"
        back-label="Back to fares"
    />
    <x-crud.panel>
        <form action="{{ route('role.fares.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('fares._form')
            <x-crud.form-actions
                :cancel-url="route('role.fares.index')"
                submit-label="Create fare"
                loading-label="Creating fare"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
