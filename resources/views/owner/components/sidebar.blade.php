<aside id="owner-sidebar" class="owner-sidebar" aria-label="Navigasi Owner">
    <a href="{{ route('owner.dashboard') }}" class="owner-brand" title="Panel Owner">
        <span class="owner-brand-logo" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"
                 width="22" height="22">
                <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                <path d="M8 4V2.5M16 4V2.5M7 10h10M8 14h3M8 17h6"></path>
            </svg>
        </span>

        <span>
            <span class="owner-brand-name">Sistem Presensi</span>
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
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="M12 7v5l3 2"></path>
            </svg>
            <span>Pemantauan Presensi</span>
        </a>

        <a
            href="{{ route('owner.karyawan') }}"
            title="Data Karyawan"
            aria-label="Data Karyawan"
            class="owner-nav-link {{ request()->routeIs('owner.karyawan*') ? 'is-active' : '' }}"
            @if(request()->routeIs('owner.karyawan*')) aria-current="page" @endif
        >
            <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round">
                <rect x="4" y="5" width="16" height="16" rx="2"></rect>
                <path d="M9 5V3h6v2M8 11h8M8 15h5"></path>
                <circle cx="12" cy="9" r="0.5"></circle>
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
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                    <path d="M8 4v4h8V4M8 13h8M8 16h5"></path>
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
