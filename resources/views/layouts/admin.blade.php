<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>{{ $title ?? 'Presensi Pintar | Admin' }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=3" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-192.png') }}?v=3">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}?v=2">

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    @livewireStyles
</head>

<body class="min-h-screen bg-slate-50 font-sans
             text-slate-900 antialiased">

    <div
        x-data="{
            sidebarExpanded: localStorage.getItem('admin.sidebar.expanded') !== 'false'
        }"
        x-init="$watch('sidebarExpanded', value => localStorage.setItem('admin.sidebar.expanded', String(value)))"
        x-cloak
        class="flex min-h-screen"
    >

        <x-layout.sidebar />

        <div class="flex min-w-0 flex-1 flex-col">

            <x-layout.topbar />

            <main
                id="main-content"
                wire:transition.navigate
                class="min-w-0 flex-1"
            >

                @if (request()->routeIs(
                    'admin.pengajuan.*',
                    'admin.presensi.*',
                    'admin.rekap.*'
                ))

                    {{-- Container bersama modul Pengajuan, Presensi, dan Rekap --}}
                    <div
                        class="mx-auto w-full max-w-[1440px]
                               px-6 py-8 xl:px-8"
                    >
                        {{ $slot }}
                    </div>

                @else

                    {{ $slot }}

                @endif

            </main>
        </div>
    </div>

    @livewireScripts
</body>

</html>
