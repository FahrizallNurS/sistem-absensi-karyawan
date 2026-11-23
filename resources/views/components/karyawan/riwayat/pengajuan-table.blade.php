@props([
    'records',
    'periodLabel',
    'sortOptions',
    'hasActiveFilters' => false,
])

@php
    $headerCell = 'whitespace-nowrap px-4 py-3 sm:px-6 sm:py-3.5';
    $bodyCell = 'px-4 py-3.5 sm:px-6 sm:py-4';
@endphp

<x-ui.table-card
    title="Riwayat pengajuan"
    :records="$records"
    wire:loading.class="opacity-60"
    wire:target="applyFilters,clearFilters,sort,previousPage,nextPage,setPage"
>
    <x-slot:badge>
        <div class="flex shrink-0 flex-col items-end gap-2 sm:flex-row sm:items-center sm:gap-3">

            {{-- Urutan tanggal pengajuan; berlaku langsung --}}
            <label class="flex items-center gap-2 text-xs text-slate-500">
                <span>Urutkan</span>

                <span class="relative">
                    <select
                        wire:model.live="sort"
                        class="h-9 cursor-pointer appearance-none rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-xs font-medium text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    >
                        @foreach ($sortOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    <x-ui.icon
                        name="chevron-down"
                        class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"
                    />
                </span>
            </label>
        </div>
    </x-slot:badge>

    <div class="mt-4 sm:mt-5">
        <div
            tabindex="0"
            role="region"
            aria-label="Tabel riwayat pengajuan, dapat digeser ke samping"
            class="overflow-x-auto rounded-xl border border-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
        >
            <table class="w-full min-w-[860px] border-collapse text-left">
                <thead class="bg-slate-50">
                    <tr class="text-xs font-semibold text-slate-500">
                        <th scope="col" class="{{ $headerCell }}">No.</th>
                        <th scope="col" class="{{ $headerCell }}">Tanggal Pengajuan</th>
                        <th scope="col" class="{{ $headerCell }}">Jenis</th>
                        <th scope="col" class="{{ $headerCell }}">Tanggal Kejadian</th>
                        <th scope="col" class="{{ $headerCell }}">Status</th>
                        <th scope="col" class="{{ $headerCell }} text-right">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                    @forelse ($records as $row)
                        <tr
                            wire:key="pengajuan-{{ $row['uid'] }}"
                            class="transition-colors hover:bg-slate-50/70"
                        >
                            {{-- No. berlanjut antarhalaman --}}
                            <td class="{{ $bodyCell }} tabular-nums text-slate-400">
                                {{ str_pad((string) ($records->firstItem() + $loop->index), 2, '0', STR_PAD_LEFT) }}
                            </td>

                            <td class="{{ $bodyCell }} whitespace-nowrap">
                                <span class="font-medium text-slate-800">{{ $row['submitted_date'] }}</span>
                                <span class="block text-xs tabular-nums text-slate-400">{{ $row['submitted_time'] }}</span>
                            </td>

                            <td class="{{ $bodyCell }} whitespace-nowrap">
                                <span class="font-semibold text-slate-800">{{ $row['type_label'] }}</span>
                                @if (filled($row['purpose']))
                                    <span class="block text-xs text-slate-500">{{ $row['purpose'] }}</span>
                                @endif
                            </td>

                            <td class="{{ $bodyCell }} whitespace-nowrap">
                                <span class="font-medium text-slate-800">{{ $row['event_label'] }}</span>
                                @if (filled($row['event_extra']))
                                    <span class="block text-xs tabular-nums text-slate-500">{{ $row['event_extra'] }}</span>
                                @endif
                            </td>

                            <td class="{{ $bodyCell }}">
                                <x-karyawan.riwayat.submission-status :status="$row['status']" />
                            </td>

                            <td class="{{ $bodyCell }} text-right">
                                <button
                                    type="button"
                                    wire:click="openDetail('{{ $row['type'] }}', {{ $row['id'] }})"
                                    class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs font-semibold text-blue-600 transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                >
                                    <x-ui.icon name="eye" class="h-4 w-4" />
                                    Lihat detail
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                    <x-ui.icon name="file-text" class="h-5 w-5" />
                                </span>

                                <p class="mt-3 text-sm font-semibold text-slate-700">
                                    {{ $hasActiveFilters ? 'Tidak ada data yang sesuai' : 'Belum ada pengajuan' }}
                                </p>

                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $hasActiveFilters
                                        ? 'Ubah atau reset filter untuk melihat pengajuan lainnya.'
                                        : 'Pengajuanmu pada '.$periodLabel.' akan muncul di sini.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-ui.table-card>