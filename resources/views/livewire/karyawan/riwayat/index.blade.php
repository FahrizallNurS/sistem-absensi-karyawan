<div class="space-y-6 sm:space-y-8">

    {{-- 1. Header Halaman & Tanggal --}}
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-blue-600">
                Catatan Kehadiran
            </p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                Riwayat &amp; Rekap Presensi
            </h1>
            <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                Lihat dan pantau catatan kehadiranmu.
            </p>
        </div>

        <div class="inline-flex w-fit items-center gap-2.5 rounded-xl border border-slate-200/90 bg-white px-3.5 py-2 text-xs font-medium text-slate-600 shadow-2xs sm:px-4 sm:py-2.5 sm:text-sm">
            <x-ui.icon name="calendar" class="h-4 w-4 text-blue-600" />
            <span>{{ $formattedDate }}</span>
        </div>
    </header>

    {{-- 2. Ringkasan Presensi (mengikuti periode terpilih) --}}
    <x-karyawan.riwayat.summary-cards
        :summary="$summary"
        :period-label="$periodLabel"
    />

    {{-- 3. Filter Periode dan Status --}}
    <x-karyawan.riwayat.filter-card :status-options="$statusOptions" />

    {{-- 4. Tabel Riwayat Presensi --}}
    <x-karyawan.riwayat.history-table
        :records="$records"
        :period-label="$periodLabel"
        :sort-options="$sortOptions"
        :has-active-filters="$hasActiveFilters"
    />

    {{-- 5. Sheet Detail Presensi --}}
    <x-karyawan.riwayat.detail-sheet :detail="$detail" />

</div>