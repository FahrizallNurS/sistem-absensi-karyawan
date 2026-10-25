@props([
    'location',
    'activeLocation' => null,
])

<x-ui.modal
    close-action="cancelActivation"
    max-width="md"
    role="alertdialog"
    aria-labelledby="office-activation-title"
    aria-describedby="office-activation-description"
    wire:key="office-activation-modal"
>
    <div class="p-6">
        <h2
            id="office-activation-title"
            class="text-lg font-bold text-slate-900"
        >
            Aktifkan Lokasi Kantor?
        </h2>

        <p
            id="office-activation-description"
            class="mt-3 text-sm leading-6 text-slate-600"
        >
            <strong>{{ $location['name'] }}</strong>
            akan menggantikan
            <strong>
                {{ $activeLocation['name'] ?? 'lokasi sebelumnya' }}
            </strong>
            sebagai satu-satunya lokasi presensi mobile
            aktif untuk semua karyawan.
        </p>

        <p class="mt-3 text-xs text-slate-500">
            Ini hanya simulasi frontend, belum terhubung
            ke GPS/mobile maupun backend.
        </p>

        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <x-ui.button
                variant="outline"
                wire:click="cancelActivation"
            >
                Batal
            </x-ui.button>

            <x-ui.button
                wire:click="confirmActivation"
                wire:loading.attr="disabled"
                wire:target="confirmActivation"
            >
                Ya, Aktifkan
            </x-ui.button>
        </div>
    </div>
</x-ui.modal>
