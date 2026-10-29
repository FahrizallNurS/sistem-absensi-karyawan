@props(['coordinates' => []])

@php
    $labelClass = 'block text-xs font-semibold text-slate-700';

    $inputClass = 'mt-2 w-full rounded-lg border
        border-slate-200 bg-white px-3.5 py-3
        text-sm text-slate-900
        placeholder:text-slate-400
        focus:border-blue-500 focus:outline-none
        focus:ring-2 focus:ring-blue-100';
@endphp

<section
    class="rounded-2xl border border-slate-200
           bg-white p-6 shadow-sm"
    aria-labelledby="office-info-title"
>
    <h2
        id="office-info-title"
        class="text-base font-bold text-slate-900"
    >
        Informasi Kantor
    </h2>

    <p class="mt-1 text-xs text-slate-500">
        Lengkapi informasi kantor yang akan didaftarkan.
    </p>

    <div class="mt-5 space-y-5 border-t border-slate-100 pt-5">
        {{-- Nama Kantor --}}
        <div>
            <label for="office-name" class="{{ $labelClass }}">
                Nama Kantor <span class="text-red-500">*</span>
            </label>

            <input
                id="office-name"
                type="text"
                maxlength="120"
                wire:model="form.name"
                class="{{ $inputClass }}"
                placeholder="Masukkan nama kantor"
            />

            @error('form.name')
                <p class="mt-1 text-xs text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Alamat Kantor --}}
        <div>
            <label for="office-address" class="{{ $labelClass }}">
                Alamat Kantor <span class="text-red-500">*</span>
            </label>

            <textarea
                id="office-address"
                rows="3"
                maxlength="500"
                wire:model="form.address"
                class="{{ $inputClass }}"
                placeholder="Masukkan alamat lengkap kantor"
            ></textarea>

            @error('form.address')
                <p class="mt-1 text-xs text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Radius Presensi --}}
        <div>
            <label for="office-radius" class="{{ $labelClass }}">
                Radius Presensi
                <span class="text-red-500">*</span>
            </label>

            <div class="relative">
                <input
                    id="office-radius"
                    type="number"
                    min="10"
                    max="5000"
                    step="1"
                    wire:model="form.radius_meters"
                    class="{{ $inputClass }} pr-20"
                />

                <span
                    class="pointer-events-none absolute
                           right-3 top-1/2 -translate-y-1/2
                           rounded bg-slate-100 px-2 py-1
                           text-xs text-slate-500"
                >
                    meter
                </span>
            </div>

            <p class="mt-1.5 text-[11px] text-slate-400">
                Jarak maksimal dari titik kantor
                untuk melakukan presensi mobile.
            </p>

            @error('form.radius_meters')
                <p class="mt-1 text-xs text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>
    </div>

    {{-- Koordinat Lokasi --}}
    <div class="mt-6 border-t border-slate-100 pt-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span
                class="inline-flex items-center gap-2
                       text-xs font-semibold text-slate-700"
            >
                <x-ui.icon
                    name="map-pin"
                    class="h-4 w-4 text-slate-400"
                />

                Koordinat Lokasi
            </span>

            <span class="text-[11px] text-slate-400">
                Belum terhubung ke peta
            </span>
        </div>

        <div class="mt-3 grid grid-cols-2 gap-3">
            @foreach ([
                'latitude' => 'LATITUDE',
                'longitude' => 'LONGITUDE',
            ] as $key => $label)

                <div
                    class="rounded-lg border border-slate-200
                           bg-slate-50 px-3 py-2.5"
                >
                    <p
                        class="text-[10px] font-bold
                               tracking-wide text-slate-400"
                    >
                        {{ $label }}
                    </p>

                    <p class="mt-1 break-all text-xs text-slate-500">
                        {{ ($coordinates[$key] ?? null) === null
                            ? 'Belum ditentukan'
                            : $coordinates[$key] }}
                    </p>
                </div>
            @endforeach
        </div>
    </div>
</section>
