@props([
    'records',
    'mode' => 'monitoring',
])

@php($isHistory = $mode === 'history')

<x-ui.table class="mt-5 rounded-xl border border-slate-100">
        <thead>
            <tr class="border-b border-slate-100 bg-slate-50/70 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                <th scope="col" class="px-4 py-4">
                    {{ $isHistory ? 'Tanggal' : 'Karyawan' }}
                </th>
                <th scope="col" class="px-4 py-4">Jam Masuk</th>
                <th scope="col" class="px-4 py-4">Jam Keluar</th>
                <th scope="col" class="px-4 py-4">Status Pencatatan</th>
                @unless ($isHistory)
                    <th scope="col" class="px-4 py-4 text-center">Aksi</th>
                @endunless
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($records as $row)
                <tr wire:key="attendance-{{ $isHistory ? 'history-' . md5($row['date']) : 'employee-' . $row['id'] }}"
                    class="transition-colors hover:bg-slate-50">
                    <td class="px-4 py-4">
                        @if ($isHistory)
                            <span class="whitespace-nowrap text-sm text-slate-800">{{ $row['date'] }}</span>
                        @else
                            <div class="min-w-44">
                                <p class="font-semibold text-slate-900">{{ $row['name'] }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $row['employee_code'] }} · {{ $row['position'] }}</p>
                            </div>
                        @endif
                    </td>
                    @foreach (['check_in', 'check_out'] as $field)
                        <td class="px-4 py-4">
                            <span @class([
                                'text-sm tabular-nums',
                                'font-semibold text-slate-800' => filled($row[$field]),
                                'text-slate-400' => blank($row[$field]),
                            ])>{{ $row[$field] ?? '—' }}</span>
                        </td>
                    @endforeach
                    <td class="px-4 py-4">
                        <x-presensi.status-badge :status="$row['status']" />
                    </td>
                    @unless ($isHistory)
                        <td class="px-4 py-4 text-center">
                            <x-ui.button variant="soft" size="sm"
                                :href="route('admin.presensi.history', ['employee' => $row['id']])">
                                Lihat Riwayat
                            </x-ui.button>
                        </td>
                    @endunless
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $isHistory ? 4 : 5 }}" class="px-4 py-12 text-center text-sm text-slate-500">
                        {{ $isHistory ? 'Belum ada riwayat presensi untuk ditampilkan.' : 'Belum ada catatan presensi untuk ditampilkan.' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
</x-ui.table>
