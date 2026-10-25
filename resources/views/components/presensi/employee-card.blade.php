@props([
    'employee',
])

@php
    $isActive = $employee['account_status'] === 'active';

    $initial = mb_strtoupper(
        mb_substr($employee['name'], 0, 1)
    );
@endphp

<section
    aria-label="Identitas karyawan"
    class="flex items-center justify-between gap-4
           rounded-2xl border border-slate-200
           bg-white p-5 shadow-sm"
>
    <div class="flex min-w-0 items-center gap-4">

        <div
            class="flex h-14 w-14 shrink-0
                   items-center justify-center rounded-full
                   bg-blue-100 text-xl font-bold text-blue-700"
            aria-hidden="true"
        >
            {{ $initial }}
        </div>

        <div class="min-w-0">
            <h2 class="truncate text-lg font-bold text-slate-900">
                {{ $employee['name'] }}
            </h2>

            <p class="mt-1 text-sm text-slate-400">
                ID Karyawan:
                {{ $employee['employee_code'] }}
            </p>
        </div>
    </div>

    <x-ui.badge
        :tone="$isActive ? 'success' : 'neutral'"
        class="w-20 shrink-0"
    >
        {{ $isActive ? 'Aktif' : 'Nonaktif' }}
    </x-ui.badge>
</section>
