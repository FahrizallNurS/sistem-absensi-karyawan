@props(['employee'])

@php
    $isActive = $employee['status'] === 'aktif';
    $profilePhotoUrl = $employee['profile_photo_url'] ?? null;
    $initial = mb_strtoupper(mb_substr($employee['name'], 0, 1));
@endphp

<section
    aria-label="Ringkasan profil karyawan"
    class="mb-6 flex items-center justify-between gap-5
           rounded-2xl border border-slate-200
           bg-white px-6 py-7 shadow-sm"
>
    <div class="flex min-w-0 items-center gap-5">

        {{-- Avatar / Foto Profil --}}
        @if ($profilePhotoUrl)
            <img
                src="{{ $profilePhotoUrl }}"
                alt="Foto {{ $employee['name'] }}"
                class="h-16 w-16 shrink-0 rounded-full object-cover"
            />
        @else
            <div
                class="flex h-16 w-16 shrink-0 items-center
                       justify-center rounded-full bg-blue-100
                       text-2xl font-bold text-blue-700"
            >
                {{ $initial }}
            </div>
        @endif

        {{-- Identitas --}}
        <div class="min-w-0">

            <h2 class="truncate text-3xl font-bold text-slate-950">
                {{ $employee['name'] }}
            </h2>

            <p class="mt-1 text-base text-slate-500">
                {{ $employee['position'] }}
            </p>

            <p class="mt-1 text-xs text-slate-400">
                {{ $employee['employee_code'] }}
            </p>

        </div>
    </div>

    {{-- Status Akun --}}
    <x-ui.badge :tone="$isActive ? 'success' : 'neutral'">
        {{ $isActive ? 'Aktif' : 'Nonaktif' }}
    </x-ui.badge>

</section>
