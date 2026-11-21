@props([
    'columns',
    'records',
    'emptyMessage' => 'Data belum tersedia.',
])

<x-ui.table class="mt-5 rounded-xl border border-slate-200">
    <thead>
        <tr
            class="border-b border-slate-200 bg-slate-100/80
                   text-left text-xs font-semibold uppercase
                   tracking-wide text-slate-600"
        >
            <th scope="col" class="px-5 py-4">Nama</th>

            @foreach ($columns as $column)
                <th scope="col" class="whitespace-nowrap px-5 py-4">
                    {{ $column['label'] }}
                </th>
            @endforeach
        </tr>
    </thead>

    <tbody class="divide-y divide-slate-200/80">
        @forelse ($records as $row)
            <tr
                wire:key="rekap-row-{{ $row['id'] }}"
                class="transition-colors hover:bg-slate-50"
            >
                {{-- Identitas Karyawan --}}
                <td class="px-5 py-5">
                    <div class="flex min-w-44 items-center gap-3">
                        <x-ui.avatar
                            :name="$row['name']"
                            :src="$row['photo_url'] ?? null"
                        />

                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-slate-900">
                                {{ $row['name'] }}
                            </p>

                            <p class="mt-1.5 text-[13px] leading-5 text-slate-600">
                                {{ $row['employee_code'] }}
                            </p>
                        </div>
                    </div>
                </td>

                {{-- Kolom Data --}}
                @foreach ($columns as $column)
                    @php($value = $row[$column['key']] ?? null)

                    <td class="px-5 py-5">
                        <span
                            @class([
                                'whitespace-nowrap text-sm tabular-nums',
                                'font-semibold text-slate-900' => $value !== null,
                                'text-slate-400' => $value === null,
                            ])
                        >
                            {{ $value ?? '—' }}
                        </span>

                        @if ($value !== null && isset($column['caption']))
                            <x-presensi.source-label :source="$row[$column['caption']] ?? null" />
                        @endif
                    </td>
                @endforeach
            </tr>
        @empty
            <tr>
                <td
                    colspan="{{ count($columns) + 1 }}"
                    class="px-5 py-14 text-center text-sm text-slate-500"
                >
                    {{ $emptyMessage }}
                </td>
            </tr>
        @endforelse
    </tbody>
</x-ui.table>