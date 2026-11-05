@props([
    'variant' => 'pending',
])

<span {{ $attributes->merge(['class' => 'owner-status status-' . $variant]) }}>
    <i></i> {{ $slot }}
</span>
