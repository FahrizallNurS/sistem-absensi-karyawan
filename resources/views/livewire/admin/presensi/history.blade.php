<div class="w-full">
    
    <x-ui.breadcrumb
        :items="[
            [
                'label' => 'Monitoring Presensi',
                'url' => $focusDate !== ''
                    ? route('admin.presensi.index', ['date' => $focusDate])
                    : route('admin.presensi.index'),
            ],
            ['label' => 'Riwayat'],
        ]"
    />

    <header class="mt-6">
        <h1 class="text-2xl font-bold text-slate-900">
            Riwayat Presensi Karyawan
        </h1>

        <p class="mt-2 text-sm text-slate-500">
            Lihat catatan jam masuk dan keluar karyawan
            berdasarkan periode.
        </p>
    </header>

    <div class="mt-6 space-y-6">

        <x-presensi.employee-card
            :employee="$employee"
        />

        @if ($focusDate !== '')
            <div
                class="flex flex-wrap items-center gap-x-2 gap-y-1
                       rounded-2xl border border-blue-200
                       bg-blue-50/70 px-4 py-3.5"
            >
                <span class="text-xs text-slate-500">
                    Tanggal dipilih:
                </span>

                <span class="text-sm font-semibold text-slate-800">
                    {{ $focusDateLabel }}
                </span>

                @if (! $focusDateFound)
                    <span class="text-xs font-medium text-amber-700">
                        Tidak ada catatan pada tanggal tersebut.
                    </span>
                @elseif ($focusDateHidden)
                    <span class="text-xs font-medium text-amber-700">
                        Tidak ditampilkan karena filter status aktif.
                    </span>
                @endif
            </div>
        @endif

        <x-presensi.attendance-card
            mode="history"
            :records="$records"
            :month="$month"
            :period-label="$periodLabel"
            :status-options="$statusOptions"
            :has-active-filters="$hasActiveFilters"
        />

    </div>
</div>
