@extends('layouts.admin-dashboard')

@section('title', 'Delete Seat Layout')

@section('content')
<section class="mx-auto max-w-xl space-y-5" aria-labelledby="delete-seat-layout-heading">
    @include('dashboard.seats.partials.navigation')

    <div class="rounded-xl border border-rose-200 bg-white p-6 text-center shadow-sm sm:p-8">
        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-rose-50 text-rose-600"><x-icon name="trash-2" class="h-7 w-7" /></span>
        <h1 id="delete-seat-layout-heading" class="mt-4 text-xl font-bold text-slate-900">Delete Seat Layout?</h1>
        <p class="mt-2 text-sm text-slate-600">Are you sure you want to delete <strong>{{ $layout['layout_name'] }}</strong> for {{ $layout['aircraft_type'] }}? This action cannot be undone.</p>
        <form method="POST" action="{{ route('role.seats.destroy', ['layout' => $layout['id']]) }}" class="mt-6 flex justify-center gap-3">
            @csrf
            @method('DELETE')
            <a href="{{ route('role.seats.show', ['layout' => $layout['id']]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-rose-600 px-5 text-sm font-semibold text-white hover:bg-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Delete Layout</button>
        </form>
    </div>
</section>
@endsection
