@props([
    'latitude' => null,
    'longitude' => null,
    'radius' => 100,
    'defaultLatitude' => -7.7956,
    'defaultLongitude' => 110.3695,
    'zoom' => 15,
    'autoLocate' => false,
])

<section
    x-data="officeLocationMap"
    data-latitude="{{ $latitude }}"
    data-longitude="{{ $longitude }}"
    data-radius="{{ $radius }}"
    data-default-latitude="{{ $defaultLatitude }}"
    data-default-longitude="{{ $defaultLongitude }}"
    data-zoom="{{ $zoom }}"
    data-auto-locate="{{ $autoLocate ? 'true' : 'false' }}"
    x-on:office-radius-updated.window="updateRadius($event.detail.value)"
    class="rounded-2xl border border-slate-200
           bg-white p-6 shadow-sm"
    aria-labelledby="office-map-title"
>
    <h2
        id="office-map-title"
        class="text-base font-bold text-slate-900"
    >
        Tentukan Titik Lokasi
    </h2>

    <p class="mt-1 text-xs text-slate-500">
        @if ($autoLocate)
            Peta akan mencoba memakai lokasi Anda saat ini.
        @endif

        Klik peta atau geser pin untuk menyesuaikan titik kantor.
    </p>

    <div
        class="relative mt-5 overflow-hidden rounded-xl
               border border-slate-200 bg-[#edf1f6]"
    >
        <div
            x-ref="map"
            wire:ignore
            class="relative z-0 aspect-[5/4] w-full"
            aria-label="Peta pemilihan titik lokasi kantor"
        ></div>

        <button
            type="button"
            x-on:click="locateCurrentPosition()"
            x-bind:disabled="locating"
            x-bind:aria-busy="locating"
            class="absolute right-3 top-3 z-[500]
                   inline-flex items-center gap-2
                   rounded-lg bg-white/95 px-3 py-2
                   text-xs font-semibold text-slate-700
                   shadow-sm transition hover:bg-white
                   disabled:cursor-wait disabled:opacity-70"
        >
            <x-ui.icon
                name="target"
                class="h-4 w-4 text-blue-600"
            />

            <span
                x-text="locating
                    ? 'Mendeteksi...'
                    : 'Gunakan lokasi saya'"
            >
                Gunakan lokasi saya
            </span>
        </button>

        <div
            x-cloak
            class="pointer-events-none absolute bottom-3 left-3
                   z-[500] rounded-lg bg-white/95 px-3 py-2
                   text-xs font-medium text-slate-600
                   shadow-sm"
        >
            <span x-text="coordinateLabel"></span>
        </div>
    </div>

    <div
        x-cloak
        x-show="locationNotice"
        role="status"
        aria-live="polite"
        class="mt-3 rounded-lg border border-amber-200
               bg-amber-50 px-3 py-2 text-xs text-amber-800"
    >
        <span x-text="locationNotice"></span>
    </div>
</section>
