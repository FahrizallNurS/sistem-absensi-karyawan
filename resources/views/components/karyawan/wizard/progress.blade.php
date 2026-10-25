@props([
    'currentStep' => 1,
    'completed' => false,
])

@php
    $steps = [
        ['title' => 'Biodata', 'subtitle' => 'Data Pribadi'],
        ['title' => 'Dokumen Pendukung', 'subtitle' => 'Dokumen'],
        ['title' => 'Pembuatan Akun', 'subtitle' => 'Kredensial'],
        ['title' => 'Enroll Fingerprint', 'subtitle' => 'IoT Biometrik'],
    ];

    $progress = (($currentStep - 1) / 3) * 75;
@endphp

<nav aria-label="Progres pendaftaran karyawan">
    <div
        class="relative rounded-2xl
               bg-white px-5 py-6 shadow-sm"
    >
        {{-- Garis penghubung --}}
        <div
            class="absolute left-[12.5%] right-[12.5%]
                   top-[44px] h-[3px] bg-blue-100"
        ></div>

        <div
            class="absolute left-[12.5%] top-[44px]
                   h-[3px] bg-blue-700
                   transition-all duration-300"
            style="width: {{ $progress }}%"
        ></div>

        <ol class="relative grid grid-cols-4 gap-2">

            @foreach ($steps as $index => $step)

                @php
                    $number = $index + 1;

                    $active = $number === $currentStep
                        && ! $completed;

                    $complete = $number < $currentStep
                        || ($completed && $number <= $currentStep);
                @endphp

                <li
                    class="flex flex-col items-center text-center"
                    @if ($active) aria-current="step" @endif
                >
                    <div
                        @class([
                            'flex h-10 w-10 items-center
                             justify-center rounded-full
                             text-sm font-semibold
                             transition-all duration-200',
                            'bg-blue-700 text-white shadow-md' => $active,
                            'bg-blue-600 text-white' => $complete,
                            'bg-blue-100 text-slate-500' =>
                                ! $active && ! $complete,
                        ])
                    >
                        @if ($complete)

                            <svg
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="m5 12 4 4L19 6"/>
                            </svg>

                        @else
                            {{ $number }}
                        @endif
                    </div>

                    <p
                        @class([
                            'mt-3 text-xs font-semibold',
                            'text-blue-700' => $active,
                            'text-slate-800' => $complete,
                            'text-slate-400' =>
                                ! $active && ! $complete,
                        ])
                    >
                        {{ $step['title'] }}
                    </p>

                    <p
                        @class([
                            'mt-1 text-[11px]',
                            'text-blue-600' => $active,
                            'text-slate-500' => $complete,
                            'text-slate-400' =>
                                ! $active && ! $complete,
                        ])
                    >
                        {{ $complete
                            ? 'Selesai'
                            : ($active
                                ? 'Sedang Aktif'
                                : $step['subtitle']) }}
                    </p>

                </li>

            @endforeach

        </ol>
    </div>
</nav>
