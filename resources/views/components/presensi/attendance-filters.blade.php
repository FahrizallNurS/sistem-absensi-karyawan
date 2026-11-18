@props([
    'mode' => 'monitoring',
    'date' => '',
    'month' => '',
    'dateLabel' => '',
    'periodLabel' => '',
    'statusOptions' => [],
    'hasActiveFilters' => false,
])

@if ($mode === 'history')
    <div class="mt-5 flex flex-wrap items-center gap-3">
        <x-ui.date-input
            type="month"
            id="attendance-month"
            label="Periode:"
            wire:model.live="month"
            value="{{ $month }}"
            title="{{ $periodLabel }}"
        />

        <x-presensi.status-filter
            :options="$statusOptions"
            :has-active-filters="$hasActiveFilters"
        />
    </div>
@else
    <x-ui.filter-bar>
        <x-ui.search-input
            wire:model.live.debounce.350ms="search"
            label="Cari karyawan"
            placeholder="Cari nama atau ID karyawan..."
            autocomplete="off"
        />

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.date-input
                id="attendance-date"
                label="Tanggal:"
                wire:model.live="date"
                value="{{ $date }}"
            />

            <x-presensi.status-filter
                :options="$statusOptions"
                :has-active-filters="$hasActiveFilters"
            />
        </div>
    </x-ui.filter-bar>
@endif