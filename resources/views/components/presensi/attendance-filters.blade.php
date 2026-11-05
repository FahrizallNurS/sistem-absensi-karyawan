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
            <label for="attendance-month" class="flex items-center gap-2">
                <span class="text-xs text-slate-500">Periode:</span>
                <input
                    id="attendance-month"
                    type="month"
                    wire:model.live="month"
                    value="{{ $month }}"
                    title="{{ $periodLabel }}"
                    class="h-10 rounded-xl border border-slate-200
                           bg-white px-3 text-sm text-slate-700
                           outline-none transition
                           focus:border-blue-500
                           focus:ring-2 focus:ring-blue-100"
                />
            </label>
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
    <div class="mt-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="relative w-full lg:max-w-xs">
            <x-ui.icon name="search"
                class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
            <input type="search" disabled aria-label="Cari karyawan"
                placeholder="Cari nama karyawan..." title="Pencarian belum tersedia"
                class="h-10 w-full cursor-not-allowed rounded-xl border border-slate-200 bg-white py-2 pl-10 pr-4 text-sm text-slate-700 placeholder:text-slate-400" />
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <label for="attendance-date" class="flex items-center gap-2">
                <span class="text-xs text-slate-500">Tanggal:</span>
                <input
                    id="attendance-date"
                    type="date"
                    wire:model.live="date"
                    value="{{ $date }}"
                    class="h-10 rounded-xl border border-slate-200
                           bg-white px-3 text-sm text-slate-700
                           outline-none transition
                           focus:border-blue-500
                           focus:ring-2 focus:ring-blue-100"
                />
            </label>
            <button type="button" disabled title="Filter status belum tersedia"
                class="inline-flex h-10 cursor-not-allowed items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700">
                <span>Semua Status</span>
                <x-ui.icon name="chevron-down" class="h-4 w-4 text-slate-400" />
            </button>
        </div>
    </div>
@endif
