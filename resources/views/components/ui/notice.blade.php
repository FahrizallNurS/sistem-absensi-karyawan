@props([
    'tone' => 'success',
])

@php
    $tones = [
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-red-200 bg-red-50 text-red-800',
    ];
@endphp

<div
    role="{{ $tone === 'error' ? 'alert' : 'status' }}"
    aria-live="polite"
    wire:transition
    {{ $attributes->class([
        'rounded-xl border px-4 py-3 text-sm',
        $tones[$tone] ?? $tones['success'],
    ]) }}
>
    {{ $slot }}
</div>