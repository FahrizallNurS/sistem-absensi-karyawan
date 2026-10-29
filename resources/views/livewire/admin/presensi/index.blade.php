<div class="w-full">

    {{-- Header dan navigasi bersama --}}
    <x-presensi.page-header active="monitoring" />

    {{-- Lokasi presensi mobile aktif --}}
    <x-presensi.active-location :location="$location" />

    {{-- Tabel Monitoring --}}
    <x-presensi.attendance-card
        :records="$records"
        :date-label="$dateLabel"
    />

</div>
