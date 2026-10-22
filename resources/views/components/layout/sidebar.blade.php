
@php
    $menus = [
        [
            'label' => 'Beranda',
            'icon' => 'dashboard',
            'available' => true,
        ],
        [
            'label' => 'Karyawan',
            'icon' => 'users',
            'available' => false,
        ],
        [
            'label' => 'Pengajuan',
            'icon' => 'file-text',
            'available' => false,
        ],
        [
            'label' => 'Presensi',
            'icon' => 'calendar-check',
            'available' => false,
        ],
        [
            'label' => 'Profil',
            'icon' => 'user',
            'available' => false,
        ],
    ];
@endphp

<aside
    id="admin-sidebar"
    class="sticky top-0 flex h-screen shrink-0 flex-col overflow-hidden border-r border-slate-200 bg-white transition-[width] duration-200 ease-in-out"
    x-bind:class="sidebarExpanded ? 'w-56' : 'w-20'"
>
    {{-- Identitas Aplikasi --}}
    <div class="flex h-[70px] shrink-0 items-center gap-3 border-b border-slate-100 px-4">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-blue-600 text-[10px] font-semibold text-white">
            LOGO
        </div>

        <div
            x-show="sidebarExpanded"
            x-cloak
            class="min-w-0"
        >
            <p class="truncate text-sm font-bold text-slate-900">
                Presensi Pintar
            </p>

            <p class="text-xs text-slate-400">
                Panel Admin
            </p>
        </div>
    </div>

    {{-- Navigasi --}}
    <nav
        aria-label="Navigasi Admin"
        class="flex-1 space-y-1 px-3 py-5"
    >
        @foreach ($menus as $menu)
            <a
                @if ($menu['available'])
                    href="{{ route('admin.dashboard') }}"
                    aria-current="page"
                @else
                    aria-disabled="true"
                    title="Halaman sedang dikembangkan"
                @endif

                class="flex h-11 items-center gap-3 rounded-lg text-sm font-medium transition-colors
                    {{ $menu['available']
                        ? 'bg-blue-600 text-white'
                        : 'cursor-not-allowed text-slate-400' }}"

                x-bind:class="sidebarExpanded
                    ? 'justify-start px-3'
                    : 'justify-center px-2'"
            >
                <x-ui.icon :name="$menu['icon']" />

                <span
                    x-show="sidebarExpanded"
                    x-cloak
                    class="truncate"
                >
                    {{ $menu['label'] }}
                </span>
            </a>
        @endforeach
    </nav>

    {{-- Profil Admin --}}
    <div class="border-t border-slate-100 p-3">
        <div
            class="flex items-center gap-3 rounded-lg p-2"
            x-bind:class="sidebarExpanded ? '' : 'justify-center'"
        >
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-700 text-sm font-semibold text-white">
                A
            </div>

            <div
                x-show="sidebarExpanded"
                x-cloak
                class="min-w-0"
            >
                <p class="truncate text-sm font-semibold text-slate-900">
                    Admin
                </p>

                <p class="text-xs text-slate-500">
                    Administrator
                </p>
            </div>
        </div>

        {{-- Logout belum tersedia --}}
        <button
            type="button"
            disabled
            title="Tersedia setelah autentikasi dibuat"
            class="mt-3 flex h-10 w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg border border-slate-200 text-sm font-medium text-red-400 opacity-60"
        >
            <x-ui.icon name="log-out" />

            <span x-show="sidebarExpanded" x-cloak>
                Keluar
            </span>
        </button>
    </div>
</aside>
