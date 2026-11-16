
@props([
    'status' => 'unrecorded',
])

@php
    $statuses = [
        'complete' => [
            'label' => 'Lengkap',
            'tone' => 'success',
            'dot' => 'bg-green-500',
        ],

        'missing_checkout' => [
            'label' => 'Belum Keluar',
            'tone' => 'warning',
            'dot' => 'bg-orange-500',
        ],

        'unrecorded' => [
            'label' => 'Belum Tercatat',
            'tone' => 'neutral',
            'dot' => 'bg-slate-400',
        ],

        'izin' => [
            'label' => 'Izin',
            'tone' => 'info',
            'dot' => 'bg-blue-500',
        ],

        'cuti' => [
            'label' => 'Cuti',
            'tone' => 'info',
            'dot' => 'bg-blue-500',
        ],

        'absent' => [
            'label' => 'Tanpa Absensi',
            'tone' => 'danger',
            'dot' => 'bg-red-500',
        ],

        'holiday' => [
            'label' => 'Libur',
            'tone' => 'neutral',
            'dot' => 'bg-slate-400',
        ],
    ];

    $appearance = $statuses[$status]
        ?? $statuses['unrecorded'];
@endphp

<x-ui.badge
    :tone="$appearance['tone']"
    class="w-36 shrink-0 gap-2 whitespace-nowrap"
>
    <span
        class="h-1.5 w-1.5 shrink-0 rounded-full
               {{ $appearance['dot'] }}"
        aria-hidden="true"
    ></span>

    <span>{{ $appearance['label'] }}</span>
</x-ui.badge>
