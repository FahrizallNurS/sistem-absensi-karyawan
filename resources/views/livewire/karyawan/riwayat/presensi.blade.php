<div class="space-y-6 sm:space-y-8">

    {{-- 1. Ringkasan Presensi (mengikuti periode terpilih) --}}
    <x-karyawan.riwayat.summary-cards
        :summary="$summary"
        :period-label="$periodLabel"
    />

    {{-- 2. Filter Periode dan Status --}}
    <x-karyawan.riwayat.filter-card :status-options="$statusOptions" />

    {{-- 3. Tabel Riwayat Presensi --}}
    <x-karyawan.riwayat.history-table
        :records="$records"
        :period-label="$periodLabel"
        :sort-options="$sortOptions"
        :has-active-filters="$hasActiveFilters"
    />

    {{-- 4. Sheet Detail Presensi --}}
    <x-karyawan.riwayat.detail-sheet :detail="$detail" />

</div>