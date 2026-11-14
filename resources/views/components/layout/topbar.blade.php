@php
    $nowWib = \Carbon\CarbonImmutable::now('Asia/Jakarta')->locale('id');
@endphp

<header class="flex h-[70px] shrink-0 items-center justify-between border-b border-slate-200 bg-white px-6 shadow-sm">
    <button
        type="button"
        x-on:click="sidebarExpanded = !sidebarExpanded"
        x-bind:aria-expanded="sidebarExpanded.toString()"
        x-bind:aria-label="sidebarExpanded ? 'Ciutkan sidebar' : 'Buka sidebar'"
        aria-controls="admin-sidebar"
        title="Buka / Ciutkan Sidebar"
        class="flex h-10 w-10 items-center justify-center rounded-lg text-slate-800 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
    >
        <x-ui.icon name="menu" class="h-6 w-6" />
    </button>

    <div class="flex items-center gap-5">
        <div class="hidden items-center gap-2 text-slate-600 md:flex">
            <x-ui.icon name="calendar" class="h-4 w-4" />
            <time datetime="{{ $nowWib->toDateString() }}" class="text-sm font-medium">
                {{ $nowWib->translatedFormat('l, j F Y') }}
            </time>
        </div>

        <a href="{{ route('admin.profil.index') }}" class="flex items-center gap-3 rounded-lg p-1.5 transition-colors hover:bg-slate-50" aria-label="Buka Profil Saya">
            <span class="hidden min-w-0 text-right sm:block">
                <span class="block max-w-36 truncate text-sm font-semibold text-slate-900">{{ $adminIdentity['name'] }}</span>
                <span class="block text-xs text-slate-500">{{ $adminIdentity['position'] }}</span>
            </span>
            @if (!empty($adminIdentity['profile_photo_url']))
                <img
                    src="{{ $adminIdentity['profile_photo_url'] }}"
                    alt="Foto {{ $adminIdentity['name'] }}"
                    class="h-10 w-10 shrink-0 rounded-full object-cover"
                />
            @else
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-600 text-sm font-semibold text-white">
                    {{ $adminIdentity['initials'] }}
                </span>
            @endif
        </a>
    </div>
</header>