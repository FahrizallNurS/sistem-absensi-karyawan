@props([
    'jenis' => 'semua',
    'startDate' => '',
    'endDate' => '',
    'sort' => 'terlama',
    'hasActiveFilters' => false,
])

<div
    class="mt-6 flex flex-col gap-4
           xl:flex-row xl:items-center
           xl:justify-between"
>
    {{-- Pencarian --}}
    <div class="relative w-full xl:max-w-xs">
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
            placeholder="Cari nama atau ID karyawan..."
            autocomplete="off"
            class="w-full rounded-xl border
                   border-slate-200 bg-white
                   py-3 pl-11 pr-4 text-sm
                   text-slate-800 outline-none
                   focus:border-blue-500
                   focus:ring-2 focus:ring-blue-100"
        />
    </div>

    {{-- Filter Kategori, Tanggal, dan Urutan --}}
    <div class="flex flex-wrap items-center gap-3">
        <div class="relative">
            <label for="submission-type" class="sr-only">
                Filter kategori pengajuan
            </label>

            <x-ui.icon
                name="file-text"
                class="pointer-events-none absolute
                       left-3.5 top-1/2 h-4 w-4
                       -translate-y-1/2 text-slate-400"
            />

            <select
                id="submission-type"
                wire:model.live="jenis"
                class="cursor-pointer appearance-none rounded-xl
                       border border-slate-200 bg-white
                       py-3 pl-10 pr-9 text-sm text-slate-700
                       outline-none transition
                       focus:border-blue-500
                       focus:ring-2 focus:ring-blue-100"
            >
                <option value="semua">Semua Kategori</option>

                @foreach (\App\Enums\JenisPengajuan::cases() as $type)
                    <option value="{{ $type->value }}">
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>

            <x-ui.icon
                name="chevron-down"
                class="pointer-events-none absolute
                       right-3 top-1/2 h-4 w-4
                       -translate-y-1/2 text-slate-400"
            />
        </div>

        <div
            wire:ignore
            x-data="submissionDateRange({
                start: @js($startDate),
                end: @js($endDate)
            })"
            x-on:submission-date-reset.window="reset()"
            class="relative"
        >
            <x-ui.icon
                name="calendar"
                class="pointer-events-none absolute
                       left-3.5 top-1/2 z-10 h-4 w-4
                       -translate-y-1/2 text-slate-400"
            />

            <input
                x-ref="input"
                type="text"
                readonly
                autocomplete="off"
                aria-label="Filter rentang tanggal pengajuan"
                placeholder="Pilih rentang tanggal"
                class="w-full min-w-[220px] cursor-pointer
                       rounded-xl border border-slate-200
                       bg-white py-3 pl-10 pr-10 text-sm
                       text-slate-700 outline-none
                       focus:border-blue-500
                       focus:ring-2 focus:ring-blue-100"
            />

            <button
                type="button"
                x-show="hasSelection"
                x-cloak
                x-on:click="clear()"
                aria-label="Hapus rentang tanggal"
                class="absolute right-2.5 top-1/2 z-10 flex
                       h-6 w-6 -translate-y-1/2 items-center
                       justify-center rounded-md text-slate-400
                       hover:bg-slate-100 hover:text-slate-600"
            >
                <x-ui.icon name="x" class="h-3.5 w-3.5" />
            </button>
        </div>

        <div class="relative">
            <label for="submission-sort" class="sr-only">
                Urutan pengajuan
            </label>

            <x-ui.icon
                name="clock"
                class="pointer-events-none absolute
                       left-3.5 top-1/2 h-4 w-4
                       -translate-y-1/2 text-slate-400"
            />

            <select
                id="submission-sort"
                wire:model.live="sort"
                class="cursor-pointer appearance-none rounded-xl
                       border border-slate-200 bg-white
                       py-3 pl-10 pr-9 text-sm text-slate-700
                       outline-none transition
                       focus:border-blue-500
                       focus:ring-2 focus:ring-blue-100"
            >
                <option value="terlama">Terlama</option>
                <option value="terbaru">Terbaru</option>
            </select>

            <x-ui.icon
                name="chevron-down"
                class="pointer-events-none absolute
                       right-3 top-1/2 h-4 w-4
                       -translate-y-1/2 text-slate-400"
            />
        </div>

        @if ($hasActiveFilters)
            <x-ui.button
                variant="outline"
                size="sm"
                wire:click="clearFilters"
            >
                <x-ui.icon name="rotate-ccw" class="h-4 w-4" />

                Reset
            </x-ui.button>
        @endif
    </div>
</div>
