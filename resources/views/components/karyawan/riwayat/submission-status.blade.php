@props([
    'status' => 'menunggu',
])

@php
    $statuses = [
        'menunggu' => ['label' => 'Menunggu', 'tone' => 'warning', 'dot' => 'bg-orange-500'],
        'disetujui' => ['label' => 'Disetujui', 'tone' => 'success', 'dot' => 'bg-green-500'],
        'ditolak' => ['label' => 'Ditolak', 'tone' => 'danger', 'dot' => 'bg-red-500'],
    ];

    $appearance = $statuses[$status] ?? $statuses['menunggu'];
@endphp

<x-ui.badge :tone="$appearance['tone']" class="min-w-28 shrink-0 gap-2 whitespace-nowrap">
    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $appearance['dot'] }}" aria-hidden="true"></span>
    <span>{{ $appearance['label'] }}</span>
</x-ui.badge>