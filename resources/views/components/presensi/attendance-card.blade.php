@props([
    'records',
    'mode' => 'monitoring',
    'dateLabel' => '',
    'periodLabel' => '',
])

@php($isHistory = $mode === 'history')

<section aria-labelledby="attendance-card-title"
    @class([
        'rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:p-6',
        'mt-5' => ! $isHistory,
    ])>
    <div class="flex items-start justify-between gap-3">
        <div>
            <h2 id="attendance-card-title" class="text-lg font-bold text-slate-900">
                {{ $isHistory ? 'Catatan Presensi' : 'Daftar Presensi Karyawan' }}
            </h2>
            <p class="mt-1 text-xs text-slate-500">
                {{ $isHistory
                    ? 'Riwayat waktu masuk dan keluar melalui Fingerprint dan Mobile.'
                    : 'Catatan jam masuk dan keluar karyawan pada tanggal yang dipilih.' }}
            </p>
        </div>
        @unless ($isHistory)
            <span class="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">
                Data Contoh
            </span>
        @endunless
    </div>

    <x-presensi.attendance-filters :mode="$mode" :date-label="$dateLabel"
        :period-label="$periodLabel" />
    <x-presensi.attendance-table :records="$records" :mode="$mode" />
    {{ $records->links('components.ui.pagination') }}
</section>
