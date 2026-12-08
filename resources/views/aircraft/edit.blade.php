@extends('layouts.admin-dashboard')

@section('title', 'Edit Aircraft')
@section('description', 'Update this aircraft record.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Edit aircraft"
        description="Update the aircraft details, airline assignment, status, or image."
        :back-url="route('role.aircraft.index')"
        back-label="Back to aircraft"
    />
    <x-crud.panel>
        <form action="{{ route('role.aircraft.update', ['id' => $data->id]) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')
            @include('aircraft._form', ['data' => $data])
            <x-crud.form-actions
                :cancel-url="route('role.aircraft.index')"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
