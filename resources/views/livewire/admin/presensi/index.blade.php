<div class="w-full">

    {{-- Header dan navigasi bersama --}}
    <x-presensi.page-header active="monitoring" />

    {{-- Lokasi presensi mobile aktif --}}
    <x-presensi.active-location :location="$location" />

    {{-- Tabel Monitoring --}}
    <x-presensi.attendance-card
        :records="$records"
        :date="$date"
        :date-label="$dateLabel"
        :status-options="$statusOptions"
        :has-active-filters="$hasActiveFilters"
    />

</div>
