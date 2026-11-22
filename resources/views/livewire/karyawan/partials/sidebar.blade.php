@php
    $user = auth()->user();

    $kodeKaryawan = $user?->karyawan?->kode_karyawan
        ?? $user?->karyawan?->nip
        ?? 'KRY-' . str_pad((string) ($user?->karyawan?->id ?? $user?->id ?? 1), 4, '0', STR_PAD_LEFT);

    $initials = collect(explode(' ', trim($user->nama ?? 'K')))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    // Status aktif tiap menu
    $isBeranda    = request()->routeIs('karyawan.beranda.index');
    $isRiwayat    = request()->routeIs('karyawan.riwayat.*');
    $isPengajuan  = request()->routeIs('karyawan.pengajuan.*');
    $isNotifikasi = request()->routeIs('karyawan.notifikasi.*');
    $isProfil     = request()->routeIs('karyawan.profil.*');

    // Placeholder jumlah notifikasi belum dibaca (terhubung otomatis saat modul notifikasi tim siap)
    $unreadNotifications = $unreadNotifications ?? 1;
@endphp

{{-- =======================================================================
1. SIDEBAR DESKTOP (Tampil pada layar >= 1024px / lg)
     ======================================================================= --}}
<aside class="hidden lg:flex fixed inset-y-0 left-0 z-40 w-[272px] h-dvh bg-white border-r border-slate-100 flex-col justify-between">
    {{-- Bagian Atas: Brand + Menu Utama --}}
    <div class="flex-1 flex flex-col min-h-0 overflow-y-auto px-5 pt-7 pb-4">

        {{-- Brand Header: hadir. RUANG KARYAWAN --}}
        <a
            href="{{ Route::has('karyawan.beranda.index') ? route('karyawan.beranda.index') : route('karyawan.pengajuan.index') }}"
            class="flex items-center gap-3.5 px-1 mb-9 group"
        >
            <div class="w-11 h-11 rounded-[14px] bg-[#638CE8] text-white flex items-center justify-center shrink-0 shadow-xs transition-transform duration-150 group-hover:scale-[1.02]">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M7 21H5a2 2 0 01-2-2v-2m14 4h2a2 2 0 002-2v-2" />
                    <rect x="8.5" y="8.5" width="7" height="7" rx="1.5" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>

            <div>
                <div class="flex items-baseline leading-none">
                    <span class="text-[26px] font-extrabold tracking-tight text-[#1E293B]">hadir</span>
                    <span class="text-[26px] font-extrabold leading-none text-[#638CE8]">.</span>
                </div>
                <p class="mt-1 text-[10px] font-semibold uppercase tracking-[0.22em] text-slate-400">
                    RUANG KARYAWAN
                </p>
            </div>
        </a>

        <p class="px-3 mb-3 text-[11px] font-semibold uppercase tracking-[0.16em] text-slate-400">
            MENU UTAMA
        </p>

        <nav class="space-y-1.5" aria-label="Navigasi Desktop Karyawan">
            {{-- 1. Beranda --}}
            <a
                href="{{ Route::has('karyawan.beranda.index') ? route('karyawan.beranda.index') : '#' }}"
                class="min-h-[46px] flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[14.5px] transition-colors {{ $isBeranda ? 'bg-[#EBF2FE] text-[#5584E5] font-semibold' : 'text-slate-500 font-medium hover:bg-slate-50 hover:text-slate-800' }}"
            >
                <svg class="w-[21px] h-[21px] shrink-0 {{ $isBeranda ? 'text-[#5584E5]' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z" />
                </svg>
                <span>Beranda</span>
            </a>

            {{-- 2. Riwayat Presensi --}}
            <a
                href="{{ Route::has('karyawan.riwayat.index') ? route('karyawan.riwayat.index') : '#' }}"
                class="min-h-[46px] flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[14.5px] transition-colors {{ $isRiwayat ? 'bg-[#EBF2FE] text-[#5584E5] font-semibold' : 'text-slate-500 font-medium hover:bg-slate-50 hover:text-slate-800' }}"
            >
                <svg class="w-[21px] h-[21px] shrink-0 {{ $isRiwayat ? 'text-[#5584E5]' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                </svg>
                <span>Riwayat Presensi</span>
            </a>

            {{-- 3. Pengajuan (Membuka Popup Pilihan Pengajuan) --}}
            <button
                type="button"
                @click="pengajuanModalOpen = true"
                :class="(pengajuanModalOpen || {{ $isPengajuan ? 'true' : 'false' }}) ? 'bg-[#EBF2FE] text-[#5584E5] font-semibold' : 'text-slate-500 font-medium hover:bg-slate-50 hover:text-slate-800'"
                class="w-full min-h-[46px] flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[14.5px] transition-colors text-left"
            >
                <svg
                    :class="(pengajuanModalOpen || {{ $isPengajuan ? 'true' : 'false' }}) ? 'text-[#5584E5]' : 'text-slate-400'"
                    class="w-[21px] h-[21px] shrink-0"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    viewBox="0 0 24 24"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5M9 13h6M9 17h4" />
                </svg>
                <span>Pengajuan</span>
            </button>

            {{-- 4. Notifikasi --}}
            <a
                href="{{ Route::has('karyawan.notifikasi.index') ? route('karyawan.notifikasi.index') : '#' }}"
                class="min-h-[46px] flex items-center justify-between px-3.5 py-3 rounded-2xl text-[14.5px] transition-colors {{ $isNotifikasi ? 'bg-[#EBF2FE] text-[#5584E5] font-semibold' : 'text-slate-500 font-medium hover:bg-slate-50 hover:text-slate-800' }}"
            >
                <span class="flex items-center gap-3.5">
                    <svg class="w-[21px] h-[21px] shrink-0 {{ $isNotifikasi ? 'text-[#5584E5]' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span>Notifikasi</span>
                </span>

                @if ($unreadNotifications > 0)
                    <span class="min-w-[24px] h-6 px-2 rounded-md text-xs font-semibold inline-flex items-center justify-center {{ $isNotifikasi ? 'bg-[#DCE8FD] text-[#5584E5]' : 'bg-[#EEF2F7] text-slate-500' }}">
                        {{ $unreadNotifications }}
                    </span>
                @endif
            </a>

            {{-- 5. Profil --}}
            <a
                href="{{ Route::has('karyawan.profil.index') ? route('karyawan.profil.index') : '#' }}"
                class="min-h-[46px] flex items-center gap-3.5 px-3.5 py-3 rounded-2xl text-[14.5px] transition-colors {{ $isProfil ? 'bg-[#EBF2FE] text-[#5584E5] font-semibold' : 'text-slate-500 font-medium hover:bg-slate-50 hover:text-slate-800' }}"
            >
                <svg class="w-[21px] h-[21px] shrink-0 {{ $isProfil ? 'text-[#5584E5]' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5z" />
                </svg>
                <span>Profil</span>
            </a>
        </nav>
    </div>

    {{-- Bagian Bawah: Status IoT & Kartu Profil --}}
    <div class="px-5 pt-2 pb-5 bg-white">
        <div class="rounded-2xl bg-[#F8FAFC] border border-slate-200/75 px-3.5 py-3 flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl text-[#638CE8] flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M7 21H5a2 2 0 01-2-2v-2m14 4h2a2 2 0 002-2v-2" />
                    <rect x="8.5" y="8.5" width="7" height="7" rx="1.2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </div>
            <div class="min-w-0">
                <p class="text-[12.5px] font-semibold text-slate-700 leading-snug truncate">
                    Terhubung dengan IoT
                </p>
                <div class="mt-0.5 flex items-center gap-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#638CE8] shrink-0"></span>
                    <span class="text-[11px] text-slate-400 truncate">Perangkat kantor aktif</span>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-100 my-3.5"></div>

        <a
            href="{{ Route::has('karyawan.profil.index') ? route('karyawan.profil.index') : '#' }}"
            class="flex items-center justify-between gap-3 p-1.5 -mx-1.5 rounded-xl hover:bg-slate-50 transition-colors group"
        >
            <div class="flex items-center gap-3 min-w-0">
                @if ($user?->profile_photo_url)
                    <img
                        src="{{ $user->profile_photo_url }}"
                        alt="{{ $user->nama }}"
                        class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0"
                    >
                @else
                    <div class="w-10 h-10 rounded-full bg-[#EBF2FE] text-[#5584E5] text-xs font-bold flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                @endif

                <div class="min-w-0">
                    <p class="text-[13.5px] font-bold text-slate-800 truncate group-hover:text-[#5584E5] transition-colors">
                        {{ $user?->nama ?? 'Karyawan' }}
                    </p>
                    <p class="text-[11px] text-slate-400 truncate mt-0.5">
                        {{ $kodeKaryawan }} &middot; Karyawan
                    </p>
                </div>
            </div>

            <svg class="w-4 h-4 text-slate-400 shrink-0 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
        </a>
    </div>
</aside>

{{-- =======================================================================
2. BOTTOM NAVIGATION BAR MOBILE (Tampil pada layar < 1024px / HP & iPhone)
     ======================================================================= --}}
@unless (request()->routeIs('karyawan.pengajuan.create'))
<nav
    aria-label="Navigasi Bawah Karyawan"
    class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white/95 backdrop-blur-md border-t border-slate-100 shadow-[0_-4px_20px_-4px_rgba(15,23,42,0.06)] pt-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] pl-[max(0.5rem,env(safe-area-inset-left))] pr-[max(0.5rem,env(safe-area-inset-right))]"
>
    <div class="max-w-md mx-auto grid grid-cols-5 items-stretch gap-1">

        {{-- 1. Beranda --}}
        <a
            href="{{ Route::has('karyawan.beranda.index') ? route('karyawan.beranda.index') : '#' }}"
            class="min-h-[62px] flex flex-col items-center justify-center rounded-2xl px-1 py-1.5 transition-colors {{ $isBeranda ? 'bg-[#EBF2FE] text-[#5584E5] font-semibold' : 'text-slate-400 hover:text-slate-600 font-medium' }}"
        >
            <svg class="w-[22px] h-[22px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z" />
            </svg>
            <span class="mt-1 text-[10.5px] leading-tight text-center tracking-tight">
                Beranda
            </span>
        </a>

        {{-- 2. Riwayat Presensi --}}
        <a
            href="{{ Route::has('karyawan.riwayat.index') ? route('karyawan.riwayat.index') : '#' }}"
            class="min-h-[62px] flex flex-col items-center justify-center rounded-2xl px-1 py-1.5 transition-colors {{ $isRiwayat ? 'bg-[#EBF2FE] text-[#5584E5] font-semibold' : 'text-slate-400 hover:text-slate-600 font-medium' }}"
        >
            <svg class="w-[22px] h-[22px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
            </svg>
            <span class="mt-1 text-[10.5px] leading-[1.15] text-center tracking-tight">
                Riwayat<br>Presensi
            </span>
        </a>

        {{-- 3. Pengajuan (Membuka Bottom Sheet Pilihan Pengajuan) --}}
        <button
            type="button"
            @click="pengajuanModalOpen = true"
            :class="(pengajuanModalOpen || {{ $isPengajuan ? 'true' : 'false' }}) ? 'bg-[#EBF2FE] text-[#5584E5] font-semibold' : 'text-slate-400 hover:text-slate-600 font-medium'"
            class="min-h-[62px] flex flex-col items-center justify-center rounded-2xl px-1 py-1.5 transition-colors"
        >
            <svg class="w-[22px] h-[22px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5M9 13h6M9 17h4" />
            </svg>
            <span class="mt-1 text-[10.5px] leading-tight text-center tracking-tight">
                Pengajuan
            </span>
        </button>

        {{-- 4. Notifikasi + Titik Oranye --}}
        <a
            href="{{ Route::has('karyawan.notifikasi.index') ? route('karyawan.notifikasi.index') : '#' }}"
            class="min-h-[62px] flex flex-col items-center justify-center rounded-2xl px-1 py-1.5 transition-colors {{ $isNotifikasi ? 'bg-[#EBF2FE] text-[#5584E5] font-semibold' : 'text-slate-400 hover:text-slate-600 font-medium' }}"
        >
            <span class="relative inline-flex">
                <svg class="w-[22px] h-[22px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>

                @if ($unreadNotifications > 0)
                    <span class="absolute -top-0.5 right-0 w-2 h-2 rounded-full bg-[#F59E0B] ring-2 {{ $isNotifikasi ? 'ring-[#EBF2FE]' : 'ring-white' }}"></span>
                @endif
            </span>
            <span class="mt-1 text-[10.5px] leading-tight text-center tracking-tight">
                Notifikasi
            </span>
        </a>

       {{-- 5. Profil --}}
        <a
            href="{{ Route::has('karyawan.profil.index') ? route('karyawan.profil.index') : '#' }}"
            class="min-h-[62px] flex flex-col items-center justify-center rounded-2xl px-1 py-1.5 transition-colors {{ $isProfil ? 'bg-[#EBF2FE] text-[#5584E5] font-semibold' : 'text-slate-400 hover:text-slate-600 font-medium' }}"
        >
            <svg class="w-[22px] h-[22px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 12a4 4 0 100-8 4 4 0 000 8zm0 2c-4.4 0-8 2.2-8 5v1h16v-1c0-2.8-3.6-5-8-5z" />
            </svg>
            <span class="mt-1 text-[10.5px] leading-tight text-center tracking-tight">
                Profil
            </span>
        </a>

    </div>
</nav>
@endunless
