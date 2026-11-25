@use('App\Support\Attendance\AttendanceSource')

@props([
    'source' => null,
])

@php
    $icons = [
        AttendanceSource::IOT => 'fingerprint',
        AttendanceSource::MOBILE => 'smartphone',
        AttendanceSource::WEBSITE => 'globe',
        AttendanceSource::SYSTEM => 'clock',
    ];

    $label = AttendanceSource::label($source);
@endphp

@if ($label !== null)
    <span
        {{ $attributes->class([
            'mt-1 flex items-center gap-1',
            'text-[11px] font-medium leading-4 text-slate-500',
        ]) }}
    >
        <x-ui.icon :name="$icons[$source]" class="h-3 w-3" />
        {{ $label }}
    </span>
@endif
