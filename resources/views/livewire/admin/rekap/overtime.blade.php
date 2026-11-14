@php
    $columns = [
        ['key' => 'overtime_hours', 'label' => 'Total Lembur (jam)'],
    ];
@endphp

<div class="w-full">

    {{-- Header dan navigasi bersama --}}
    <x-rekap.page-header active="overtime" />

    <x-ui.table-card
        class="mt-6"
        title="Rekap Lembur Karyawan"
        :description="'Total jam lembur yang disetujui pada bulan yang dipilih, dibulatkan ke bawah per '
            .config('attendance.overtime.rounding_step_minutes').' menit.'"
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