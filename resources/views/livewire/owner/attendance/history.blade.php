<div class="mx-auto flex w-full min-w-0 max-w-[960px] flex-col gap-[10px] text-[#172033]">
    <div class="mb-[14px] flex justify-start">
        <a href="{{ route('owner.presensi') }}" class="inline-flex items-center justify-center gap-2 rounded-md border border-[#dce4f0] bg-white px-[14px] py-2 text-[13px] font-semibold text-[#374151] transition-colors hover:border-[#2864ed] hover:bg-[#f3f7ff] hover:text-[#1749c5]">
            <span aria-hidden="true">←</span>
            Kembali
        </a>
    </div>

    <header class="mb-1">
        <h1 class="mt-0 mb-1.5 text-[25px] font-bold text-[#172033] max-[650px]:text-[21px]">Riwayat Presensi Karyawan</h1>
        <p class="m-0 text-[13px] text-[#71819b]">Lihat catatan jam masuk dan keluar karyawan berdasarkan periode.</p>
    </header>

    <section class="flex items-center gap-[17px] rounded-[17px] border border-[#e2e8f2] bg-white p-5 shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[650px]:p-[15px]" aria-label="Profil karyawan">
        <x-owner.avatar :name="$employee['name']" :initials="$employee['initials']" :src="$employee['photo_url']" class="h-[62px] w-[62px] text-lg font-bold max-[650px]:h-[50px] max-[650px]:w-[50px]" />
        <div class="min-w-0">
            <h2 class="mt-0 mb-1.5 text-lg font-bold text-[#172033]">{{ $employee['name'] }}</h2>
            <p class="mb-1 mt-0 text-[11px] text-[#8ca0bd]">ID Karyawan: {{ $employee['employee_code'] }}</p>
            <small class="text-[11px] text-[#71819b]">{{ $employee['division'] }}</small>
        </div>
        <span class="ml-auto min-w-[70px] rounded-full border border-[#a7f3d0] bg-[#ecfdf5] px-3 py-[5px] text-center text-[11px] text-[#059669]">Aktif</span>
    </section>

    <section class="mt-0 rounded-[17px] border border-[#e2e8f2] bg-white px-6 py-[25px] shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[650px]:px-[14px] max-[650px]:py-[18px]">
        <div class="mb-[21px]">
            <h2 class="mt-0 mb-1 text-lg font-bold text-[#172033]">Catatan Absensi</h2>
            <p class="m-0 text-xs text-[#8190a9]">Riwayat waktu masuk dan keluar karyawan melalui sidik jari dan aplikasi seluler.</p>
        </div>

        <div class="mb-[9px] flex flex-wrap items-center gap-3 max-[1100px]:items-start max-[1100px]:flex-col">
            <div class="flex items-center gap-2 max-[650px]:flex-wrap">
                <label for="history-start" class="whitespace-nowrap text-[11px] text-[#71819b]">Periode Presensi:</label>
                <input id="history-start" type="date" wire:model.live="startDate" class="h-9 w-[145px] rounded-[9px] border border-[#dce4f0] bg-white px-[11px] font-sans text-xs text-[#334155] outline-none focus:border-[#2864ed] focus:shadow-[0_0_0_3px_rgb(40_100_237_/_8%)] max-[650px]:w-[125px]" />
                <span class="text-xs text-[#71819b]">–</span>
                <input id="history-end" type="date" wire:model.live="endDate" class="h-9 w-[145px] rounded-[9px] border border-[#dce4f0] bg-white px-[11px] font-sans text-xs text-[#334155] outline-none focus:border-[#2864ed] focus:shadow-[0_0_0_3px_rgb(40_100_237_/_8%)] max-[650px]:w-[125px]" />
            </div>

            <div class="flex items-center gap-2">
                <label for="history-status" class="whitespace-nowrap text-[11px] text-[#71819b]">Status:</label>
                <select id="history-status" wire:model.live="statusFilter" class="h-9 w-[135px] rounded-[9px] border border-[#dce4f0] bg-white px-[11px] font-sans text-xs text-[#334155] outline-none focus:border-[#2864ed] focus:shadow-[0_0_0_3px_rgb(40_100_237_/_8%)]">
                    <option value="semua">Semua Status</option>
                    <option value="hadir">Hadir</option>
                    <option value="tidak-hadir">Tidak Hadir</option>
                    <option value="terlambat">Terlambat</option>
                    <option value="lembur">Lembur</option>
                </select>
            </div>

            <button type="button" wire:click="resetFilters" class="ml-auto inline-flex h-9 items-center justify-center gap-1.5 rounded-[9px] border border-[#dce4f0] bg-white px-3 font-sans text-[11px] text-[#475569] transition-colors hover:bg-[#f8fafc] max-[1100px]:ml-0">
                <span aria-hidden="true">↻</span>
                Reset Filter
            </button>
        </div>

        <div class="w-full overflow-x-auto rounded-xl border border-[#edf1f7]">
            <table class="w-full min-w-[600px] border-collapse text-left">
                <thead class="bg-[#f8fafc]">
                    <tr>
                        @foreach (['TANGGAL', 'JAM MASUK', 'JAM KELUAR', 'STATUS PENCATATAN'] as $heading)
                            <th class="border-y border-[#e9eef6] px-4 py-[15px] text-[10px] font-semibold tracking-[0.04em] text-[#8a9bb5] whitespace-nowrap">{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->paginatedHistory as $record)
                        <tr wire:key="history-{{ $record['date'] }}" class="hover:bg-[#fbfcff]">
                            <td class="h-[34px] border-b border-[#edf1f7] px-4 py-[13px] text-xs text-[#172033] whitespace-nowrap">{{ $record['date_label'] }}</td>
                            <td class="h-[34px] border-b border-[#edf1f7] px-4 py-[13px] text-xs font-semibold text-[#172033] whitespace-nowrap">
                                {{ $record['check_in'] }}
                                <x-presensi.source-label :source="$record['check_in_source']" />
                            </td>
                            <td class="h-[34px] border-b border-[#edf1f7] px-4 py-[13px] text-xs font-semibold text-[#172033] whitespace-nowrap">
                                {{ $record['check_out'] }}
                                <x-presensi.source-label :source="$record['check_out_source']" />
                            </td>
                            <td class="h-[34px] border-b border-[#edf1f7] px-4 py-[13px] whitespace-nowrap">
                                <span @class([
                                    'inline-flex w-fit items-center justify-center rounded-lg border px-[10px] py-1 text-[11px] font-medium leading-[1.2]',
                                    'border-[#a7f3d0] bg-[#e8faf2] text-[#059669]' => $record['display_status_key'] === 'hadir',
                                    'border-[#e2e8f0] bg-[#f1f5f9] text-[#475569]' => $record['display_status_key'] === 'tidak-hadir',
                                    'border-[#fed7aa] bg-[#fff3d6] text-[#b45309]' => $record['display_status_key'] === 'terlambat',
                                    'border-[#ddd6fe] bg-[#f3e8ff] text-[#6d28d9]' => $record['display_status_key'] === 'lembur',
                                ])>{{ $record['display_status_label'] }}</span>
                            </td>
                        </tr>
                    @empty
                        @if (count($this->historyRecords) === 0)
                            <tr>
                                <td colspan="4" class="px-4 py-7 text-center text-xs text-[#8190a9]">Belum ada riwayat presensi.</td>
                            </tr>
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>

        @if (count($this->historyRecords) > 0 && count($this->filteredHistory) === 0)
            <div class="py-7 text-center text-xs text-[#8190a9]" role="status">Tidak ada riwayat yang sesuai dengan filter.</div>
        @endif

        <div class="flex items-center justify-between gap-3 border-t border-[#edf1f7] px-6 py-[14px] max-[650px]:items-start max-[650px]:flex-col max-[650px]:px-4">
            <span class="text-[11px] text-[#71819b]" aria-live="polite">
                @if (count($this->filteredHistory) === 0)
                    Menampilkan 0 dari 0 entri
                @else
                    Menampilkan {{ $this->paginatedHistory->firstItem() }}–{{ $this->paginatedHistory->lastItem() }} dari {{ $this->paginatedHistory->total() }} entri
                @endif
            </span>
            <nav class="flex flex-wrap items-center justify-end gap-1.5 max-[650px]:justify-start" aria-label="Navigasi halaman riwayat presensi">
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($this->paginatedHistory->onFirstPage()) aria-label="Halaman sebelumnya" class="inline-flex min-h-[34px] items-center justify-center rounded-md border border-[#d1d5db] bg-white px-[11px] py-[7px] text-xs leading-[1.2] text-[#374151] disabled:cursor-not-allowed disabled:opacity-70">Sebelumnya</button>
                @foreach ($this->paginationPages as $page)
                    @if ($page === '…')
                        <span class="inline-flex min-w-6 items-center justify-center px-0.5 text-xs text-[#6b7280]" aria-hidden="true">…</span>
                    @else
                        <button type="button" wire:click="setPage({{ $page }})" wire:loading.attr="disabled" @if ($page === $this->paginatedHistory->currentPage()) aria-current="page" @endif @class([
                            'inline-flex min-h-[34px] min-w-8 items-center justify-center rounded-md border px-[11px] py-[7px] text-xs leading-[1.2]',
                            'border-[#2563eb] bg-[#2563eb] text-white' => $page === $this->paginatedHistory->currentPage(),
                            'border-[#d1d5db] bg-white text-[#374151] hover:border-[#9ca3af]' => $page !== $this->paginatedHistory->currentPage(),
                        ])>{{ $page }}</button>
                    @endif
                @endforeach
                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled(! $this->paginatedHistory->hasMorePages()) aria-label="Halaman selanjutnya" class="inline-flex min-h-[34px] items-center justify-center rounded-md border border-[#d1d5db] bg-white px-[11px] py-[7px] text-xs leading-[1.2] text-[#374151] disabled:cursor-not-allowed disabled:opacity-70">Selanjutnya</button>
            </nav>
        </div>
    </section>
</div>
