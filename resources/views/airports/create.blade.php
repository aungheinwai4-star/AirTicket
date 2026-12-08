@extends('layouts.admin-dashboard')

@section('title', 'Create Airport')
@section('description', 'Add an airport to the booking system.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Create airport"
        description="Enter the airport details and choose its address and current status."
        :back-url="route('role.airports.index')"
        back-label="Back to airports"
    />
    <x-crud.panel>
        <form action="{{ route('role.airports.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('airports._form')
            <x-crud.form-actions
                :cancel-url="route('role.airports.index')"
                submit-label="Create airport"
                loading-label="Creating airport"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
