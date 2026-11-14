
@php
    $menus = [
        [
            'label' => 'Beranda',
            'icon' => 'dashboard',
            'route' => 'admin.dashboard',
            'match' => 'admin.dashboard',
        ],
        [
            'label' => 'Karyawan',
            'icon' => 'users',
            'route' => 'admin.karyawan.index',
            'match' => 'admin.karyawan.*',
        ],
        [
            'label' => 'Pengajuan',
            'icon' => 'file-text',
            'route' => 'admin.pengajuan.index',
            'match' => 'admin.pengajuan.*',
        ],
        [
            'label' => 'Presensi',
            'icon' => 'calendar-check',
            'route' => 'admin.presensi.index',
            'match' => 'admin.presensi.*',
        ],
        [
            'label' => 'Rekap',
            'icon' => 'clipboard-check',
            'route' => 'admin.rekap.daily',
            'match' => 'admin.rekap.*',
        ],
        [
            'label' => 'Profil',
            'icon' => 'user',
            'route' => 'admin.profil.index',
            'match' => 'admin.profil.*',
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

        <div x-show="sidebarExpanded" x-cloak class="min-w-0">
            <p class="truncate text-sm font-bold text-slate-900">
                Presensi Pintar
            </p>

            <p class="text-xs text-slate-400">
                Panel Admin
            </p>
        </div>
    </div>

    {{-- Navigasi --}}
    <nav aria-label="Navigasi Admin" class="flex-1 space-y-1 px-3 py-5">
        @foreach ($menus as $menu)
            @php
                $available = \Illuminate\Support\Facades\Route::has($menu['route']);

                $active = request()->routeIs($menu['match']);

                $baseClass = 'flex h-11 items-center gap-3 rounded-lg text-sm font-medium transition-colors';

                $stateClass = $active
                    ? 'bg-blue-600 text-white'
                    : ($available
                        ? 'text-slate-600 hover:bg-slate-100'
                        : 'cursor-not-allowed text-slate-400');
            @endphp

            @if ($available)
                <a
                    href="{{ route($menu['route']) }}"
                    wire:navigate
                    @if ($active) aria-current="page" @endif
                    aria-label="{{ $menu['label'] }}"
                    class="{{ $baseClass }} {{ $stateClass }}"
                    x-bind:class="sidebarExpanded ? 'justify-start px-3' : 'justify-center px-2'"
                >
                    <x-ui.icon :name="$menu['icon']" />

                    <span x-show="sidebarExpanded" x-cloak class="truncate">
                        {{ $menu['label'] }}
                    </span>
                </a>
            @else
                <span
                    aria-disabled="true"
                    title="Halaman {{ $menu['label'] }} belum tersedia"
                    class="{{ $baseClass }} {{ $stateClass }}"
                    x-bind:class="sidebarExpanded ? 'justify-start px-3' : 'justify-center px-2'"
                >
                    <x-ui.icon :name="$menu['icon']" />

                    <span x-show="sidebarExpanded" x-cloak class="truncate">
                        {{ $menu['label'] }}
                    </span>
                </span>
            @endif
        @endforeach
    </nav>

    {{-- Profil Admin --}}
    <div class="border-t border-slate-100 p-3">
        <div
            class="flex items-center gap-3 rounded-lg p-2"
            x-bind:class="sidebarExpanded ? '' : 'justify-center'"
        >
            @if (!empty($adminIdentity['profile_photo_url']))
                <img
                    src="{{ $adminIdentity['profile_photo_url'] }}"
                    alt="Foto {{ $adminIdentity['name'] }}"
                    class="h-9 w-9 shrink-0 rounded-full object-cover"
                />
            @else
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-700 text-sm font-semibold text-white">
                    {{ $adminIdentity['initials'] }}
                </div>
            @endif

            <div x-show="sidebarExpanded" x-cloak class="min-w-0">
                <p class="truncate text-sm font-semibold text-slate-900">
                    {{ $adminIdentity['name'] }}
                </p>

                <p class="text-xs text-slate-500">
                    {{ $adminIdentity['position'] }}
                </p>
            </div>
        </div>

        {{-- Logout Confirmation --}}
        <div x-data class="mt-3">

            {{-- Tombol pembuka modal --}}
            <button
                type="button"
                x-on:click="$refs.logoutDialog.showModal()"
                aria-haspopup="dialog"
                aria-controls="logout-confirmation-dialog"
                title="Keluar dari akun"
                class="flex h-10 w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white text-sm font-medium text-red-600 transition-colors hover:border-red-200 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-500"
            >
                <x-ui.icon name="log-out" />

                <span x-show="sidebarExpanded" x-cloak>
                    Keluar
                </span>
            </button>

            {{-- Reuse modal existing --}}
            <x-ui.modal
                :open-on-mount="false"
                max-width="md"
                x-ref="logoutDialog"
                id="logout-confirmation-dialog"
                role="alertdialog"
                aria-labelledby="logout-confirmation-title"
                aria-describedby="logout-confirmation-description"
            >
                <div class="p-6">

                    {{-- Header Modal --}}
                    <div class="flex items-center gap-3">
                        <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
                            <x-ui.icon
                                name="log-out"
                                class="size-5"
                            />
                        </div>

                        <h2
                            id="logout-confirmation-title"
                            class="text-lg font-bold text-slate-900"
                        >
                            Keluar dari Akun?
                        </h2>
                    </div>

                    {{-- Deskripsi --}}
                    <p
                        id="logout-confirmation-description"
                        class="mt-4 text-sm leading-6 text-slate-600"
                    >
                        Apakah Anda yakin ingin keluar dari akun
                        Presensi Pintar? Anda perlu masuk kembali
                        untuk mengakses Dashboard Admin.
                    </p>

                    {{-- Form Logout --}}
                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                        class="mt-7 flex flex-wrap justify-end gap-3"
                    >
                        @csrf

                        {{-- Batal --}}
                        <x-ui.button
                            variant="outline"
                            size="sm"
                            autofocus
                            x-on:click="$refs.logoutDialog.close()"
                        >
                            Batal
                        </x-ui.button>

                        {{-- Konfirmasi Logout --}}
                        <x-ui.button
                            variant="danger"
                            size="sm"
                            type="submit"
                        >
                            <x-ui.icon
                                name="log-out"
                                class="size-4"
                            />

                            Ya, Keluar
                        </x-ui.button>
                    </form>
                </div>
            </x-ui.modal>
        </div>
    </div>
</aside>