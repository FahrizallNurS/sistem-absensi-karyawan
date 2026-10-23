@props([
    'tone' => 'neutral',
])

@php
    $base = 'inline-flex min-w-20 items-center
        justify-center rounded-full border
        px-3 py-1 text-xs font-medium';

    $tones = [
        'success' => 'border-green-200 bg-green-50
            text-green-700',

        'neutral' => 'border-slate-200 bg-slate-100
            text-slate-600',

        'info' => 'border-blue-200 bg-blue-50
            text-blue-700',

        'warning' => 'border-orange-200 bg-orange-50
            text-orange-700',

        'danger' => 'border-red-200 bg-red-50
            text-red-700',
    ];

    $classes = implode(' ', [
        $base,
        $tones[$tone] ?? $tones['neutral'],
    ]);
@endphp

<span {{ $attributes->class([$classes]) }}>
    {{ $slot }}
</span>
