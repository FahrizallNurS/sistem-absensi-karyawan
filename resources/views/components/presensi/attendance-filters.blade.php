@props([
    'mode' => 'monitoring',
    'date' => '',
    'month' => '',
    'dateLabel' => '',
    'periodLabel' => '',
])

@if ($mode === 'history')
    <div class="mt-5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
            <x-ui.date-input
                type="month"
                id="attendance-month"
                label="Periode:"
                wire:model.live="month"
                value="{{ $month }}"
                title="{{ $periodLabel }}"
            />
            <div class="flex items-center gap-2">
                <span class="text-xs text-slate-500">Status:</span>
                <button type="button" disabled title="Filter status belum tersedia"
                    class="inline-flex h-10 cursor-not-allowed items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700">
                    Semua Status
                    <x-ui.icon name="chevron-down" class="h-4 w-4 text-slate-400" />
                </button>
            </div>
        </div>
        <button type="button" disabled title="Reset filter belum tersedia"
            class="inline-flex h-10 cursor-not-allowed items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-500">
            <x-ui.icon name="rotate-ccw" class="h-4 w-4" />
            Reset Filter
        </button>
    </div>
@else
    <x-ui.filter-bar>
        <x-ui.search-input
            disabled
            label="Cari karyawan"
            placeholder="Cari nama karyawan..."
            title="Pencarian belum tersedia"
        />
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.date-input
                id="attendance-date"
                label="Tanggal:"
                wire:model.live="date"
                value="{{ $date }}"
            />
            <button type="button" disabled title="Filter status belum tersedia"
                class="inline-flex h-10 cursor-not-allowed items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700">
                <span>Semua Status</span>
                <x-ui.icon name="chevron-down" class="h-4 w-4 text-slate-400" />
            </button>
        </div>
    </x-ui.filter-bar>
@endif