@props([
    'name',
    'src' => null,
    'size' => 'md',
])

@php
    $sizes = [
        'md'  => 'h-10 w-10 text-xs',
        'lg'  => 'h-12 w-12 text-sm',
        'xl'  => 'h-14 w-14 text-xl',
        '2xl' => 'h-16 w-16 text-2xl',
    ];
@endphp

<span
    aria-hidden="true"
    {{ $attributes->class([
        'relative inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-blue-100 font-bold text-blue-700',
        $sizes[$size] ?? $sizes['md'],
    ]) }}
>
    {{ \App\Support\Profile\Initials::from($name) }}

    @if (filled($src))
        <img
            src="{{ $src }}"
            alt=""
            loading="lazy"
            decoding="async"
            onerror="this.hidden = true"
            class="absolute inset-0 h-full w-full bg-slate-100 object-cover"
        />
    @endif
</span>