<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Panel Karyawan' }} | Presensi Pintar</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-slate-50 text-slate-800 antialiased selection:bg-blue-600 selection:text-white">
    <div x-data="{ sidebarOpen: false }" class="min-h-screen flex">

        {{-- Sidebar Kiri --}}
        @include('livewire.karyawan.partials.sidebar')

        {{-- Area Kanan: Top Bar + Konten Utama --}}
        <div class="flex-1 flex flex-col min-w-0 lg:pl-64">

            {{-- Top Bar Atas --}}
            @include('livewire.karyawan.partials.topbar')

            {{-- Konten Halaman Livewire --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-8">
                <div class="max-w-6xl mx-auto">
                    {{ $slot }}
                </div>
            </main>

        </div>
    </div>

    @livewireScripts
</body>
</html>