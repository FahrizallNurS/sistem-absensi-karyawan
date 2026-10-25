@props(['active' => 'monitoring'])

@php
    $isLocation = $active === 'locations';

    $tabs = [
        [
            'label' => 'Monitoring Presensi',
            'route' => 'admin.presensi.index',
            'active' => ! $isLocation,
        ],
        [
            'label' => 'Lokasi Kantor',
            'route' => 'admin.presensi.locations',
            'active' => $isLocation,
        ],
    ];
@endphp

<x-ui.breadcrumb
    :items="[
        [
            'label' => 'Presensi',
            'url' => $isLocation
                ? route('admin.presensi.index')
                : null,
        ],
        [
            'label' => $isLocation
                ? 'Lokasi Kantor'
                : 'Monitoring Presensi',
        ],
    ]"
/>

<header class="mt-3 flex flex-wrap items-end
               justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold tracking-tight
                   text-slate-900">
            Presensi
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Pantau catatan presensi karyawan
            dan kelola lokasi kantor.
        </p>
    </div>

    {{ $slot }}
</header>

<nav
    aria-label="Navigasi modul Presensi"
    class="mt-6 border-b border-slate-200"
>
    <div class="flex flex-wrap items-center gap-7">
        @foreach ($tabs as $tab)
            <a
                href="{{ route($tab['route']) }}"
                @if ($tab['active'])
                    aria-current="page"
                @endif

                @class([
                    '-mb-px border-b-2 px-1 pb-3
                     text-sm transition-colors',

                    'border-blue-600 font-semibold
                     text-blue-600' => $tab['active'],

                    'border-transparent font-medium
                     text-slate-500 hover:text-blue-600'
                        => ! $tab['active'],
                ])
            >
                {{ $tab['label'] }}
            </a>
        @endforeach
    </div>
</nav>
