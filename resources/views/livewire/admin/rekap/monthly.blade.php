@php
    $columns = [
        ['key' => 'present', 'label' => 'Masuk'],
        ['key' => 'izin', 'label' => 'Izin'],
        ['key' => 'cuti', 'label' => 'Cuti'],
        ['key' => 'absent', 'label' => 'Tanpa Absen'],
    ];
@endphp

<div class="w-full">

    {{-- Header dan navigasi bersama --}}
    <x-rekap.page-header active="monthly" />

    <x-ui.table-card
        class="mt-6"
        title="Rekap Bulanan Karyawan"
        description="Jumlah hari masuk, izin, cuti, dan tanpa absen karyawan pada bulan yang dipilih."
        :records="$records"
    >
        <x-ui.filter-bar>
            <x-ui.search-input
                wire:model.live.debounce.400ms="search"
                label="Cari karyawan"
                placeholder="Cari nama karyawan..."
            />

            <x-ui.date-input
                type="month"
                wire:model.live="month"
                label="Bulan:"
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