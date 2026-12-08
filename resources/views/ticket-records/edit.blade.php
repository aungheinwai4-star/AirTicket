@extends('layouts.admin-dashboard')

@section('title', 'Edit Ticket')
@section('description', 'Update an issued ticket status.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Edit ticket"
        description="An issued ticket may remain issued, be cancelled, or be refunded."
        :back-url="route('role.ticket-records.show', ['id' => $ticket->id])"
        back-label="Back to ticket details"
    />
    <x-crud.panel>
        <form action="{{ route('role.ticket-records.update', ['id' => $ticket->id]) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @include('ticket-records._form')
            <x-crud.form-actions
                :cancel-url="route('role.ticket-records.show', ['id' => $ticket->id])"
                submit-label="Save changes"
                loading-label="Saving ticket"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
