@extends('layouts.admin-dashboard')

@section('title', 'Create Ticket')
@section('description', 'Issue a ticket for a booking seat.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Create ticket"
        description="Record a ticket for a booking seat. Issuance requires the booking to be fully paid."
        :back-url="route('role.ticket-records.index')"
        back-label="Back to ticket records"
    />
    <x-crud.panel>
        <form action="{{ route('role.ticket-records.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('ticket-records._form')
            <x-crud.form-actions
                :cancel-url="route('role.ticket-records.index')"
                submit-label="Create ticket"
                loading-label="Creating ticket"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
