
@php
    $nowWib = \Carbon\CarbonImmutable::now('Asia/Jakarta')
        ->locale('id');
@endphp

<header
    class="flex h-[70px] shrink-0 items-center justify-between
           border-b border-slate-200 bg-white px-6 shadow-sm"
>
    <button
        type="button"
        x-on:click="sidebarExpanded = !sidebarExpanded"
        x-bind:aria-expanded="sidebarExpanded.toString()"
        x-bind:aria-label="sidebarExpanded
            ? 'Ciutkan sidebar'
            : 'Buka sidebar'"
        aria-controls="admin-sidebar"
        title="Buka / Ciutkan Sidebar"
        class="flex h-10 w-10 items-center justify-center
               rounded-lg text-slate-800
               transition-colors hover:bg-slate-100
               focus-visible:outline-2
               focus-visible:outline-offset-2
               focus-visible:outline-blue-600"
    >
        <x-ui.icon name="menu" class="h-6 w-6" />
    </button>

    <div class="flex items-center gap-6">

        <div class="flex items-center gap-2 text-slate-600">
            <x-ui.icon
                name="calendar"
                class="h-4 w-4"
            />

            <time
                datetime="{{ $nowWib->toDateString() }}"
                class="text-sm font-medium"
            >
                {{ $nowWib->translatedFormat('l, j F Y') }}
            </time>
        </div>

        <button
            type="button"
            disabled
            aria-label="Profil Admin belum tersedia"
            title="Profil Admin belum tersedia"
            class="flex h-9 w-9 cursor-not-allowed
                   items-center justify-center rounded-full
                   bg-blue-800 text-white"
        >
            <x-ui.icon name="user" class="h-5 w-5" />
        </button>

    </div>
</header>
