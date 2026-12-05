@props([
    'href',
    'label' => 'Edit',
    'showLabel' => false,
])

<a
    href="{{ $href }}"
    {{ $attributes->merge([
        'class' => 'icon-button',
        'aria-label' => $label,
        'title' => $label,
    ]) }}
>
    <x-icon name="pencil" class="h-4 w-4" />
    @if ($showLabel)
        <span>{{ $label }}</span>
    @endif
</a>
