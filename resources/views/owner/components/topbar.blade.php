@php
    $currentOwner = auth()->user();
    $currentOwnerName = $currentOwner?->nama ?: 'Owner';
    $nowWib = \Carbon\CarbonImmutable::now('Asia/Jakarta')->locale('id');
    $currentOwnerPhotoUrl = $currentOwner?->profil_foto_path
        ? route('owner.profil.photo', ['v' => $currentOwner->updated_at?->timestamp])
        : null;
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
        <div class="owner-topbar-date">
            <x-ui.icon name="calendar" class="h-4 w-4" />
            <time datetime="{{ $nowWib->toDateString() }}">
                {{ $nowWib->translatedFormat('l, j F Y') }}
            </time>
        </div>

        <a
            href="{{ route('owner.profil') }}"
            class="owner-topbar-profile owner-topbar-profile-link"
            aria-label="Buka halaman Kelola Profil"
        >
            <div class="owner-avatar" data-owner-avatar>
                @if ($currentOwnerPhotoUrl)
                    <img data-owner-avatar-photo src="{{ $currentOwnerPhotoUrl }}" alt="" aria-hidden="true">
                    <span data-owner-avatar-initial hidden>{{ mb_strtoupper(mb_substr($currentOwnerName, 0, 1)) }}</span>
                @else
                    <img data-owner-avatar-photo src="" alt="" aria-hidden="true" hidden>
                    <span data-owner-avatar-initial>{{ mb_strtoupper(mb_substr($currentOwnerName, 0, 1)) }}</span>
                @endif
            </div>

            <div>
                <strong>{{ $currentOwnerName }}</strong>
                <small>{{ $currentOwner?->email }}</small>
            </div>
        </a>
    </div>
</header>
