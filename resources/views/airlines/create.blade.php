@extends('layouts.admin-dashboard')

@section('title', 'Create Airline')
@section('description', 'Add an airline to the booking system.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Create airline"
        description="Enter the airline details and choose its current status."
        :back-url="route('role.airlines.index')"
        back-label="Back to airlines"
    />
    <x-crud.panel>
        <form action="{{ route('role.airlines.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @include('airlines._form')
            <x-crud.form-actions
                :cancel-url="route('role.airlines.index')"
                submit-label="Create airline"
                loading-label="Creating airline"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
