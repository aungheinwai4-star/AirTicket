@extends('layouts.admin-dashboard')

@section('title', 'Delete Fare')

@section('content')
<section class="space-y-5" aria-labelledby="delete-fare-heading">
    @include('dashboard.fares.partials.navigation')

    <div class="mx-auto max-w-2xl rounded-xl border border-rose-200 bg-white p-6 shadow-sm sm:p-8">
        <span class="flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-700"><x-icon name="trash-2" class="h-6 w-6" /></span>
        <h1 id="delete-fare-heading" class="mt-4 text-xl font-bold text-[#122b56]">Delete this fare?</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">You are about to remove <strong>{{ $fare['airline'] }} · {{ $fare['route'] }} · {{ $fare['class'] }}</strong>. This action cannot be undone.</p>
        <div class="mt-6 flex flex-wrap justify-end gap-2">
            <a href="{{ route('role.fares.show', ['fare' => $fare['id']]) }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</a>
            <form method="POST" action="{{ route('role.fares.destroy', ['fare' => $fare['id']]) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-rose-600 px-4 text-sm font-semibold text-white hover:bg-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Delete Fare</button>
            </form>
        </div>
    </div>
</section>
@endsection
