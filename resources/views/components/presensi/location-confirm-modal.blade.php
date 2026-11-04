@props([
    'title',
    'confirmLabel',
    'confirmVariant' => 'success',
])

{{-- Dipakai oleh komponen Locations: cancelAction dan confirmAction. --}}
<x-ui.modal
    close-action="cancelAction"
    max-width="md"
    role="alertdialog"
    aria-labelledby="office-dialog-title"
    aria-describedby="office-dialog-description"
    wire:key="office-dialog"
>
    <div class="p-6">
        <h2
            id="office-dialog-title"
            class="text-lg font-bold text-slate-900"
        >
            {{ $title }}
        </h2>

        <p
            id="office-dialog-description"
            class="mt-3 text-sm leading-6 text-slate-600"
        >
            {{ $slot }}
        </p>

        <div class="mt-6 flex flex-wrap justify-end gap-3">
            <x-ui.button
                variant="outline"
                wire:click="cancelAction"
            >
                Batal
            </x-ui.button>

            <x-ui.button
                :variant="$confirmVariant"
                wire:click="confirmAction"
                wire:loading.attr="disabled"
                wire:target="confirmAction"
            >
                {{ $confirmLabel }}
            </x-ui.button>
        </div>
    </div>
</x-ui.modal>