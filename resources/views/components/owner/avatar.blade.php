@props([
    'name' => '',
    'initials' => null,
    'src' => null,
    'fallbackClass' => 'bg-[#dbeafe] text-[#1d4ed8]',
])

@php
    $avatarInitials = $initials ?: collect(preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [])
        ->take(2)
        ->map(fn (string $part): string => mb_substr($part, 0, 1))
        ->implode('');
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full']) }} aria-hidden="true">
    @if (filled($src))
        <span x-data="{ failed: false }" x-init="$nextTick(() => { if ($refs.image.complete && !$refs.image.naturalWidth) failed = true })" class="relative block h-full w-full">
            <img x-ref="image" x-show="!failed" x-on:error="failed = true" src="{{ $src }}" alt="" class="h-full w-full object-cover" loading="lazy" decoding="async">
            <span x-cloak x-show="failed" class="absolute inset-0 grid h-full w-full place-items-center {{ $fallbackClass }}">{{ mb_strtoupper($avatarInitials ?: '?') }}</span>
        </span>
    @else
        <span class="grid h-full w-full place-items-center {{ $fallbackClass }}">{{ mb_strtoupper($avatarInitials ?: '?') }}</span>
    @endif
</span>
