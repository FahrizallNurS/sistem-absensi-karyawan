@php
    $user = auth()->user();

    // Ambil nama lokasi kantor dari relasi karyawan jika tersedia, fallback ke 'Kantor pusat'
    $lokasiKantor = $user?->karyawan?->lokasi?->nama
        ?? $user?->karyawan?->lokasi_kerja
        ?? 'Kantor pusat';

    $initials = collect(explode(' ', trim($user->nama ?? 'K')))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    // Placeholder indikator titik oranye notifikasi (otomatis terhubung jika data tim sudah ada)
    $unreadNotifications = $unreadNotifications ?? 1;
@endphp

<header class="sticky top-0 z-30 bg-white/95 backdrop-blur-xs border-b border-slate-100 pt-[env(safe-area-inset-top)]">
    <div class="h-[72px] sm:h-[76px] pl-[max(1rem,env(safe-area-inset-left))] pr-[max(1rem,env(safe-area-inset-right))] sm:px-6 lg:px-8 flex items-center justify-between gap-3">

        {{-- Kiri: Tombol Drawer Mobile + Breadcrumb --}}
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            {{-- Tombol Hamburger khusus layar HP / iPhone (< lg) --}}
            <button
                type="button"
                @click="sidebarOpen = true"
                class="w-10 h-10 -ml-1.5 rounded-xl text-slate-600 hover:bg-slate-100 active:bg-slate-200/70 flex items-center justify-center shrink-0 lg:hidden"
                aria-label="Buka menu navigasi"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>

            {{-- Breadcrumb: Ruang karyawan > Judul Halaman Aktif --}}
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 sm:gap-2.5 text-[13.5px] sm:text-[14.5px] min-w-0">
                <span class="hidden xs:inline sm:inline text-slate-400 font-normal whitespace-nowrap">
                    Ruang karyawan
                </span>

                <svg class="hidden xs:block sm:block w-3.5 h-3.5 text-slate-300 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>

                <h1 class="font-semibold text-[#1E293B] truncate">
                    {{ $title ?? 'Pengajuan' }}
                </h1>
            </nav>
        </div>

        {{-- Kanan: Lokasi Kantor + Divider + Lonceng Notifikasi + Profil --}}
        <div class="flex items-center gap-2.5 sm:gap-4 shrink-0">

            {{-- Indikator Lokasi (Tampil di tablet & desktop agar header iPhone tetap lega) --}}
            <div class="hidden md:flex items-center gap-2 text-[13.5px] font-medium text-slate-500">
                <svg class="w-[18px] h-[18px] text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.35-6-10a6 6 0 1112 0c0 4.65-6 10-6 10z" />
                    <circle cx="12" cy="11" r="2.2" />
                </svg>
                <span class="whitespace-nowrap">{{ $lokasiKantor }}</span>
            </div>

            {{-- Garis Pemisah Vertikal --}}
            <div class="hidden md:block h-7 w-px bg-slate-200/80"></div>

            {{-- Tombol Lonceng Notifikasi dengan Titik Oranye --}}
            <a
                href="{{ Route::has('karyawan.notifikasi.index') ? route('karyawan.notifikasi.index') : '#' }}"
                class="relative w-10 h-10 rounded-xl text-slate-500 hover:text-slate-700 hover:bg-slate-100/80 flex items-center justify-center transition-colors"
                aria-label="Notifikasi"
            >
                <svg class="w-[21px] h-[21px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>

                @if ($unreadNotifications > 0)
                    <span class="absolute top-2.5 right-2.5 w-2 h-2 rounded-full bg-[#F59E0B] ring-2 ring-white"></span>
                @endif
            </a>

            {{-- Dropdown Profil Pengguna --}}
            <div
                x-data="{ profileOpen: false }"
                @keydown.escape.window="profileOpen = false"
                class="relative"
            >
                <button
                    type="button"
                    @click="profileOpen = !profileOpen"
                    @click.outside="profileOpen = false"
                    class="flex items-center gap-3 py-1.5 px-1.5 sm:px-2 rounded-2xl hover:bg-slate-50 transition-colors text-left"
                >
                    @if ($user?->profile_photo_url)
                        <img
                            src="{{ $user->profile_photo_url }}"
                            alt="{{ $user->nama }}"
                            class="w-10 h-10 rounded-full object-cover border border-slate-200/80 shrink-0"
                        >
                    @else
                        <div class="w-10 h-10 rounded-full bg-[#EBF2FE] text-[#5584E5] text-xs font-bold flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </div>
                    @endif

                    <div class="hidden sm:block leading-tight">
                        <p class="text-[14px] font-bold text-[#1E293B] max-w-[170px] truncate">
                            {{ $user?->nama ?? 'Karyawan' }}
                        </p>
                        <p class="text-[12px] font-normal text-slate-400 mt-0.5">
                            Karyawan
                        </p>
                    </div>

                    <svg
                        :class="profileOpen ? 'rotate-180' : ''"
                        class="hidden sm:block w-4 h-4 text-slate-400 transition-transform duration-150 shrink-0"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                {{-- Menu Popover Profil --}}
                <div
                    x-show="profileOpen"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                    x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                    class="absolute right-0 mt-2 w-60 bg-white rounded-2xl shadow-lg shadow-slate-200/60 border border-slate-100 py-2 z-50"
                    style="display: none;"
                >
                    {{-- Info Ringkas Akun & Lokasi Kantor (berguna saat dibuka di HP) --}}
                    <div class="px-4 py-2.5 border-b border-slate-100">
                        <p class="text-sm font-bold text-[#1E293B] truncate">{{ $user?->nama }}</p>
                        <p class="text-xs text-slate-400 truncate mt-0.5">{{ $user?->email }}</p>
                        <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 text-[11px] font-medium text-slate-500 md:hidden">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.35-6-10a6 6 0 1112 0c0 4.65-6 10-6 10z" />
                                <circle cx="12" cy="11" r="2.2" />
                            </svg>
                            <span>{{ $lokasiKantor }}</span>
                        </div>
                    </div>

                    @if (Route::has('karyawan.profil.index'))
                        <a
                            href="{{ route('karyawan.profil.index') }}"
                            class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition-colors"
                        >
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5z" />
                            </svg>
                            <span>Profil Saya</span>
                        </a>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm text-rose-600 hover:bg-rose-50/70 text-left transition-colors"
                        >
                            <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</header>