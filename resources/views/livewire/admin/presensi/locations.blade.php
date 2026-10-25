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
    @if (session('office_notice') || $notice)
        <div
            role="status"
            aria-live="polite"
            class="mt-6 rounded-xl border
                   border-emerald-200 bg-emerald-50
                   px-4 py-3 text-sm text-emerald-800"
        >
            {{ session('office_notice') ?? $notice }}
        </div>
    @endif

    {{-- Daftar Lokasi Kantor --}}
    <div
        class="mt-10 grid grid-cols-1 items-stretch
               gap-6 lg:grid-cols-2"
    >
        @foreach ($locations as $location)
            <x-presensi.location-card
                :location="$location"
                wire:key="office-location-{{ $location['id'] }}"
            />
        @endforeach
    </div>

    {{-- Modal Konfirmasi Aktivasi existing --}}
    @if ($isActivationDialogOpen && $pendingLocation)
        <x-presensi.location-activation-modal
            :location="$pendingLocation"
            :active-location="$activeLocation"
        />
    @endif
</div>
