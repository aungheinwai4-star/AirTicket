@props(['padding' => true])
<section {{ $attributes->class(['surface-card', 'p-4 sm:p-5' => $padding, 'overflow-hidden' => ! $padding]) }}>
    {{ $slot }}
</section>
