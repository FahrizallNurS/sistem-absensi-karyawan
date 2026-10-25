<div
    class="mt-6 flex flex-col gap-4
           lg:flex-row lg:items-center
           lg:justify-between"
>
    {{-- Pencarian --}}
    <div class="relative w-full lg:max-w-xs">
        <label
            for="submission-search"
            class="sr-only"
        >
            Cari nama atau ID karyawan
        </label>

        <x-ui.icon
            name="search"
            class="pointer-events-none absolute
                   left-4 top-1/2 h-4 w-4
                   -translate-y-1/2 text-slate-400"
        />

        <input
            id="submission-search"
            type="search"
            wire:model.live.debounce.350ms="search"
            placeholder="Cari nama karyawan..."
            autocomplete="off"
            class="w-full rounded-xl border
                   border-slate-200 bg-white
                   py-3 pl-11 pr-4 text-sm
                   text-slate-800 outline-none
                   focus:border-blue-500
                   focus:ring-2 focus:ring-blue-100"
        />
    </div>

    {{-- Filter lanjutan belum diimplementasikan --}}
    <div class="flex flex-wrap items-center gap-3">
        <x-ui.button
            variant="outline"
            size="sm"
            :disabled="true"
            title="Filter kategori belum tersedia"
        >
            Semua Kategori
            <x-ui.icon
                name="chevron-down"
                class="h-4 w-4"
            />
        </x-ui.button>

        <x-ui.button
            variant="outline"
            size="sm"
            :disabled="true"
            title="Filter tanggal belum tersedia"
        >
            <x-ui.icon
                name="calendar"
                class="h-4 w-4"
            />

            Semua Tanggal

            <x-ui.icon
                name="chevron-down"
                class="h-4 w-4"
            />
        </x-ui.button>

        <x-ui.button
            variant="outline"
            size="sm"
            :disabled="true"
            title="Pengurutan belum tersedia"
        >
            <x-ui.icon
                name="clock"
                class="h-4 w-4"
            />

            Terlama

            <x-ui.icon
                name="chevron-down"
                class="h-4 w-4"
            />
        </x-ui.button>
    </div>
</div>
