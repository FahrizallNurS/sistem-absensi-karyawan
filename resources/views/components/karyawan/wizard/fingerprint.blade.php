@props([
    'form' => [],
    'email' => '',
    'draftId' => '',
    'phase' => 'ready',
    'error' => null,
])

@php
    $firstDone = in_array($phase, [
        'lift_finger',
        'second_touch',
        'finalizing',
        'completed',
    ], true);

    $secondDone = in_array($phase, [
        'finalizing',
        'completed',
    ], true);

    $firstActive = $phase === 'first_touch';
    $secondActive = $phase === 'second_touch';

    $messages = [
        'ready' => [
            'title' => 'Tempelkan Jari pada Sensor',
            'description' => 'Mulai simulasi pendaftaran satu jari.',
        ],
        'first_touch' => [
            'title' => 'Tempelkan Jari pada Sensor',
            'description' => 'Simulasikan pembacaan pertama '
                . 'menggunakan satu jari.',
        ],
        'lift_finger' => [
            'title' => 'Angkat Jari dari Sensor',
            'description' => 'Pembacaan pertama berhasil '
                . 'disimulasikan. Angkat jari sebelum '
                . 'sentuhan kedua.',
        ],
        'second_touch' => [
            'title' => 'Tempelkan Jari yang Sama',
            'description' => 'Simulasikan pembacaan kedua '
                . 'menggunakan jari yang sama.',
        ],
        'finalizing' => [
            'title' => 'Menyelesaikan Enrollment',
            'description' => 'Dua pembacaan simulasi selesai. '
                . 'Pilih hasil finalisasi untuk pengujian UI.',
        ],
    ];

    $current = $messages[$phase] ?? null;
@endphp

<div class="space-y-7">

    @if ($phase !== 'completed')

        {{-- Ringkasan Karyawan --}}
        <x-karyawan.wizard.registration-summary
            :form="$form"
            :email="$email"
            :draft-id="$draftId"
        />

        {{-- Area Enrollment --}}
        <section
            aria-labelledby="enrollment-title"
            class="rounded-3xl bg-white p-6 shadow-sm xl:p-8"
        >
            <div
                class="flex flex-wrap items-center
                       justify-between gap-4
                       border-b border-blue-100 pb-4"
            >
                <div>
                    <h2
                        id="enrollment-title"
                        class="text-lg font-bold text-slate-900"
                    >
                        Pendaftaran Sidik Jari
                    </h2>

                    <p class="mt-1 text-xs text-slate-500">
                        Simulasi pendaftaran satu sidik jari
                        dengan dua pembacaan.
                    </p>
                </div>

                <span
                    class="rounded-full bg-amber-50
                           px-3 py-1.5 text-xs
                           font-semibold text-amber-700"
                >
                    ● Perangkat Belum Terhubung
                </span>
            </div>

            <div
                class="mt-6 flex min-h-[430px]
                       flex-col items-center
                       justify-center rounded-3xl
                       bg-[#EEF3FF] px-6 py-12
                       text-center"
                role="status"
                aria-live="polite"
            >

                @if ($phase === 'failed')

                    {{-- State gagal --}}
                    <div
                        class="flex h-28 w-28 items-center
                               justify-center rounded-full
                               border-4 border-red-100
                               bg-white text-red-600"
                    >
                        <svg
                            class="h-12 w-12"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            aria-hidden="true"
                        >
                            <circle cx="12" cy="12" r="9"/>
                            <path d="m9 9 6 6M15 9l-6 6"/>
                        </svg>
                    </div>

                    <h3
                        class="mt-7 text-2xl font-bold
                               text-slate-900"
                    >
                        Simulasi Enrollment Gagal
                    </h3>

                    <p
                        class="mt-3 max-w-md text-sm
                               leading-6 text-slate-600"
                    >
                        {{ $error }}
                    </p>

                    <p class="mt-2 text-xs text-slate-500">
                        Data pendaftaran sebelumnya tetap tersimpan.
                    </p>

                    <x-ui.button
                        wire:click="retryEnrollment"
                        wire:loading.attr="disabled"
                        wire:target="retryEnrollment"
                        class="mt-7"
                    >
                        Coba Lagi
                    </x-ui.button>

                @else

                    {{-- Indikator dua sentuhan --}}
                    @if ($phase !== 'ready')

                        <div
                            class="mb-8 flex flex-wrap
                                   items-center justify-center gap-3"
                        >
                            <span
                                @class([
                                    'rounded-full px-4 py-2 text-xs font-semibold',
                                    'bg-green-100 text-green-700' => $firstDone,
                                    'bg-blue-700 text-white' => $firstActive,
                                    'bg-slate-200 text-slate-500' =>
                                        ! $firstDone && ! $firstActive,
                                ])
                            >
                                {{ $firstDone ? '✓' : '●' }}
                                Sentuhan 1
                            </span>

                            <span class="h-px w-7 bg-slate-300"></span>

                            <span
                                @class([
                                    'rounded-full px-4 py-2 text-xs font-semibold',
                                    'bg-green-100 text-green-700' => $secondDone,
                                    'bg-blue-700 text-white' => $secondActive,
                                    'bg-slate-200 text-slate-500' =>
                                        ! $secondDone && ! $secondActive,
                                ])
                            >
                                {{ $secondDone ? '✓' : '●' }}
                                Sentuhan 2
                            </span>
                        </div>

                    @endif

                    {{-- Fingerprint visual --}}
                    <div
                        @class([
                            'flex h-32 w-32 items-center
                             justify-center rounded-full
                             border-4 bg-white shadow-sm
                             transition-all duration-300',
                            'border-green-300' => $phase === 'finalizing',
                            'border-blue-200' => $phase !== 'finalizing',
                            'motion-safe:animate-pulse' =>
                                in_array($phase, [
                                    'first_touch', 'second_touch',
                                ], true),
                        ])
                    >
                        <div
                            class="flex h-20 w-20 items-center
                                   justify-center rounded-full
                                   bg-blue-50"
                        >
                            <svg
                                class="h-12 w-12 text-blue-700"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.7"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M12 11a2 2 0 0 1 2 2c0 3-1 5-2 7"/>
                                <path d="M8 13a4 4 0 0 1 8 0c0 4-1 7-2 9"/>
                                <path d="M5 14v-1a7 7 0 0 1 14 0v2"/>
                                <path d="M4 8a10 10 0 0 1 16 0"/>
                                <path d="M10 16c0 2-.5 4-1 5"/>
                            </svg>
                        </div>
                    </div>

                    {{-- Informasi proses --}}
                    <h3
                        class="mt-8 text-2xl font-bold
                               text-slate-900"
                    >
                        {{ $current['title'] }}
                    </h3>

                    <p
                        class="mt-3 max-w-md text-sm
                               leading-6 text-slate-600"
                    >
                        {{ $current['description'] }}
                    </p>

                    {{-- Aksi simulasi berdasarkan state --}}
                    <div
                        class="mt-8 flex flex-wrap
                               items-center justify-center gap-3"
                    >

                        @if ($phase === 'ready')

                            <x-ui.button
                                wire:click="startEnrollment"
                                wire:loading.attr="disabled"
                                wire:target="startEnrollment"
                            >
                                Mulai Simulasi Enrollment
                            </x-ui.button>

                        @elseif ($phase === 'first_touch')

                            <x-ui.button
                                wire:click="advanceEnrollment"
                                wire:loading.attr="disabled"
                                wire:target="advanceEnrollment"
                            >
                                Simulasikan Sentuhan 1
                            </x-ui.button>

                        @elseif ($phase === 'lift_finger')

                            <x-ui.button
                                wire:click="advanceEnrollment"
                                wire:loading.attr="disabled"
                                wire:target="advanceEnrollment"
                            >
                                Jari Sudah Diangkat
                            </x-ui.button>

                        @elseif ($phase === 'second_touch')

                            <x-ui.button
                                wire:click="advanceEnrollment"
                                wire:loading.attr="disabled"
                                wire:target="advanceEnrollment"
                            >
                                Simulasikan Sentuhan 2
                            </x-ui.button>

                        @elseif ($phase === 'finalizing')

                            <x-ui.button
                                wire:click="advanceEnrollment"
                                wire:loading.attr="disabled"
                                wire:target="advanceEnrollment"
                            >
                                Simulasikan Finalisasi Berhasil
                            </x-ui.button>

                        @endif

                    </div>

                    {{-- Aksi pengujian kegagalan --}}
                    @if (in_array($phase, [
                        'first_touch',
                        'lift_finger',
                        'second_touch',
                        'finalizing',
                    ], true))

                        <div
                            class="mt-5 flex flex-wrap
                                   justify-center gap-4"
                        >
                            @if (in_array($phase, [
                                'first_touch', 'second_touch',
                            ], true))

                                <button
                                    type="button"
                                    wire:click="simulateEnrollmentFailure('scan_failed')"
                                    class="text-xs text-slate-500
                                           underline hover:text-red-700"
                                >
                                    Simulasikan gagal baca
                                </button>

                            @endif

                            @if ($phase === 'second_touch')

                                <button
                                    type="button"
                                    wire:click="simulateEnrollmentFailure('mismatch')"
                                    class="text-xs text-slate-500
                                           underline hover:text-red-700"
                                >
                                    Simulasikan jari tidak cocok
                                </button>

                            @endif

                            @if ($phase === 'finalizing')

                                <button
                                    type="button"
                                    wire:click="simulateEnrollmentFailure('finalization_failed')"
                                    class="text-xs text-slate-500
                                           underline hover:text-red-700"
                                >
                                    Simulasikan finalisasi gagal
                                </button>

                            @endif

                            <button
                                type="button"
                                wire:click="simulateEnrollmentFailure('offline')"
                                class="text-xs text-slate-500
                                       underline hover:text-red-700"
                            >
                                Simulasikan perangkat terputus
                            </button>
                        </div>

                    @endif

                @endif
            </div>

            <p
                class="mt-4 text-center text-xs
                       leading-5 text-slate-500"
            >
                Mode pengujian frontend.
                Belum ada pembacaan sidik jari,
                komunikasi perangkat, atau akun yang diaktifkan.
            </p>
        </section>

    @else

        {{-- Hasil selesai hanya untuk simulasi --}}
        <section
            aria-labelledby="enrollment-result-title"
            class="rounded-3xl bg-white px-6 py-12
                   text-center shadow-sm xl:px-10"
        >
            <div
                class="mx-auto flex h-20 w-20
                       items-center justify-center
                       rounded-full bg-green-100
                       text-green-700"
            >
                <svg
                    class="h-11 w-11"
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
            </div>

            <h2
                id="enrollment-result-title"
                class="mt-7 text-2xl font-bold text-slate-900"
            >
                Simulasi Enrollment Selesai!
            </h2>

            <p
                class="mx-auto mt-3 max-w-xl
                       text-sm leading-6 text-slate-600"
            >
                Seluruh alur dua sentuhan dan finalisasi
                berhasil disimulasikan. Data karyawan
                belum didaftarkan sebagai akun aktif.
            </p>

            <div
                class="mx-auto mt-7 max-w-xl
                       rounded-2xl bg-[#EEF3FF] p-5
                       text-left"
            >
                <p class="text-xs font-bold text-blue-900">
                    RINGKASAN DRAFT KARYAWAN
                </p>

                <div class="mt-4 space-y-2 text-sm">
                    <p>
                        <span class="text-slate-500">Nama:</span>
                        <strong>{{ $form['name'] ?? '-' }}</strong>
                    </p>

                    <p>
                        <span class="text-slate-500">Jabatan:</span>
                        {{ $form['position'] ?? '-' }}
                    </p>

                    <p class="break-all">
                        <span class="text-slate-500">Email:</span>
                        {{ $email }}
                    </p>

                    <p class="text-slate-500">
                        Status: Draft, belum menjadi akun aktif
                    </p>
                </div>
            </div>

            <div
                class="mx-auto mt-5 max-w-xl
                       rounded-xl border border-amber-200
                       bg-amber-50 px-4 py-3"
            >
                <p class="text-xs leading-5 text-amber-800">
                    Tidak ada sidik jari yang tersimpan di sensor,
                    password yang diproses menjadi akun,
                    ataupun data karyawan baru di database.
                </p>
            </div>

            <div
                class="mt-8 flex flex-wrap items-center
                       justify-center gap-3"
            >
                <x-ui.button
                    variant="soft"
                    :href="route('admin.karyawan.index')"
                >
                    <x-ui.icon
                        name="chevron-left"
                        class="h-5 w-5"
                    />

                    Kembali ke Daftar Karyawan
                </x-ui.button>

                <x-ui.button
                    :disabled="true"
                    title="Akun sungguhan belum dibuat"
                >
                    Lihat Detail Karyawan
                </x-ui.button>
            </div>
        </section>

    @endif

</div>
