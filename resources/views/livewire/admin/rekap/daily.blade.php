<div class="w-full">

    {{-- Header dan navigasi bersama --}}
    <x-rekap.page-header :report="$report">
        <x-rekap.export-button
            :report="$report"
            :period="$date"
            :search="$search"
        />
    </x-rekap.page-header>

    <x-ui.table-card
        class="mt-6"
        :title="$report->title()"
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
                :label="$report->periodLabel().':'"
            />
        </x-ui.filter-bar>

        <x-rekap.employee-table
            :columns="$report->columns()"
            :records="$records"
            :empty-message="$search !== ''
                ? 'Tidak ada karyawan yang cocok dengan pencarian.'
                : 'Belum ada karyawan terdaftar pada tanggal ini.'"
        />
    </x-ui.table-card>

</div>