@props([
    'tone' => 'success',
    'compact' => false,
])

@php
    $tones = [
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'error' => 'border-red-200 bg-red-50 text-red-800',
        'info' => 'border-blue-200 bg-blue-50 text-blue-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
    ];
@endphp

<div
    role="{{ $tone === 'error' ? 'alert' : 'status' }}"
    aria-live="polite"
    wire:transition
    {{ $attributes->class([
        'border',
        'rounded-xl px-4 py-3 text-sm' => ! $compact,
        'rounded-lg px-3 py-2 text-xs' => $compact,
        $tones[$tone] ?? $tones['success'],
    ]) }}
>
    {{ $slot }}
</div>