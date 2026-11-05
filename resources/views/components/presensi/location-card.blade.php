@props(['location'])

@php
    $active = $location->is_active;
@endphp

<article
    {{ $attributes->class([
        'flex min-h-72 flex-col rounded-2xl
         border bg-white p-6 shadow-sm',

        'border-emerald-200' => $active,
        'border-slate-300' => ! $active,
    ]) }}
>
    {{-- Header --}}
    <div class="flex items-start justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span
                @class([
                    'flex h-10 w-10 shrink-0 items-center
                     justify-center rounded-full',

                    'bg-emerald-50 text-emerald-600'
                        => $active,

                    'bg-slate-200 text-slate-500'
                        => ! $active,
                ])
            >
                <x-ui.icon
                    name="building-2"
                    class="h-5 w-5"
                />
            </span>

            <h2 class="break-words text-lg font-bold
                       text-slate-900">
                {{ $location->nama_kantor }}
            </h2>
        </div>

        <x-ui.badge
            :tone="$active ? 'success' : 'neutral'"
            class="shrink-0 gap-2"
        >
            <span
                @class([
                    'h-1.5 w-1.5 rounded-full',

                    'bg-emerald-500' => $active,
                    'bg-slate-400' => ! $active,
                ])
                aria-hidden="true"
            ></span>

            {{ $active ? 'Aktif' : 'Tersimpan' }}
        </x-ui.badge>
    </div>

    {{-- Alamat --}}
    <div class="mt-6 flex items-start gap-2
                text-xs leading-6 text-slate-500">
        <x-ui.icon
            name="map-pin"
            class="mt-0.5 h-4 w-4 shrink-0
                   text-slate-400"
        />

        <p class="min-w-0 break-words">
            {{ $location->alamat ?: 'Alamat belum diisi' }}
        </p>
    </div>

    {{-- Radius dan aksi --}}
    <div class="mt-auto pt-7">
        <div class="flex flex-wrap items-center
                    justify-between gap-2 rounded-lg
                    border border-slate-100 bg-slate-50
                    px-4 py-3 text-xs">
            <span class="text-slate-500">
                Radius Presensi Mobile
            </span>

            <span class="inline-flex items-center
                         gap-1.5 font-semibold text-slate-800">
                <x-ui.icon
                    name="target"
                    class="h-4 w-4 text-blue-600"
                />

                {{ number_format(
                    $location->radius_meter ?? 0,
                    0,
                    ',',
                    '.'
                ) }} meter
            </span>
        </div>

        <div class="mt-5 flex flex-wrap justify-end
                    gap-3 border-t border-slate-100 pt-5">

            <x-ui.button
                variant="outline"
                size="sm"
                class="text-red-600 hover:bg-red-50"
                :disabled="! $location->isDeletable()"
                :title="$location->isDeletable()
                    ? null
                    : 'Lokasi aktif tidak dapat dihapus'"
                wire:click="requestDeletion({{ $location->id }})"
            >
                Hapus
            </x-ui.button>

            <x-ui.button
                variant="outline"
                size="sm"
                :href="route('admin.presensi.locations.edit', [
                    'location' => $location->id,
                ])"
            >
                <x-ui.icon
                    name="square-pen"
                    class="h-4 w-4"
                />

                Edit Lokasi
            </x-ui.button>

            @if ($active)
                <x-ui.button
                    variant="outline"
                    size="sm"
                    disabled
                    title="Pilih lokasi lain untuk mengganti lokasi aktif"
                >
                    Nonaktifkan
                </x-ui.button>
            @else
                <x-ui.button
                    variant="success"
                    size="sm"
                    wire:click="requestActivation({{ $location->id }})"
                >
                    Aktifkan
                </x-ui.button>
            @endif

        </div>
    </div>
</article>