@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'disabled' => false,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2
        whitespace-nowrap rounded-lg font-semibold
        transition-colors focus-visible:outline-2
        focus-visible:outline-offset-2
        focus-visible:outline-blue-600';

    $variants = [
        'primary' => 'bg-blue-600 text-white
            hover:bg-blue-700',

        'dark' => 'bg-blue-800 text-white hover:bg-blue-900',

        'soft' => 'border border-blue-100 bg-blue-50
            text-blue-700 hover:bg-blue-100',

        'outline' => 'border border-slate-200 bg-white
            text-slate-700 hover:bg-slate-50',
        
        'success' => 'border border-emerald-600 bg-emerald-50
            text-emerald-700 hover:bg-emerald-100',
        
        'danger' => 'border border-red-600 bg-red-600
            text-white hover:bg-red-700',

        'danger-outline' => 'border border-red-200
            bg-white text-red-600 hover:bg-red-50',
    ];

    $sizes = [
        'sm' => 'px-4 py-2 text-xs',
        'md' => 'px-5 py-2.5 text-sm',
    ];

    $classes = implode(' ', [
        $base,
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
        $disabled ? 'cursor-not-allowed opacity-60' : '',

    ]);
@endphp

@if ($href && ! $disabled)
    <a
        href="{{ $href }}"
        {{ $attributes->class([$classes]) }}
    >
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        @disabled($disabled)
        {{ $attributes->class([$classes]) }}
    >
        {{ $slot }}
    </button>
@endif
