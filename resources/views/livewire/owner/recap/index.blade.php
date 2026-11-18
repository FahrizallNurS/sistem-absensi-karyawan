<div class="owner-recap w-full">
    <header class="mt-3 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Rekap</h1>
            <p class="mt-1 text-sm text-slate-500">
                Lihat rekapitulasi presensi harian, bulanan, dan lembur karyawan.
            </p>
        </div>
        <a href="{{ $exportUrl }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-[9px] border-0 bg-[#2864ed] px-[17px] text-xs font-semibold text-white no-underline shadow-[0_2px_4px_rgb(37_99_235_/_12%)] transition-colors hover:bg-[#1d4ed8] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
            <x-ui.icon name="download" class="h-4 w-4 text-white" />
            Export PDF
        </a>
    </header>

    <nav aria-label="Navigasi modul Rekap" class="mt-6 border-b border-slate-200">
        <div class="flex flex-wrap items-center gap-7">
            @foreach (\App\Enums\RecapReport::cases() as $tab)
                <a
                    href="{{ route('owner.rekap', ['report' => $tab->value]) }}"
                    wire:navigate
                    @if ($tab === $report) aria-current="page" @endif
                    @class([
                        '-mb-px border-b-2 px-1 pb-3 text-sm transition-colors',
                        'border-blue-600 font-semibold text-blue-600' => $tab === $report,
                        'border-transparent font-medium text-slate-500 hover:text-blue-600' => $tab !== $report,
                    ])
                >
                    {{ $tab->tabLabel() }}
                </a>
            @endforeach
        </div>
    </nav>

    <x-ui.table-card
        class="mt-6"
        :title="$report->title()"
        :description="match ($report) {
            \App\Enums\RecapReport::Daily => 'Jam masuk, jam keluar, keterlambatan, dan lembur disetujui pada tanggal yang dipilih.',
            \App\Enums\RecapReport::Monthly => 'Jumlah hari masuk, izin, cuti, dan tanpa absen karyawan pada bulan yang dipilih.',
            \App\Enums\RecapReport::Overtime => 'Total jam lembur yang disetujui pada bulan yang dipilih.',
        }"
        :records="$records"
    >
        <x-ui.filter-bar>
            <x-ui.search-input
                wire:model.live.debounce.400ms="search"
                label="Cari karyawan"
                placeholder="Cari nama karyawan..."
            />

            @if ($report === \App\Enums\RecapReport::Daily)
                <x-ui.date-input
                    wire:model.live="date"
                    label="Tanggal:"
                />
            @else
                <x-ui.date-input
                    type="month"
                    wire:model.live="month"
                    label="Bulan:"
                />
            @endif
        </x-ui.filter-bar>

        <x-rekap.employee-table
            :columns="$report->columns()"
            :records="$records"
            :empty-message="$search !== ''
                ? 'Tidak ada karyawan yang cocok dengan pencarian.'
                : 'Belum ada karyawan aktif.'"
        />
    </x-ui.table-card>
</div>
