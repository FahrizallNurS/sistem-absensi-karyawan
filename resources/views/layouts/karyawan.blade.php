<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Ruang Karyawan' }} | hadir.</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=3" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-192.png') }}?v=3">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}?v=2">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-[#F8FAFC] text-slate-800 antialiased selection:bg-[#638CE8] selection:text-white">
    <div
        x-data="{ pengajuanModalOpen: false }"
        x-effect="document.body.classList.toggle('overflow-hidden', pengajuanModalOpen)"
        @open-pengajuan-modal.window="pengajuanModalOpen = true"
        class="min-h-dvh flex"
    >
        {{-- Sidebar Desktop & Bottom Navigation Mobile --}}
        @include('livewire.karyawan.partials.sidebar')

        {{-- Area Kanan: Top Bar + Konten Utama --}}
        <div class="flex-1 flex flex-col min-w-0 lg:pl-[272px]">

            {{-- Top Bar Atas --}}
            @include('livewire.karyawan.partials.topbar')

           {{-- Konten Halaman Livewire --}}
            <main class="w-full flex-1 {{ request()->routeIs('karyawan.pengajuan.create') ? 'p-0 sm:p-6 lg:p-8 pb-0' : 'p-4 sm:p-6 lg:p-8 pb-[calc(5.75rem+env(safe-area-inset-bottom))]' }} lg:pb-8">
                <div class="w-full max-w-6xl mx-auto">
                    {{ $slot }}
                </div>
            </main>

        </div>

        {{-- Popup Modal (Desktop) & Bottom Sheet (HP) Pilihan Jenis Pengajuan --}}
        @include('livewire.karyawan.partials.pengajuan-modal')

        {{-- Popup Modal Form Pengajuan Cuti (Desktop & Tablet) --}}
        <livewire:karyawan.pengajuan.cuti.form-modal />

        {{-- Popup Modal Form Pengajuan Izin --}}
        <livewire:karyawan.pengajuan.izin.form-modal />

        {{-- Popup Modal Form Pengajuan Lembur --}}
        <livewire:karyawan.pengajuan.lembur.form-modal />

        {{-- Popup Modal Form Pengajuan Reimbursement --}}
        <livewire:karyawan.pengajuan.reimbursement.form-modal />
    </div>

    @livewireScripts
</body>
</html>
