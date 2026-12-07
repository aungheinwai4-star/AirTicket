@extends('layouts.admin-dashboard')

@section('title', 'Edit Airline')
@section('description', 'Update this airline record.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Edit airline"
        description="Update the airline name, code, status, description, or logo."
        :back-url="route('role.airlines.index')"
        back-label="Back to airlines"
    />
    <x-crud.panel>
        <form action="{{ route('role.airlines.update', ['id' => $data->id]) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')
            @include('airlines._form', ['data' => $data])
            <x-crud.form-actions
                :cancel-url="route('role.airlines.index')"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
