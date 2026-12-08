@extends('layouts.admin-dashboard')

@section('title', 'Edit Airport')
@section('description', 'Update this airport record.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Edit airport"
        description="Update the airport name, code, location, address, or status."
        :back-url="route('role.airports.index')"
        back-label="Back to airports"
    />
    <x-crud.panel>
        <form action="{{ route('role.airports.update', ['id' => $data->id]) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @include('airports._form', ['data' => $data])
            <x-crud.form-actions
                :cancel-url="route('role.airports.index')"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
