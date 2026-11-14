<div class="w-full">
    @php($activeLocationName = $activeLocation?->nama_kantor ?? 'Belum ditentukan')
    <section aria-label="Lokasi presensi seluler" class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3.5">
        <div class="flex items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                <x-ui.icon name="map-pin" class="h-5 w-5" />
            </span>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs text-slate-500">Lokasi Presensi Seluler Aktif:</span>
                <span class="text-sm font-semibold text-slate-800">{{ $activeLocationName }}</span>
            </div>
        </div>
        <span @class([
            'inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-medium',
            'border-emerald-200 bg-emerald-50 text-emerald-700' => $activeLocation !== null,
            'border-slate-200 bg-slate-100 text-slate-600' => $activeLocation === null,
        ])>
            <span @class([
                'h-1.5 w-1.5 rounded-full',
                'bg-emerald-500' => $activeLocation !== null,
                'bg-slate-400' => $activeLocation === null,
            ]) aria-hidden="true"></span>
            {{ $activeLocation !== null ? 'Aktif' : 'Belum ditentukan' }}
        </span>
    </section>

    @if ($locationNotice)
        <div
            role="{{ $locationNoticeTone === 'error' ? 'alert' : 'status' }}"
            aria-live="polite"
            @class([
                'mt-6 rounded-xl border px-4 py-3 text-sm',
                'border-emerald-200 bg-emerald-50 text-emerald-800' => $locationNoticeTone === 'success',
                'border-red-200 bg-red-50 text-red-800' => $locationNoticeTone === 'error',
            ])
        >{{ $locationNotice }}</div>
    @endif

    @if ($showLocationForm)
        <form wire:submit="saveLocation" class="mt-7">
            <header class="mb-5">
                <h2 class="m-0 text-xl font-bold tracking-tight text-slate-900">
                    {{ $form->locationId ? 'Ubah Lokasi Kantor' : 'Tambah Lokasi Kantor' }}
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $form->locationId
                        ? 'Perbarui informasi kantor dan radius presensi seluler.'
                        : 'Daftarkan lokasi kantor dan tentukan area untuk presensi seluler.' }}
                </p>
            </header>

            <div class="grid items-stretch gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                <x-presensi.location-information-form :coordinates="$coordinates" />

                <x-presensi.location-map
                    :latitude="$coordinates['latitude']"
                    :longitude="$coordinates['longitude']"
                    :radius="$radius"
                    :default-latitude="config('attendance.map.default_latitude')"
                    :default-longitude="config('attendance.map.default_longitude')"
                    :zoom="config('attendance.map.zoom')"
                    :auto-locate="$form->locationId === null"
                />
            </div>

            <footer class="mt-8 flex justify-end gap-3 border-t border-slate-200 pt-5">
                <x-ui.button variant="outline" wire:click="cancelLocationForm" type="button">
                    Batal
                </x-ui.button>

                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="saveLocation" class="owner-location-primary-button">
                    <x-ui.icon name="save" class="h-4 w-4" />
                    <span wire:loading.remove wire:target="saveLocation">Simpan Lokasi</span>
                    <span wire:loading wire:target="saveLocation">Menyimpan...</span>
                </x-ui.button>
            </footer>
        </form>
    @endif

    <div class="mt-10 grid grid-cols-1 items-stretch gap-6 lg:grid-cols-2">
        @forelse ($locations as $location)
            @php($active = $location->is_active)
            <article
                wire:key="owner-office-{{ $location->id }}"
                @class([
                    'flex min-h-72 flex-col rounded-2xl border bg-white p-6 shadow-sm',
                    'border-emerald-200' => $active,
                    'border-slate-300' => ! $active,
                ])
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span @class([
                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-full',
                            'bg-emerald-50 text-emerald-600' => $active,
                            'bg-slate-200 text-slate-500' => ! $active,
                        ])>
                            <x-ui.icon name="building-2" class="h-5 w-5" />
                        </span>

                        <h2 class="break-words text-lg font-bold text-slate-900">
                            {{ $location->nama_kantor }}
                        </h2>
                    </div>

                    <x-ui.badge :tone="$active ? 'success' : 'neutral'" class="shrink-0 gap-2">
                        <span @class([
                            'h-1.5 w-1.5 rounded-full',
                            'bg-emerald-500' => $active,
                            'bg-slate-400' => ! $active,
                        ]) aria-hidden="true"></span>
                        {{ $active ? 'Aktif' : 'Tersimpan' }}
                    </x-ui.badge>
                </div>

                <div class="mt-6 flex items-start gap-2 text-xs leading-6 text-slate-500">
                    <x-ui.icon name="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
                    <p class="min-w-0 break-words">{{ $location->alamat ?: 'Alamat belum diisi' }}</p>
                </div>

                <div class="mt-auto pt-7">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50 px-4 py-3 text-xs">
                        <span class="text-slate-500">Radius Presensi Seluler</span>
                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-800">
                            <x-ui.icon name="target" class="h-4 w-4 text-blue-600" />
                            {{ number_format($location->radius_meter ?? 0, 0, ',', '.') }} meter
                        </span>
                    </div>

                    <div class="mt-5 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
                        <x-ui.button
                            variant="outline"
                            size="sm"
                            class="text-red-600 hover:bg-red-50"
                            :disabled="! $location->isDeletable()"
                            :title="$location->isDeletable() ? null : 'Lokasi aktif tidak dapat dihapus'"
                            wire:click="requestLocationDeletion({{ $location->id }})"
                        >
                            Hapus
                        </x-ui.button>

                        <x-ui.button
                            variant="outline"
                            size="sm"
                            wire:click="beginEditLocation({{ $location->id }})"
                        >
                            <x-ui.icon name="square-pen" class="h-4 w-4" />
                            Ubah Lokasi
                        </x-ui.button>

                        @if ($active)
                            <x-ui.button
                                variant="outline"
                                size="sm"
                                disabled
                                title="Pilih lokasi lain untuk mengganti lokasi aktif"
                            >
                                Lokasi Aktif
                            </x-ui.button>
                        @else
                            <x-ui.button
                                variant="success"
                                size="sm"
                                wire:click="requestLocationActivation({{ $location->id }})"
                            >
                                Aktifkan
                            </x-ui.button>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <p class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                Belum ada lokasi kantor. Klik <strong>Tambah Lokasi</strong> untuk memulai.
            </p>
        @endforelse
    </div>

    @if ($activationTarget)
        <x-presensi.location-confirm-modal title="Aktifkan Lokasi Kantor?" confirm-label="Ya, Aktifkan">
            <strong>{{ $activationTarget->nama_kantor }}</strong>
            akan menggantikan <strong>{{ $activeLocation?->nama_kantor ?? 'lokasi sebelumnya' }}</strong>
            sebagai satu-satunya lokasi presensi seluler aktif untuk semua karyawan.
        </x-presensi.location-confirm-modal>
    @endif

    @if ($deletionTarget)
        <x-presensi.location-confirm-modal title="Hapus Lokasi Kantor?" confirm-label="Ya, Hapus" confirm-variant="danger">
            <strong>{{ $deletionTarget->nama_kantor }}</strong>
            akan dihapus dari daftar lokasi. Data presensi yang sudah tercatat di lokasi ini tetap tersimpan.
        </x-presensi.location-confirm-modal>
    @endif
</div>
