@extends('layouts.admin-dashboard')

@section('title', 'Edit E-Ticket')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Edit e-ticket"
        description="Update this issued ticket."
        :back-url="route('role.etickets.index')"
        back-label="Back to e-tickets"
    />
    <x-crud.panel>
        <form
            action="{{ route('role.etickets.update', ['id' => $data->id]) }}"
            method="POST"
            class="space-y-5"
        >
            @csrf
            @method('PUT')
            @include('dashboard.etickets._form')
            <x-crud.form-actions
                :cancel-url="route('role.etickets.index')"
                submit-label="Save e-ticket"
                loading-label="Saving e-ticket"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
