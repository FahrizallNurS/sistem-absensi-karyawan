
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>{{ $title ?? 'Presensi Pintar | Admin' }}</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])

    @livewireStyles
</head>

<body class="min-h-screen bg-slate-50 font-sans
             text-slate-900 antialiased">

    <div
        x-data="{ sidebarExpanded: true }"
        class="flex min-h-screen"
    >

        {{-- Sidebar Reusable --}}
        <x-layout.sidebar />

        {{-- Wrapper Halaman --}}
        <div class="flex min-w-0 flex-1 flex-col">

            {{-- Topbar Reusable --}}
            <x-layout.topbar />

            {{-- Konten Halaman --}}
            <main
                id="main-content"
                class="min-w-0 flex-1"
            >
                {{ $slot }}
            </main>

        </div>

    </div>

    @livewireScripts
</body>
</html>
