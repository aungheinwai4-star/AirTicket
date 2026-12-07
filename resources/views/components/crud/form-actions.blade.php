@props([
    'cancelUrl',
    'submitLabel' => 'Save changes',
    'loadingLabel' => null,
])
<div {{ $attributes->class(['mt-6 flex flex-col-reverse gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:justify-end']) }}>
    <a href="{{ $cancelUrl }}" class="btn-secondary">Cancel</a>
    <x-loading-button :loading="$loadingLabel">{{ $submitLabel }}</x-loading-button>
</div>
