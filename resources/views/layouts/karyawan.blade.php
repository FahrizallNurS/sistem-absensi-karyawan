<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $title ?? 'Presensi Pintar | Karyawan' }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=3" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-192.png') }}?v=3">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}?v=2">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>

<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">

    @php
        $user = auth()->user();
        $menus = [
            [
                'label' => 'Beranda',
                'icon' => 'dashboard',
                'route' => 'karyawan.beranda.index',
                'match' => 'karyawan.beranda.*',
            ],
            [
                'label' => 'Profil',
                'icon' => 'user',
                'route' => 'karyawan.profil.index',
                'match' => 'karyawan.profil.*',
            ],
        ];
    @endphp

    <div
        x-data="{
            sidebarExpanded: localStorage.getItem('karyawan.sidebar.expanded') !== 'false'
        }"
        x-init="$watch('sidebarExpanded', value => localStorage.setItem('karyawan.sidebar.expanded', String(value)))"
        x-cloak
        class="flex min-h-screen"
    >
        {{-- Sidebar Desktop --}}
        <aside
            id="karyawan-sidebar"
            class="sticky top-0 hidden h-screen shrink-0 flex-col overflow-hidden border-r border-slate-200 bg-white transition-[width] duration-200 ease-in-out lg:flex"
            x-bind:class="sidebarExpanded ? 'w-56' : 'w-20'"
        >
            {{-- Identitas Aplikasi --}}
            <div class="flex h-[70px] shrink-0 items-center justify-between border-b border-slate-100 px-4">
                <a
                    href="{{ route('karyawan.beranda.index') }}"
                    wire:navigate
                    class="flex min-w-0 items-center gap-3 rounded-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                >
                    <img
                        src="{{ asset('images/brand/logo-app.webp') }}?v=1"
                        alt="Presensi Pintar"
                        width="40"
                        height="40"
                        class="h-10 w-10 shrink-0 rounded-full object-contain"
                    >

                    <div x-show="sidebarExpanded" x-cloak class="min-w-0">
                        <p class="truncate text-sm font-bold text-slate-900">
                            Presensi Pintar
                        </p>
                        <p class="text-xs text-slate-400">
                            Panel Karyawan
                        </p>
                    </div>
                </a>
            </div>

            {{-- Navigasi Desktop --}}
            <nav aria-label="Navigasi Karyawan" class="flex-1 space-y-1 overflow-y-auto px-3 py-5">
                @foreach ($menus as $menu)
                    @php
                        $available = \Illuminate\Support\Facades\Route::has($menu['route']);
                        $active = request()->routeIs($menu['match']);
                        $baseClass = 'flex h-11 items-center gap-3 rounded-lg text-sm font-medium transition-colors';
                        $stateClass = $active
                            ? 'bg-blue-600 text-white shadow-xs'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900';
                    @endphp

                    <a
                        href="{{ $available ? route($menu['route']) : '#' }}"
                        wire:navigate
                        @if ($active) aria-current="page" @endif
                        class="{{ $baseClass }} {{ $stateClass }}"
                        x-bind:class="sidebarExpanded ? 'justify-start px-3' : 'justify-center px-2'"
                    >
                        <x-ui.icon :name="$menu['icon']" class="h-5 w-5 shrink-0" />
                        <span x-show="sidebarExpanded" x-cloak class="truncate">
                            {{ $menu['label'] }}
                        </span>
                    </a>
                @endforeach
            </nav>

            {{-- Tombol Logout Desktop --}}
            <div class="border-t border-slate-100 p-3">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        title="Keluar dari akun"
                        class="flex h-10 w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white text-sm font-medium text-red-600 transition-colors hover:border-red-200 hover:bg-red-50"
                    >
                        <x-ui.icon name="log-out" class="h-4 w-4 shrink-0" />
                        <span x-show="sidebarExpanded" x-cloak>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Area Konten Utama --}}
        <div class="flex min-w-0 flex-1 flex-col">

            {{-- Topbar (Mobile & Desktop) --}}
            <header class="sticky top-0 z-30 flex h-[70px] items-center justify-between border-b border-slate-200/80 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
                <div class="flex items-center gap-3">
                    {{-- Tombol Toggle Sidebar Desktop --}}
                    <button
                        type="button"
                        x-on:click="sidebarExpanded = !sidebarExpanded"
                        class="hidden h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition-colors hover:bg-slate-100 lg:inline-flex"
                        aria-label="Ubah ukuran sidebar"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    {{-- Logo Khusus Mobile --}}
                    <a href="{{ route('karyawan.beranda.index') }}" class="flex items-center gap-2.5 lg:hidden">
                        <img
                            src="{{ asset('images/brand/logo-app.webp') }}?v=1"
                            alt="Presensi Pintar"
                            class="h-9 w-9 rounded-full object-contain"
                        >
                        <div>
                            <p class="text-sm font-bold leading-tight text-slate-900">Presensi Pintar</p>
                            <p class="text-[11px] text-slate-400">Panel Karyawan</p>
                        </div>
                    </a>
                </div>

                {{-- Info Profil Singkat di Kanan Topbar --}}
                <div class="flex items-center gap-3">
                    <a
                        href="{{ \Illuminate\Support\Facades\Route::has('karyawan.profil.index') ? route('karyawan.profil.index') : '#' }}"
                        wire:navigate
                        class="flex items-center gap-2.5 rounded-full border border-slate-200/80 bg-slate-50/70 py-1 pl-1.5 pr-3 transition-colors hover:bg-slate-100"
                    >
                        <x-ui.avatar :name="$user?->nama ?? 'Karyawan'" class="h-8 w-8 text-xs" />
                        <div class="hidden text-left sm:block">
                            <p class="text-xs font-semibold leading-tight text-slate-900">
                                {{ $user?->nama ?? 'Karyawan' }}
                            </p>
                            <p class="text-[11px] text-slate-500">
                                {{ $user?->karyawan?->jabatan ?? 'Karyawan' }}
                            </p>
                        </div>
                    </a>

                    {{-- Tombol Keluar Cepat di Mobile --}}
                    <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                        @csrf
                        <button
                            type="submit"
                            title="Keluar"
                            class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-red-600 hover:bg-red-50"
                        >
                            <x-ui.icon name="log-out" class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            </header>

            {{-- Konten Halaman --}}
            <main id="main-content" class="min-w-0 flex-1 pb-24 lg:pb-10">
                <div class="mx-auto w-full max-w-[1440px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    {{-- Bottom Navigation Bar Khusus Mobile (< lg) --}}
    <nav
        aria-label="Navigasi Bawah Mobile"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-4 py-1.5 backdrop-blur lg:hidden"
    >
        <div class="mx-auto grid max-w-xs grid-cols-2 gap-2">
            @foreach ($menus as $item)
                @php
                    $isAvailable = \Illuminate\Support\Facades\Route::has($item['route']);
                    $isActive = request()->routeIs($item['match']);
                @endphp
                <a
                    href="{{ $isAvailable ? route($item['route']) : '#' }}"
                    wire:navigate
                    class="flex flex-col items-center justify-center gap-1 rounded-xl py-1.5 text-[11px] font-medium transition-colors {{ $isActive ? 'bg-blue-50 text-blue-700 font-semibold' : 'text-slate-500 hover:text-slate-900' }}"
                >
                    <x-ui.icon :name="$item['icon']" class="h-5 w-5" />
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>

    @livewireScripts
</body>
</html>