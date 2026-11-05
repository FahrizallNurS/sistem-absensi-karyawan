@props([
    'records',
    'mode' => 'monitoring',
    'date' => '',
    'month' => '',
    'dateLabel' => '',
    'periodLabel' => '',
])

@php
    $isHistory = $mode === 'history';
@endphp

<section
    aria-labelledby="attendance-card-title"
    @class([
        'rounded-2xl border border-slate-200',
        'bg-white p-5 shadow-sm lg:p-6',
        'mt-5' => ! $isHistory,
    ])
>
    {{-- Header Card --}}
    <div class="flex items-start justify-between gap-3">

        <div>
            <h2
                id="attendance-card-title"
                class="text-lg font-bold text-slate-900"
            >
                {{ $isHistory
                    ? 'Catatan Presensi'
                    : 'Daftar Presensi Karyawan' }}
            </h2>

            <p class="mt-1 text-sm text-slate-600">
                {{ $isHistory
                    ? 'Riwayat status, waktu masuk, dan keluar melalui Fingerprint dan Mobile.'
                    : 'Status kehadiran, jam masuk, dan jam keluar karyawan pada tanggal yang dipilih.' }}
            </p>
        </div>

        @unless ($isHistory)
            <span
                class="shrink-0 rounded-full
                       bg-slate-100 px-3 py-1
                       text-xs font-medium text-slate-600"
            >
                Data Aktual
            </span>
        @endunless
    </div>

    {{-- Filter Existing --}}
    <x-presensi.attendance-filters
        :mode="$mode"
        :date="$date"
        :month="$month"
        :date-label="$dateLabel"
        :period-label="$periodLabel"
    />

    {{-- Tabel Reusable --}}
    <x-presensi.attendance-table
        :records="$records"
        :mode="$mode"
        :date="$date"
    />

    {{-- Pagination Existing --}}
    <div class="mt-5 border-t border-slate-200 pt-4">
        {{ $records->links('components.ui.pagination') }}
    </div>

</section>
