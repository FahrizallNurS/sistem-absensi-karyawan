@props([
    'records',
    'mode' => 'monitoring',
    'date' => '',
    'hasActiveFilters' => false,
])

@php
    $isHistory = $mode === 'history';

    $timeFields = [
        'check_in',
        'check_out',
    ];

    $emptyMessage = match (true) {
        $hasActiveFilters => 'Tidak ada data presensi yang sesuai dengan filter.',
        $isHistory => 'Belum ada riwayat presensi untuk ditampilkan.',
        default => 'Belum ada catatan presensi untuk ditampilkan.',
    };
@endphp

<x-ui.table class="mt-5 rounded-xl border border-slate-200">

    {{-- Header Tabel --}}
    <thead>
        <tr
            class="border-b border-slate-200
                   bg-slate-100/80 text-left
                   text-xs font-semibold uppercase
                   tracking-wide text-slate-600"
        >
            <th
                scope="col"
                @class([
                    'px-5 py-4',
                    'w-[34%]' => ! $isHistory,
                    'w-[28%]' => $isHistory,
                ])
            >
                {{ $isHistory ? 'Tanggal' : 'Karyawan' }}
            </th>

            @foreach ($timeFields as $field)
                <th
                    scope="col"
                    @class([
                        'whitespace-nowrap px-5 py-4',
                        'w-[12%]' => ! $isHistory,
                        'w-[16%]' => $isHistory,
                    ])
                >
                    {{ $field === 'check_in'
                        ? 'Jam Masuk'
                        : 'Jam Keluar' }}
                </th>
            @endforeach

            <th
                scope="col"
                @class([
                    'whitespace-nowrap px-5 py-4',
                    'w-[12%]' => ! $isHistory,
                    'w-[16%]' => $isHistory,
                ])
            >
                Keterlambatan
            </th>

            <th
                scope="col"
                @class([
                    'whitespace-nowrap px-5 py-4',
                    'w-[22%]' => ! $isHistory,
                    'w-[32%]' => $isHistory,
                ])
            >
                Status
            </th>

            @unless ($isHistory)
                <th
                    scope="col"
                    class="w-[16%] px-5 py-4 text-center"
                >
                    Aksi
                </th>
            @endunless
        </tr>
    </thead>

    {{-- Body Tabel --}}
    <tbody class="divide-y divide-slate-200/80">

        @forelse ($records as $row)

            @php
                $isHighlighted = $isHistory
                    && ($row['is_highlighted'] ?? false);
            @endphp

            <tr
                wire:key="attendance-{{ $isHistory
                    ? 'history-' . $row['date_iso']
                    : 'employee-' . $row['id'] }}"
                @if ($isHighlighted) aria-current="date" @endif
                @class([
                    'transition-colors',
                    'bg-blue-50/70 ring-1 ring-inset ring-blue-200 hover:bg-blue-50'
                        => $isHighlighted,
                    'hover:bg-slate-50' => ! $isHighlighted,
                ])
            >

                {{-- Tanggal / Identitas Karyawan --}}
                <td class="px-5 py-5">

                    @if ($isHistory)

                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="whitespace-nowrap text-sm
                                       font-semibold text-slate-800"
                            >
                                {{ $row['date'] }}
                            </span>

                            @if ($isHighlighted)
                                <span
                                    class="inline-flex items-center
                                           rounded-full bg-blue-100
                                           px-2 py-0.5 text-[11px]
                                           font-semibold text-blue-700"
                                >
                                    Tanggal dipilih
                                </span>
                            @endif
                        </div>

                    @else

                        <div class="flex min-w-44 items-center gap-3">
                            <x-ui.avatar :name="$row['name']" :src="$row['photo_url'] ?? null" />

                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">
                                    {{ $row['name'] }}
                                </p>

                                <p class="mt-1 text-[13px] leading-5 text-slate-600">
                                    {{ $row['employee_code'] }}
                                    · {{ $row['position'] }}
                                </p>
                            </div>
                        </div>

                    @endif
                </td>

                @foreach ($timeFields as $field)
                    <td class="px-5 py-5">
                        <span
                            @class([
                                'whitespace-nowrap text-sm tabular-nums',
                                'font-semibold text-slate-900'
                                    => filled($row[$field]),
                                'text-slate-400'
                                    => blank($row[$field]),
                            ])
                        >
                            {{ $row[$field] ?? '—' }}
                        </span>

                        @if ($field === 'check_out' && filled($row[$field]) && ($row['auto_checkout'] ?? false))
                            <span class="ml-1.5 inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-500">
                                otomatis
                            </span>
                        @endif
                    </td>
                @endforeach

                {{-- Keterlambatan --}}
                <td class="px-5 py-5">
                    <span
                        @class([
                            'whitespace-nowrap text-sm tabular-nums',
                            'font-semibold text-slate-900'
                                => filled($row['late']),
                            'text-slate-400'
                                => blank($row['late']),
                        ])
                    >
                        {{ $row['late'] ?? '—' }}
                    </span>
                </td>

                {{-- Status Pencatatan --}}
                <td class="px-5 py-5">
                    <x-presensi.status-badge
                        :status="$row['status']"
                    />
                </td>

                {{-- Aksi khusus Monitoring --}}
                @unless ($isHistory)
                    <td class="px-5 py-5 text-center">

                        <x-ui.button
                            variant="soft"
                            size="sm"
                            class="font-semibold"
                            :href="route('admin.presensi.history', [
                                'employee' => $row['id'],
                                'date' => $date ?: null,
                            ])"
                        >
                            Lihat Riwayat
                        </x-ui.button>

                    </td>
                @endunless

            </tr>

        @empty

            <tr>
                <td
                    colspan="{{ $isHistory ? 5 : 6 }}"
                    class="px-5 py-12 text-center
                           text-sm text-slate-500"
                >
                    {{ $emptyMessage }}
                </td>
            </tr>

        @endforelse

    </tbody>
</x-ui.table>
