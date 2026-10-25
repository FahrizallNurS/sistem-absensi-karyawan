@props([
    'location' => [],
])

@php
    $isActive = $location['is_active'] ?? false;
    $locationName = $location['name'] ?? 'Belum ditentukan';
@endphp

<section
    aria-label="Lokasi presensi mobile"
    class="mt-5 flex flex-wrap items-center justify-between
           gap-3 rounded-2xl border border-slate-200
           bg-white px-4 py-3.5"
>
    <div class="flex items-center gap-3">
        <span
            class="flex h-9 w-9 shrink-0 items-center
                   justify-center rounded-full
                   bg-blue-50 text-blue-600"
        >
            <svg
                class="h-5 w-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path
                    d="M20 10c0 5-8 11-8 11S4 15 4 10
                       a8 8 0 1 1 16 0Z"
                />
                <circle cx="12" cy="10" r="2.5"/>
            </svg>
        </span>

        <div class="flex flex-wrap items-center gap-2">
            <span class="text-xs text-slate-500">
                Lokasi Presensi Mobile Aktif:
            </span>

            <span class="text-sm font-semibold text-slate-800">
                {{ $locationName }}
            </span>
        </div>
    </div>

    <span
        @class([
            'inline-flex items-center gap-2 rounded-full border',
            'px-3 py-1 text-xs font-medium',
            'border-emerald-200 bg-emerald-50 text-emerald-700' => $isActive,
            'border-slate-200 bg-slate-100 text-slate-600' => ! $isActive,
        ])
    >
        <span
            @class([
                'h-1.5 w-1.5 rounded-full',
                'bg-emerald-500' => $isActive,
                'bg-slate-400' => ! $isActive,
            ])
        ></span>

        {{ $isActive ? 'Aktif' : 'Tidak Aktif' }}
    </span>
</section>
