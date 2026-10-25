    @props([
    'records',
    'dateLabel' => '',
])

<section
    aria-labelledby="attendance-table-title"
    class="mt-5 rounded-2xl border border-slate-200
           bg-white p-5 shadow-sm lg:p-6"
>
    {{-- Header --}}
    <div class="flex items-start justify-between gap-3">

        <div>
            <h2
                id="attendance-table-title"
                class="text-lg font-bold text-slate-900"
            >
                Daftar Presensi Karyawan
            </h2>

            <p class="mt-1 text-xs text-slate-500">
                Catatan jam masuk dan keluar karyawan
                pada tanggal yang dipilih.
            </p>
        </div>

        <span
            class="shrink-0 rounded-full
                   bg-slate-100 px-3 py-1
                   text-xs font-medium text-slate-600"
        >
            Data Contoh
        </span>
    </div>

    {{-- Filter --}}
    <x-presensi.attendance-filters
        :date-label="$dateLabel"
    />

    {{-- Reusable Table --}}
    <x-presensi.attendance-table
        :records="$records"
    />

    {{-- Reusable Pagination --}}
    <div class="mt-5 border-t border-slate-100 pt-5">
        {{ $records->links('components.ui.pagination') }}
    </div>

</section>
