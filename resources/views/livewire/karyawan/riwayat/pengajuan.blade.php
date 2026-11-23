<div class="space-y-6 sm:space-y-8">

    {{-- 1. Ringkasan per jenis (mengikuti periode terpilih) --}}
    <x-karyawan.riwayat.pengajuan-summary-cards
        :summary="$summary"
        :period-label="$periodLabel"
    />

    {{-- 2. Filter Periode, Jenis, dan Status --}}
    <x-karyawan.riwayat.pengajuan-filter-card
        :status-options="$statusOptions"
        :jenis-options="$jenisOptions"
    />

    {{-- 3. Tabel Riwayat Pengajuan --}}
    <x-karyawan.riwayat.pengajuan-table
        :records="$records"
        :period-label="$periodLabel"
        :sort-options="$sortOptions"
        :has-active-filters="$hasActiveFilters"
    />

    {{-- 4. Sheet Detail Pengajuan --}}
    <x-karyawan.riwayat.pengajuan-detail-sheet :detail="$detail" />

</div>