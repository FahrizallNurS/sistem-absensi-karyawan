<div class="w-full">

    {{-- Header dan navigasi bersama --}}
    <x-rekap.page-header :report="$report">
        <x-rekap.export-button
            :report="$report"
            :period="$month"
            :search="$search"
        />
    </x-rekap.page-header>

    <x-ui.table-card
        class="mt-6"
        :title="$report->title()"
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
                :label="$report->periodLabel().':'"
            />
        </x-ui.filter-bar>

        <x-rekap.employee-table
            :columns="$report->columns()"
            :records="$records"
            :empty-message="$search !== ''
                ? 'Tidak ada karyawan yang cocok dengan pencarian.'
                : 'Belum ada karyawan terdaftar pada periode ini.'"
        />
    </x-ui.table-card>

</div>