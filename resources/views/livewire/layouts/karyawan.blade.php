<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Ruang Karyawan' }} | Presensi Pintar</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=3" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-192.png') }}?v=3">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}?v=2">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#F8FAFC] text-slate-800 antialiased selection:bg-[#638CE8] selection:text-white">
    <div
        x-data="{
            pengajuanModalOpen: false,
            cutiModalOpen: false
        }"
        x-effect="document.body.classList.toggle('overflow-hidden', pengajuanModalOpen || cutiModalOpen)"
        @open-pengajuan-modal.window="pengajuanModalOpen = true"
        @open-cuti-modal.window="pengajuanModalOpen = false; cutiModalOpen = true"
        class="min-h-dvh flex"
    >
        {{-- Sidebar Desktop & Bottom Navigation Mobile --}}
        @include('livewire.karyawan.partials.sidebar')

        {{-- Area Kanan: Top Bar + Konten Utama --}}
        <div class="flex-1 flex flex-col min-w-0 lg:pl-[272px]">

            {{-- Top Bar Atas --}}
            @include('livewire.karyawan.partials.topbar')

            {{-- Konten Halaman Livewire --}}
            <main class="flex-1 p-4 sm:p-6 lg:p-8 pb-[calc(5.75rem+env(safe-area-inset-bottom))] lg:pb-8">
                <div class="max-w-6xl mx-auto">
                    {{ $slot }}
                </div>
            </main>

        </div>

        {{-- Popup Modal (Desktop) & Bottom Sheet (HP) Pilihan Jenis Pengajuan --}}
        @include('livewire.karyawan.partials.pengajuan-modal')

        {{-- Popup Modal / Bottom Sheet Form Pengajuan Cuti --}}
        @include('livewire.karyawan.pengajuan.cuti.modal')
    </div>

    @livewireScripts
</body>
</html>
