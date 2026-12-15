@extends('layouts.public')

@section('title', 'Payment complete')

@section('content')
<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] pb-12">
    <section class="mx-auto flex max-w-xl flex-col items-center px-4 py-16 text-center">
        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
        </span>
        <h1 class="mt-5 text-2xl font-semibold text-slate-900">Payment complete</h1>
        <p class="mt-2 text-sm text-slate-500">{{ $gateway ?? 'Payment' }} completed successfully.</p>
        @if (isset($paymentId))
            <p class="mt-2 text-xs text-slate-500">Payment reference: {{ $paymentId }}</p>
        @endif
        <a href="{{ route('home') }}" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-200 bg-white px-5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Return home</a>
    </section>
</div>
@endsection