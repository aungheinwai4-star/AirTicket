@extends('layouts.admin-dashboard')

@section('title', 'Delete Aircraft')

@section('content')
<section class="space-y-5" aria-labelledby="delete-aircraft-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.aircraft.index') }}" class="hover:text-blue-700">Aircraft Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Delete Aircraft</span>
    </nav>
    <div class="mx-auto flex min-h-[420px] max-w-3xl flex-col items-center justify-center rounded-xl border border-slate-200 bg-white p-8 text-center shadow-sm">
        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-rose-100 text-rose-600"><x-icon name="trash-2" class="h-9 w-9" /></span>
        <h1 id="delete-aircraft-heading" class="mt-5 text-2xl font-bold text-[#122b56]">Delete Aircraft</h1>
        <p class="mt-3 max-w-lg text-base font-semibold text-slate-800">Are you sure you want to delete this aircraft?</p>
        <p class="mt-2 text-sm text-slate-600">The aircraft <span class="font-semibold text-slate-800">“{{ $aircraft['name'] }}” ({{ $aircraft['registration_number'] }})</span> will be permanently removed. This action cannot be undone.</p>
        <div class="mt-7 flex flex-wrap justify-center gap-3">
            <a href="{{ route('role.aircraft.index') }}" class="btn-secondary min-h-11 px-6"><x-icon name="x" class="h-4 w-4" />Cancel</a>
            <form method="POST" action="{{ route('role.aircraft.destroy', ['aircraft' => $aircraft['id']]) }}">
                @csrf
                @method('DELETE')
                <button id="delete-aircraft-button" type="submit" class="btn-danger min-h-11 px-6" style="background-color:#dc2626;border-color:#dc2626;color:#fff"><x-icon name="trash-2" class="h-4 w-4" />Delete Aircraft</button>
            </form>
        </div>
    </div>
</section>
@endsection
