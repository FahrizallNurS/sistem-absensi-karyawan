@props(['employee'])

@php
    $isActive = $employee['status'] === 'aktif';
@endphp

<section
    aria-label="Ringkasan profil karyawan"
    class="mb-6 flex items-center justify-between gap-5
           rounded-2xl border border-slate-200
           bg-white px-6 py-7 shadow-sm"
>
    <div class="flex min-w-0 items-center gap-5">

        <x-ui.avatar
            :name="$employee['name']"
            :src="$employee['photo_url'] ?? null"
            size="2xl"
        />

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