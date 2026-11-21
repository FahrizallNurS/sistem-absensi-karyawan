@props([
    'records',
    'mode' => 'monitoring',
    'date' => '',
    'month' => '',
    'dateLabel' => '',
    'periodLabel' => '',
    'statusOptions' => [],
    'hasActiveFilters' => false,
])

@php
    $isHistory = $mode === 'history';
@endphp

<x-ui.table-card
    :title="$isHistory
        ? 'Catatan Presensi'
        : 'Daftar Presensi Karyawan'"
    :description="$isHistory
        ? 'Riwayat status, waktu masuk dan keluar, beserta metode presensi yang digunakan.'
        : 'Status kehadiran, jam masuk, dan jam keluar karyawan pada tanggal yang dipilih.'"
    :records="$records"
    :class="$isHistory ? '' : 'mt-5'"
>
    @unless ($isHistory)
        <x-slot:badge>
            <span
                class="shrink-0 rounded-full
                       bg-slate-100 px-3 py-1
                       text-xs font-medium text-slate-600"
            >
                Data Aktual
            </span>
        </x-slot:badge>
    @endunless

    <x-presensi.attendance-filters
        :mode="$mode"
        :date="$date"
        :month="$month"
        :date-label="$dateLabel"
        :period-label="$periodLabel"
        :status-options="$statusOptions"
        :has-active-filters="$hasActiveFilters"
    />

    <x-presensi.attendance-table
        :records="$records"
        :mode="$mode"
        :date="$date"
        :has-active-filters="$hasActiveFilters"
    />
        
</x-ui.table-card>