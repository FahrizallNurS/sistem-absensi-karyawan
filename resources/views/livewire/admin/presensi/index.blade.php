<div class="mx-auto w-full max-w-6xl px-5 py-7 lg:px-8">

    {{-- Breadcrumb --}}
    <x-ui.breadcrumb
        :items="[
            ['label' => 'Presensi'],
            ['label' => 'Monitoring Presensi'],
        ]"
    />

    {{-- Page Header --}}
    <header class="mt-6">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">
            Presensi Karyawan
        </h1>

        <p class="mt-2 text-sm text-slate-500">
            Pantau catatan presensi karyawan
            dan kelola lokasi kantor.
        </p>
    </header>

    {{-- Tabs --}}
    <nav
        aria-label="Navigasi modul Presensi"
        class="mt-6 border-b border-slate-200"
    >
        <div class="flex items-center gap-7">
            <span
                aria-current="page"
                class="-mb-px border-b-2 border-blue-600
                       px-1 pb-3 text-sm font-semibold text-blue-600"
            >
                Monitoring Presensi
            </span>

            <span
                aria-disabled="true"
                title="Halaman Lokasi Kantor belum tersedia"
                class="cursor-not-allowed px-1 pb-3
                       text-sm text-slate-400"
            >
                Lokasi Kantor
            </span>
        </div>
    </nav>

    {{-- Lokasi Mobile Aktif --}}
    <x-presensi.active-location :location="$location" />

    {{-- Monitoring Table Card --}}
    <x-presensi.attendance-card
        :records="$records"
        :date-label="$dateLabel"
    />

</div>