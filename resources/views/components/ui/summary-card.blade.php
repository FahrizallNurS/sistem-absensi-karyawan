
@props([
    'label',
    'value',
    'description',
    'icon',
    'tone' => 'white',
    'href' => null,
])

@php
    $themes = [
        'white' => [
            'background' => 'bg-white',
            'icon' => 'bg-blue-50 text-blue-700',
            'badge' => 'bg-blue-50 text-blue-700',
        ],
        'purple' => [
            'background' => 'bg-violet-100',
            'icon' => 'bg-violet-50 text-violet-600',
            'badge' => 'bg-violet-50 text-violet-700',
        ],
        'green' => [
            'background' => 'bg-green-100',
            'icon' => 'bg-green-50 text-green-600',
            'badge' => 'bg-green-50 text-green-700',
        ],
        'orange' => [
            'background' => 'bg-orange-100',
            'icon' => 'bg-orange-50 text-orange-600',
            'badge' => 'bg-orange-50 text-orange-700',
        ],
        'rose' => [
            'background' => 'bg-rose-100',
            'icon' => 'bg-rose-50 text-rose-600',
            'badge' => 'bg-rose-50 text-rose-700',
        ],
    ];

    $theme = $themes[$tone] ?? $themes['white'];
@endphp

<article
    {{ $attributes->class([
        'relative flex min-h-[176px] flex-col rounded-3xl p-4 shadow-sm',
        $theme['background'],
        'transition-all hover:shadow-md' => filled($href),
    ]) }}
    @if (! $href)
        title="Navigasi tersedia setelah halaman dibuat"
    @endif
>
    {{-- Icon dan Label --}}
    <div class="flex items-start justify-between gap-2">

        <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $theme['icon'] }}"
        >
            <x-ui.icon
                :name="$icon"
                class="h-5 w-5"
            />
        </span>

        <span
            class="rounded-full px-2 py-1 text-[9px] font-semibold whitespace-nowrap {{ $theme['badge'] }}"
        >
            {{ $label }}
        </span>

    </div>

    {{-- Nilai Statistik --}}
    <div class="mt-4">
        <p class="text-4xl font-bold tracking-tight text-slate-950">
            {{ $value }}
        </p>

        <p class="mt-1 text-xs leading-5 text-slate-700">
            {{ $description }}
        </p>
    </div>

    {{-- Indikator Navigasi --}}
    <div class="mt-auto flex justify-end pt-2">
        <x-ui.icon
            name="arrow-right"
            @class([
                'h-5 w-5 text-slate-900',
                'opacity-40' => ! $href,
            ])
        />
    </div>

    @if ($href)
        <a
            href="{{ $href }}"
            aria-label="Buka {{ $label }}"
            class="absolute inset-0 rounded-3xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
        >
            <span class="sr-only">Buka {{ $label }}</span>
        </a>
    @endif
</article>
