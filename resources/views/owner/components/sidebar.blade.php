<aside id="owner-sidebar" class="owner-sidebar" aria-label="Navigasi Owner">
    <a href="{{ route('owner.dashboard') }}" class="owner-brand" title="Panel Owner">
        <span class="owner-brand-logo" aria-hidden="true">
            <img src="{{ asset('images/brand/logo-app.webp') }}?v=1" alt="" width="36" height="36" decoding="async" draggable="false" class="h-full w-full rounded-full object-contain">
        </span>

        <span>
            <span class="owner-brand-name">Presensi Pintar</span>
            <span class="owner-brand-subtitle">Panel Owner</span>
        </span>
    </a>

    <nav class="owner-sidebar-nav">
        <a
            href="{{ route('owner.dashboard') }}"
            title="Beranda"
            aria-label="Beranda"
            class="owner-nav-link {{ request()->routeIs('owner.dashboard') ? 'is-active' : '' }}"
            @if(request()->routeIs('owner.dashboard')) aria-current="page" @endif
        >
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7"></rect>
                <rect x="14" y="3" width="7" height="7"></rect>
                <rect x="3" y="14" width="7" height="7"></rect>
                <rect x="14" y="14" width="7" height="7"></rect>
            </svg>
            <span>Beranda</span>
        </a>

        <a
            href="{{ route('owner.presensi') }}"
            title="Pemantauan Presensi"
            aria-label="Pemantauan Presensi"
            class="owner-nav-link {{ request()->routeIs('owner.presensi*') ? 'is-active' : '' }}"
            @if(request()->routeIs('owner.presensi*')) aria-current="page" @endif
        >
            <svg class="h-5 w-5 shrink-0" xmlns="http://www.w3.org/2000/svg"
                width="24" height="24" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                <path d="M16 2v4M8 2v4M3 10h18"></path>
                <path d="m9 16 2 2 4-4"></path>
            </svg>
            <span>Pemantauan Presensi</span>
        </a>

        <a
            href="{{ route('owner.rekap', ['report' => 'daily']) }}"
            title="Rekap"
            aria-label="Rekap"
            class="owner-nav-link {{ request()->routeIs('owner.rekap') ? 'is-active' : '' }}"
            @if(request()->routeIs('owner.rekap')) aria-current="page" @endif
        >
            <svg class="h-5 w-5 shrink-0" xmlns="http://www.w3.org/2000/svg"
                width="24" height="24" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="4" y="4" width="16" height="18" rx="2"></rect>
                <rect x="8" y="2" width="8" height="4" rx="1"></rect>
                <path d="m9 14 2 2 4-4"></path>
            </svg>
            <span>Rekap</span>
        </a>

        <a
            href="{{ route('owner.karyawan') }}"
            title="Data Karyawan"
            aria-label="Data Karyawan"
            class="owner-nav-link {{ request()->routeIs('owner.karyawan*') ? 'is-active' : '' }}"
            @if(request()->routeIs('owner.karyawan*')) aria-current="page" @endif
        >
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                class="h-5 w-5 shrink-0" aria-hidden="true">
                <path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"></path>
                <path d="M14 2v5a1 1 0 0 0 1 1h5"></path>
                <path d="M16 22a4 4 0 0 0-8 0"></path>
                <circle cx="12" cy="15" r="3"></circle>
            </svg>
            <span>Data Karyawan</span>
        </a>

        <div class="owner-nav-group">
            <button
                type="button"
                class="owner-nav-link owner-nav-parent {{ request()->routeIs('owner.pengajuan') ? 'is-active' : '' }}"
                data-owner-submenu-toggle
                aria-controls="owner-subnav"
                title="Pengajuan"
                aria-label="Pengajuan"
                aria-expanded="true"
                @if(request()->routeIs('owner.pengajuan')) aria-current="page" @endif
            >
                <svg class="h-5 w-5 shrink-0" xmlns="http://www.w3.org/2000/svg"
                     width="24" height="24" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <path d="M14 2v6h6"></path>
                    <path d="M8 13h8M8 17h8"></path>
                </svg>
                <span>Pengajuan</span>
                <svg class="owner-nav-chevron" viewBox="0 0 24 24"
                     fill="none" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="m6 9 6 6 6-6"></path>
                </svg>
            </button>

            
            <div id="owner-subnav" class="owner-subnav">

                <a
                    href="{{ route('owner.pengajuan', ['type' => 'izin']) }}"
                    class="owner-subnav-link {{ request()->route('type') === 'izin' ? 'is-active' : '' }}"
                >
                    <span class="owner-subnav-dot"></span>
                    <span>Izin</span>
                </a>

                <a
                    href="{{ route('owner.pengajuan', ['type' => 'cuti']) }}"
                    class="owner-subnav-link {{ request()->route('type') === 'cuti' ? 'is-active' : '' }}"
                >
                    <span class="owner-subnav-dot"></span>
                    <span>Cuti</span>
                </a>

                <a
                    href="{{ route('owner.pengajuan', ['type' => 'lembur']) }}"
                    class="owner-subnav-link {{ request()->route('type') === 'lembur' ? 'is-active' : '' }}"
                >
                    <span class="owner-subnav-dot"></span>
                    <span>Lembur</span>
                </a>

                <a
                    href="{{ route('owner.pengajuan', ['type' => 'reimbursement']) }}"
                    class="owner-subnav-link {{ request()->route('type') === 'reimbursement' ? 'is-active' : '' }}"
                >
                    <span class="owner-subnav-dot"></span>
                    <span>Reimbursement</span>
                </a>

            </div>

        </div>

        <div class="owner-nav-divider"></div>
        
        <a
            href="{{ route('owner.admin') }}"
            title="Kelola Akun Admin"
            aria-label="Kelola Akun Admin"
            class="owner-nav-link {{ request()->routeIs('owner.admin*') ? 'is-active' : '' }}"
            @if(request()->routeIs('owner.admin*')) aria-current="page" @endif
        >
            <svg viewBox="0 0 24 24" fill="none"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round">
                <circle cx="9" cy="8" r="3"></circle>
                <path d="M3 19v-1a6 6 0 0 1 12 0v1"></path>
                <path d="M16 5a3 3 0 0 1 0 6M18 14a5 5 0 0 1 3 4v1"></path>
            </svg>
            <span>Kelola Akun Admin</span>
        </a>

        <a href="{{ route('owner.profil') }}"
            title="Kelola Profil"
            aria-label="Kelola Profil"
            class="owner-nav-link {{ request()->routeIs('owner.profil') ? 'is-active' : '' }}">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M20 21a8 8 0 0 0-16 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="1.7"/>
            </svg>
            <span>Kelola Profil</span>
        </a>
        
    </nav>

    {{-- Gunakan komponen status Wi-Fi yang sama dengan panel Admin. --}}
    <div x-data="{ get sidebarExpanded() { return !document.body.classList.contains('owner-sidebar-collapsed') } }">
        <livewire:admin.perangkat.wifi-status />
    </div>

    <div class="owner-sidebar-footer">
        <form
            action="{{ route('logout') }}"
            method="POST"
            class="owner-logout-form"
            id="owner-logout-form"
        >
            @csrf

            <button
                type="button"
                class="owner-logout"
                data-owner-logout-open
                aria-label="Keluar dari akun Owner"
                title="Keluar"
            >
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-log-out preview-icon"><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/></svg>

                <span>Keluar</span>
            </button>
        </form>
    </div>





</aside>

    <div
        class="owner-logout-modal"
        data-owner-logout-modal
        role="presentation"
        hidden
    >
        <div
            class="owner-logout-backdrop"
            aria-hidden="true"
        ></div>

        <div
            class="owner-logout-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="owner-logout-dialog-title"
        >
            <div class="owner-logout-dialog-header">
                <span class="owner-logout-dialog-icon" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-log-out preview-icon"><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/></svg>
                </span>
                <h2 id="owner-logout-dialog-title">Keluar dari Akun?</h2>
            </div>

            <div class="owner-logout-dialog-body">
                <p>Apakah Anda yakin ingin keluar dari akun Presensi Pintar? Anda perlu masuk kembali untuk mengakses Panel Owner.</p>

                <div class="owner-logout-dialog-actions">
                    <button
                        type="button"
                        class="owner-logout-cancel"
                        data-owner-logout-cancel
                    >
                        Batal
                    </button>

                    <button
                        type="button"
                        class="owner-logout-confirm"
                        data-owner-logout-confirm
                    >
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-log-out preview-icon"><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/></svg>
                        <span>Ya, Keluar</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
