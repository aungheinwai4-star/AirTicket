@extends('layouts.admin-dashboard')

@section('title', 'Add Aircraft Seat')
@section('description', 'Add a seat to an aircraft.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    @include('dashboard.seats.partials.navigation')
    <x-crud.page-heading
        title="Add aircraft seat"
        description="Select the aircraft, seat class, and seat details."
        :back-url="route('role.seats.aircraft-seats.index')"
        back-label="Back to aircraft seats"
    />
    <x-crud.panel>
        <form action="{{ route('role.seats.aircraft-seats.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('aircraft-seats._form')
            <x-crud.form-actions
                :cancel-url="route('role.seats.aircraft-seats.index')"
                submit-label="Add seat"
                loading-label="Adding seat"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
