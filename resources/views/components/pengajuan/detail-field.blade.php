@props([
    'label',
    'value',
    'icon' => null,
    'multiline' => false,
    'description' => null,
])

@php
    $hasDescription = filled($description);
    $expanded = $multiline || $hasDescription;
@endphp

<div {{ $attributes->class(['min-w-0']) }}>

    {{-- Label --}}
    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
        {{ $label }}
    </p>

    {{-- Kotak read-only --}}
    <div @class([
        'flex min-w-0 gap-3 rounded-lg border border-slate-100 bg-slate-50 px-4 text-sm text-slate-800',
        'min-h-12 items-center py-3' => ! $expanded,
        'items-start py-4' => $expanded,
    ])>

        @if ($icon)
            <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                <x-ui.icon :name="$icon" class="h-4 w-4 text-slate-400" />
            </span>
        @endif

        <div class="min-w-0 flex-1">

            {{-- Penting: {{ $value }} harus satu baris dengan tag <p>.
                 Jika dipisah baris, whitespace-pre-wrap akan menampilkan
                 indentasi kode sebagai spasi kosong. --}}
            <p @class([
                'break-words leading-6',
                'font-medium' => ! $hasDescription,
                'font-semibold text-slate-900' => $hasDescription,
                'whitespace-pre-wrap' => $multiline,
            ])>{{ $value }}</p>

            @if ($hasDescription)
                <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-6 text-slate-600">{{ $description }}</p>
            @endif

        </div>
    </div>
</div>
