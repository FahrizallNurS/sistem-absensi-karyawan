@props([
    'form' => [],
    'email' => '',
    'draftId' => '',
])

@php
    $name = $form['name'] ?? 'Belum diisi';
    $position = $form['position'] ?? '-';
    $initial = mb_strtoupper(mb_substr($name, 0, 1));

    $sections = [
        [
            'step' => 1,
            'label' => 'Biodata Karyawan',
            'status' => 'Lengkap',
        ],
        [
            'step' => 2,
            'label' => 'Dokumen Pendukung',
            'status' => 'Dipilih (Simulasi)',
        ],
        [
            'step' => 3,
            'label' => 'Pembuatan Akun',
            'status' => 'Email Tersimpan',
        ],
    ];
@endphp

<section
    aria-labelledby="employee-summary-title"
    class="rounded-3xl bg-white p-6 shadow-sm xl:p-8"
>
    {{-- Header --}}
    <div
        class="mb-4 flex items-center justify-between
               border-b border-blue-100 pb-3"
    >
        <h2
            id="employee-summary-title"
            class="text-base font-bold text-slate-900"
        >
            Ringkasan Karyawan
        </h2>

        <span
            class="rounded-full bg-blue-50 px-3 py-1
                   text-xs font-medium text-blue-700"
        >
            Draft: {{ mb_strtoupper(mb_substr($draftId, 0, 8)) }}
        </span>
    </div>

    {{-- Profil --}}
    <div
        class="mb-5 flex items-center gap-4
               rounded-2xl bg-[#EEF3FF] p-4"
    >
        <div
            class="flex h-14 w-14 shrink-0
                   items-center justify-center rounded-full
                   bg-blue-200 text-xl font-bold text-blue-800"
        >
            {{ $initial }}
        </div>

        <div class="min-w-0">
            <p class="truncate font-bold text-slate-900">
                {{ $name }}
            </p>

            <p class="mt-1 text-sm font-medium text-blue-700">
                {{ $position }}
            </p>

            <p class="mt-1 break-all text-xs text-slate-500">
                {{ $email }}
            </p>
        </div>
    </div>

    {{-- Ringkasan langkah sebelumnya --}}
    <div class="space-y-2">

        @foreach ($sections as $section)
            <div
                wire:key="summary-step-{{ $section['step'] }}"
                class="flex items-center justify-between gap-4
                       rounded-xl bg-[#EEF3FF] px-4 py-3"
            >
                <div class="flex min-w-0 items-center gap-2">

                    <svg
                        class="h-4 w-4 shrink-0 text-green-700"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="12" r="9"/>
                        <path d="m8 12 3 3 5-6"/>
                    </svg>

                    <p class="text-sm text-slate-800">
                        <span class="font-medium">
                            {{ $section['label'] }}:
                        </span>

                        {{ $section['status'] }}
                    </p>
                </div>

                <button
                    type="button"
                    wire:click="editRegistrationStep({{ $section['step'] }})"
                    wire:loading.attr="disabled"
                    wire:target="editRegistrationStep"
                    class="shrink-0 text-xs font-semibold
                           text-blue-700 hover:underline
                           disabled:opacity-50"
                >
                    Ubah
                </button>
            </div>
        @endforeach

    </div>

    {{-- Informasi status akun --}}
    <div
        class="mt-5 rounded-xl border border-blue-100
               bg-blue-50 px-4 py-3"
    >
        <p class="text-xs leading-5 text-slate-600">
            Akun belum dibuat atau diaktifkan.
            Enrollment dan finalisasi backend masih
            diperlukan sebelum karyawan dapat melakukan presensi.
        </p>
    </div>
</section>
