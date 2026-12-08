@extends('layouts.admin-dashboard')

@section('title', 'Create Aircraft')
@section('description', 'Add an aircraft to an airline fleet.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Create aircraft"
        description="Enter the aircraft details and assign it to an airline."
        :back-url="route('role.aircraft.index')"
        back-label="Back to aircraft"
    />
    <x-crud.panel>
        <form action="{{ route('role.aircraft.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @include('aircraft._form')
            <x-crud.form-actions
                :cancel-url="route('role.aircraft.index')"
                submit-label="Create aircraft"
                loading-label="Creating aircraft"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
