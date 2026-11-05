@props(['active' => 'list'])

<x-ui.breadcrumb :items="[
    ['label' => 'Karyawan', 'url' => $active === 'schedules' ? route('admin.karyawan.index') : null],
    ['label' => $active === 'schedules' ? 'Pengaturan Jam Kerja' : 'Daftar Karyawan'],
]" />

<header class="mt-3 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">
            {{ $active === 'schedules' ? 'Pengaturan Jam Kerja' : 'Manajemen Karyawan' }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">
            {{ $active === 'schedules'
                ? 'Kelola jadwal default dan jam kerja kustom karyawan.'
                : 'Kelola informasi dan status karyawan yang terdaftar.' }}
        </p>
    </div>

    {{ $slot }}
</header>

<nav aria-label="Navigasi modul Karyawan" class="mt-6 border-b border-slate-200">
    <div class="flex flex-wrap items-center gap-7">
        <a href="{{ route('admin.karyawan.index') }}"
           @if ($active === 'list') aria-current="page" @endif
           @class([
               '-mb-px border-b-2 px-1 pb-3 text-sm transition-colors',
               'border-blue-600 font-semibold text-blue-600' => $active === 'list',
               'border-transparent font-medium text-slate-500 hover:text-blue-600' => $active !== 'list',
           ])>
            Daftar Karyawan
        </a>

        <a href="{{ route('admin.karyawan.work-schedules.index') }}"
           @if ($active === 'schedules') aria-current="page" @endif
           @class([
               '-mb-px border-b-2 px-1 pb-3 text-sm transition-colors',
               'border-blue-600 font-semibold text-blue-600' => $active === 'schedules',
               'border-transparent font-medium text-slate-500 hover:text-blue-600' => $active !== 'schedules',
           ])>
            Pengaturan Jam Kerja
        </a>
    </div>
</nav>