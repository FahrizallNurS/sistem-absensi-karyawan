@props([
    'status' => 'unrecorded',
])

@php
    $statuses = [
        'complete' => ['tone' => 'success', 'dot' => 'bg-green-500'],
        'missing_checkout' => ['tone' => 'warning', 'dot' => 'bg-orange-500'],
        'unrecorded' => ['tone' => 'neutral', 'dot' => 'bg-slate-400'],
        'izin' => ['tone' => 'info', 'dot' => 'bg-blue-500'],
        'cuti' => ['tone' => 'info', 'dot' => 'bg-blue-500'],
        'absent' => ['tone' => 'danger', 'dot' => 'bg-red-500'],
        'holiday' => ['tone' => 'neutral', 'dot' => 'bg-slate-400'],
    ];

    $appearance = $statuses[$status] ?? $statuses['unrecorded'];
@endphp

<x-ui.badge
    :tone="$appearance['tone']"
    class="w-36 shrink-0 gap-2 whitespace-nowrap"
>
    <span
        class="h-1.5 w-1.5 shrink-0 rounded-full {{ $appearance['dot'] }}"
        aria-hidden="true"
    ></span>

    <span>{{ \App\Support\Attendance\AttendanceRecordStatus::label($status) }}</span>
</x-ui.badge>