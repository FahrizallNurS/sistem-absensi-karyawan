@props(['active' => 'daily'])

@php
    // Satu-satunya sumber definisi tab modul Rekap.
    $tabs = [
        'daily' => [
            'label' => 'Rekap Harian',
            'route' => 'admin.rekap.daily',
        ],
        'monthly' => [
            'label' => 'Rekap Bulanan',
            'route' => 'admin.rekap.monthly',
        ],
        'overtime' => [
            'label' => 'Rekap Lembur',
            'route' => 'admin.rekap.overtime',
        ],
    ];

    $current = $tabs[$active] ?? $tabs['daily'];
@endphp

<x-ui.breadcrumb
    :items="[
        [
            'label' => 'Rekap',
            'url' => route('admin.rekap.daily'),
        ],
        ['label' => $current['label']],
    ]"
/>

<header class="mt-3 flex flex-wrap items-end
               justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight
                   text-slate-900">
            Rekap
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Lihat rekapitulasi presensi harian, bulanan,
            dan lembur karyawan.
        </p>
    </div>

    {{ $slot }}
</header>

<nav
    aria-label="Navigasi modul Rekap"
    class="mt-6 border-b border-slate-200"
>
    <div class="flex flex-wrap items-center gap-7">
        @foreach ($tabs as $key => $tab)
            <a
                href="{{ route($tab['route']) }}"
                wire:navigate
                @if ($key === $active)
                    aria-current="page"
                @endif

                @class([
                    '-mb-px border-b-2 px-1 pb-3
                     text-sm transition-colors',

                    'border-blue-600 font-semibold
                     text-blue-600' => $key === $active,

                    'border-transparent font-medium
                     text-slate-500 hover:text-blue-600'
                        => $key !== $active,
                ])
            >
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
</nav>
