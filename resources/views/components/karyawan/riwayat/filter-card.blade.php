@props([
    'statusOptions',
])

<section
    aria-labelledby="filter-riwayat-title"
    class="rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-6"
>
    <div class="flex items-start gap-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
            <x-ui.icon name="calendar-check" class="h-5 w-5" />
        </span>

        <div>
            <h2 id="filter-riwayat-title" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                Filter riwayat presensi
            </h2>
            <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                Pilih periode dan status untuk menemukan catatan yang kamu cari.
            </p>
        </div>
    </div>

    {{-- Nilai form hanya draf; baru berlaku setelah "Terapkan filter". --}}
    <form wire:submit="applyFilters" class="mt-5">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 xl:grid-cols-[1fr_1fr_auto] xl:items-end">

            <x-karyawan.riwayat.month-field
                id="filter-month"
                label="Periode"
                wire:model="filterMonth"
            />

            <x-karyawan.riwayat.select-field
                id="filter-status"
                label="Status presensi"
                wire:model="filterStatus"
                :options="$statusOptions"
                placeholder="Semua status"
            />

            <div class="flex gap-3 sm:col-span-2 xl:col-span-1">
                <x-ui.button
                    type="button"
                    variant="outline"
                    wire:click="clearFilters"
                    class="h-11 flex-1 xl:flex-none"
                >
                    <x-ui.icon name="rotate-ccw" class="h-4 w-4" />
                    Reset
                </x-ui.button>

                <x-ui.button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="applyFilters"
                    class="h-11 flex-[2] xl:flex-none"
                >
                    Terapkan filter
                </x-ui.button>
            </div>
        </div>
    </form>

    <p class="mt-4 text-[11px] leading-relaxed text-slate-400 sm:text-xs">
        Periode dan status diterapkan bersamaan setelah kamu menekan Terapkan filter.
    </p>
</section>