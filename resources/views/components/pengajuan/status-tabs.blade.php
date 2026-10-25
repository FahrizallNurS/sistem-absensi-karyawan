@props([
    'status' => 'menunggu',
    'pendingCount' => 0,
])

@php
    $tabs = [
        'menunggu' => 'Menunggu',
        'semua' => 'Semua',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
    ];
@endphp

<nav
    aria-label="Filter status pengajuan"
    class="mt-8 border-b border-slate-200"
>
    <div class="flex gap-7 overflow-x-auto">
        @foreach ($tabs as $value => $label)
            <button
                type="button"
                wire:key="submission-tab-{{ $value }}"
                wire:click="setStatus('{{ $value }}')"
                aria-pressed="{{ $status === $value ? 'true' : 'false' }}"
                @class([
                    '-mb-px inline-flex shrink-0
                     items-center gap-2 border-b-2
                     px-1 pb-4 pt-1 text-sm font-medium
                     transition-colors',

                    'border-blue-600 text-blue-600'
                        => $status === $value,

                    'border-transparent text-slate-500
                     hover:text-blue-600'
                        => $status !== $value,
                ])
            >
                {{ $label }}

                @if ($value === 'menunggu')
                    <span
                        class="rounded-full bg-blue-50
                               px-2 py-0.5 text-xs
                               text-blue-600"
                    >
                        {{ $pendingCount }}
                    </span>
                @endif
            </button>
        @endforeach
    </div>
</nav>
