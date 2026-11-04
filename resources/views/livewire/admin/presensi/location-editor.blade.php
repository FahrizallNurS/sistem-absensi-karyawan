<div class="w-full">
    <x-ui.breadcrumb :items="[
        [
            'label' => 'Presensi',
            'url' => route('admin.presensi.index'),
        ],
        [
            'label' => 'Lokasi Kantor',
            'url' => route('admin.presensi.locations'),
        ],
        [
            'label' => $isEditing
                ? 'Edit Lokasi'
                : 'Tambah Lokasi',
        ],
    ]" />

    <header class="mt-5">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">
            {{ $isEditing
                ? 'Edit Lokasi Kantor'
                : 'Tambah Lokasi Kantor' }}
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            {{ $isEditing
                ? 'Perbarui informasi kantor dan radius presensi mobile.'
                : 'Daftarkan lokasi kantor dan tentukan area untuk presensi mobile.' }}
        </p>
    </header>

    <form wire:submit="save" class="mt-7">
        <div
            class="grid items-stretch gap-6
                   lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]"
        >
            <x-presensi.location-information-form
                :coordinates="$coordinates"
            />

            <x-presensi.location-map
                :latitude="$coordinates['latitude']"
                :longitude="$coordinates['longitude']"
                :radius="$radius"
                :default-latitude="config('attendance.map.default_latitude')"
                :default-longitude="config('attendance.map.default_longitude')"
                :zoom="config('attendance.map.zoom')"
                :auto-locate="! $isEditing"
            />
        </div>

        <footer
            class="mt-8 flex justify-end gap-3
                   border-t border-slate-200 pt-5"
        >
            <x-ui.button
                variant="outline"
                :href="route('admin.presensi.locations')"
            >
                Batal
            </x-ui.button>

            <x-ui.button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                <x-ui.icon name="save" class="h-4 w-4" />

                <span wire:loading.remove wire:target="save">
                    Simpan Lokasi
                </span>

                <span wire:loading wire:target="save">
                    Menyimpan...
                </span>
            </x-ui.button>
        </footer>
    </form>
</div>
