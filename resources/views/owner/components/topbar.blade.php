@php
    $currentOwner = auth()->user();
    $currentOwnerName = $currentOwner?->nama ?: 'Owner';
@endphp

<header class="owner-topbar">
    <div class="owner-topbar-left">
        <button
            type="button"
            class="owner-icon-button"
            data-owner-sidebar-toggle
            aria-label="Buka atau tutup sidebar"
            aria-controls="owner-sidebar"
            aria-expanded="true"
        >
            <svg
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
            >
                <path d="M4 6h16M4 12h16M4 18h16"></path>
            </svg>
        </button>
    </div>

    <div class="owner-topbar-right">
        <a
            href="{{ route('owner.profil') }}"
            class="owner-topbar-profile owner-topbar-profile-link"
            aria-label="Buka halaman Kelola Profil"
        >
            <div class="owner-avatar">
                {{ mb_strtoupper(mb_substr($currentOwnerName, 0, 1)) }}
            </div>

            <div>
                <strong>{{ $currentOwnerName }}</strong>
                <small>{{ $currentOwner?->email }}</small>
            </div>
        </a>
    </div>
</header>
