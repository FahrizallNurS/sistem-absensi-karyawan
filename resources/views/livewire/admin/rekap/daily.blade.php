@php
    $columns = [
        ['key' => 'check_in', 'label' => 'Jam Masuk'],
        ['key' => 'check_out', 'label' => 'Jam Keluar'],
        ['key' => 'late_minutes', 'label' => 'Keterlambatan (menit)'],
        ['key' => 'overtime_hours', 'label' => 'Total Jam Lembur (jam)'],
    ];
@endphp

<div class="w-full">

    {{-- Header dan navigasi bersama --}}
    <x-rekap.page-header active="daily" />

    <x-ui.table-card
        class="mt-6"
        title="Rekap Harian Karyawan"
        description="Jam masuk, jam keluar, keterlambatan, dan lembur disetujui pada tanggal yang dipilih."
        :records="$records"
    >
        <x-ui.filter-bar>
            <x-ui.search-input
                wire:model.live.debounce.400ms="search"
                label="Cari karyawan"
                placeholder="Cari nama karyawan..."
            />

            <x-ui.date-input
                wire:model.live="date"
                label="Tanggal:"
            />
        </x-ui.filter-bar>

        <x-rekap.employee-table
            :columns="$columns"
            :records="$records"
            :empty-message="$search !== ''
                ? 'Tidak ada karyawan yang cocok dengan pencarian.'
                : 'Belum ada karyawan aktif.'"
        />
    </x-ui.table-card>

</div>