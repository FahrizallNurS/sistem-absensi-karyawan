<div class="mx-auto w-full max-w-6xl px-5 py-7 lg:px-8">

    <x-ui.breadcrumb
        :items="[
            [
                'label' => 'Monitoring Presensi',
                'url' => route('admin.presensi.index'),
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

        <x-presensi.attendance-card
            mode="history"
            :records="$records"
            :period-label="$periodLabel"
        />

    </div>
</div>
