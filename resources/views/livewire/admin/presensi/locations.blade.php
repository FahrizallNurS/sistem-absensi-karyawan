<div class="w-full">
    <x-presensi.page-header active="locations">
        <x-ui.button
            :href="route('admin.presensi.locations.create')"
            class="shrink-0"
        >
            <x-ui.icon name="plus" class="h-4 w-4" />
            Tambah Lokasi
        </x-ui.button>
    </x-presensi.page-header>

    {{-- Notifikasi --}}
    @if ($notice || session('office_notice'))
        <div
            role="{{ $noticeTone === 'error' ? 'alert' : 'status' }}"
            aria-live="polite"
            @class([
                'mt-6 rounded-xl border px-4 py-3 text-sm',
                'border-emerald-200 bg-emerald-50 text-emerald-800'
                    => $noticeTone === 'success',
                'border-red-200 bg-red-50 text-red-800'
                    => $noticeTone === 'error',
            ])
        >
            {{ $notice ?? session('office_notice') }}
        </div>
    @endif

    {{-- Daftar Lokasi Kantor --}}
    <div
        class="mt-10 grid grid-cols-1 items-stretch
               gap-6 lg:grid-cols-2"
    >
        @forelse ($locations as $location)
            <x-presensi.location-card
                :location="$location"
                wire:key="office-location-{{ $location->id }}"
            />
        @empty
            <p
                class="col-span-full rounded-2xl border border-dashed
                       border-slate-300 bg-white p-10 text-center
                       text-sm text-slate-500"
            >
                Belum ada lokasi kantor. Klik
                <strong>Tambah Lokasi</strong> untuk memulai.
            </p>
        @endforelse
    </div>

    {{-- Konfirmasi Aktivasi --}}
    @if ($activationTarget)
        <x-presensi.location-confirm-modal
            title="Aktifkan Lokasi Kantor?"
            confirm-label="Ya, Aktifkan"
        >
            <strong>{{ $activationTarget->nama_kantor }}</strong>
            akan menggantikan
            <strong>
                {{ $activeLocation?->nama_kantor ?? 'lokasi sebelumnya' }}
            </strong>
            sebagai satu-satunya lokasi presensi mobile
            aktif untuk semua karyawan.
        </x-presensi.location-confirm-modal>
    @endif

    {{-- Konfirmasi Hapus --}}
    @if ($deletionTarget)
        <x-presensi.location-confirm-modal
            title="Hapus Lokasi Kantor?"
            confirm-label="Ya, Hapus"
            confirm-variant="danger"
        >
            <strong>{{ $deletionTarget->nama_kantor }}</strong>
            akan dihapus dari daftar lokasi. Data presensi yang
            sudah tercatat di lokasi ini tetap tersimpan.
        </x-presensi.location-confirm-modal>
    @endif
</div>