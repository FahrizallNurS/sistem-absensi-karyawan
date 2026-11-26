<div class="mx-auto flex w-full min-w-0 max-w-[1600px] flex-col gap-6 text-[#172033]">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="mt-0 mb-1.5 text-[25px] font-bold leading-tight text-[#172033]">Presensi</h1>
            <p class="m-0 text-[13px] text-[#71819b]">Pantau catatan presensi karyawan dan kelola lokasi kantor.</p>
        </div>
        @if ($activeTab === 'locations' && ! $showLocationForm)
            <x-ui.button type="button" wire:click="beginCreateLocation" class="owner-location-primary-button shrink-0">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Tambah Lokasi
            </x-ui.button>
        @endif
    </header>

    <nav class="owner-attendance-tabs flex flex-wrap items-center gap-7 border-b border-[#dce4f0]" aria-label="Navigasi presensi Owner">
        <button type="button" wire:click="showTab('monitoring')" @class([
            'relative -mb-px inline-flex appearance-none items-center border-0 bg-transparent px-1 py-3 text-sm font-semibold shadow-none outline-none transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2864ed]',
            'text-[#2864ed]' => $activeTab === 'monitoring',
            'text-[#71819b] hover:text-[#2864ed]' => $activeTab !== 'monitoring',
        ]) @if ($activeTab === 'monitoring') aria-current="page" @endif>
            Pemantauan Presensi
            @if ($activeTab === 'monitoring')<span class="absolute inset-x-0 -bottom-px h-[3px] rounded-full bg-[#2864ed]" aria-hidden="true"></span>@endif
        </button>
        <button type="button" wire:click="showTab('locations')" @class([
            'relative -mb-px inline-flex appearance-none items-center border-0 bg-transparent px-1 py-3 text-sm font-semibold shadow-none outline-none transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2864ed]',
            'text-[#2864ed]' => $activeTab === 'locations',
            'text-[#71819b] hover:text-[#2864ed]' => $activeTab !== 'locations',
        ]) @if ($activeTab === 'locations') aria-current="page" @endif>
            Lokasi Kantor
            @if ($activeTab === 'locations')<span class="absolute inset-x-0 -bottom-px h-[3px] rounded-full bg-[#2864ed]" aria-hidden="true"></span>@endif
        </button>
    </nav>

    @if ($activeTab === 'monitoring')

    <section class="grid grid-cols-4 gap-4 max-[1100px]:grid-cols-2 max-[650px]:gap-[10px]" aria-label="Ringkasan presensi">
        @foreach ([
            ['key' => 'semua', 'stat' => 'total', 'label' => 'Karyawan Aktif', 'tone' => 'blue'],
            ['key' => 'hadir', 'stat' => 'hadir', 'label' => 'Hadir', 'tone' => 'green'],
            ['key' => 'tidak-hadir', 'stat' => 'tidak', 'label' => 'Tidak Hadir', 'tone' => 'rose'],
            ['key' => 'terlambat', 'stat' => 'terlambat', 'label' => 'TERLAMBAT', 'tone' => 'orange'],
        ] as $card)
            @php
                $tone = match ($card['tone']) {
                    'green' => ['text' => 'text-[#16a34a]', 'icon' => 'M2 21a8 8 0 0 1 13.292-6 m1 4 2 2 4-4'],
                    'rose' => ['text' => 'text-[#e11d48]', 'icon' => 'M16.5 16.5 21 21 M2 21a8 8 0 0 1 11.531-7.18 M21.5 16.5 17 21'],
                    'orange' => ['text' => 'text-[#ea580c]', 'icon' => 'M12 6v6l4 2 M20 12v5 M20 21h.01 M21.25 8.2A10 10 0 1 0 16 21.16'],
                    default => ['text' => 'text-[#1247c4]', 'icon' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M16 3.128a4 4 0 0 1 0 7.744 M22 21v-2a4 4 0 0 0-3-3.87 M9 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8'],
                };
            @endphp
            <button type="button" wire:click="setStatusFilter('{{ $card['key'] }}')" wire:loading.attr="disabled" @class([
                'group box-border min-w-0 min-h-[116px] rounded-3xl border-[1.5px] border-transparent bg-white p-4 text-left transition-[transform,box-shadow,border-color] duration-[180ms] hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgb(15_23_42_/_8%)] focus-visible:outline-2 focus-visible:outline-[#2864ed] focus-visible:outline-offset-2 max-[650px]:p-3',
                'border-[#c5d5ff] shadow-[0_0_0_1px_rgb(40_100_237_/_12%),0_10px_24px_rgb(40_100_237_/_10%)]' => $statusFilter === $card['key'],
            ]) aria-pressed="{{ $statusFilter === $card['key'] ? 'true' : 'false' }}" title="Tampilkan {{ strtolower($card['label']) }}">
                <span class="flex items-center justify-between gap-2">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-[15px] bg-white/80 {{ $tone['text'] }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="{{ $tone['icon'] }}"/>@if (in_array($card['tone'], ['blue', 'green', 'rose'], true))<circle cx="{{ $card['tone'] === 'blue' ? 9 : 10 }}" cy="{{ $card['tone'] === 'blue' ? 7 : 8 }}" r="{{ $card['tone'] === 'blue' ? 4 : 5 }}"/>@endif</svg>
                    </span>
                    <span class="rounded-full bg-white/75 px-2 py-1 text-[10px] whitespace-nowrap {{ $tone['text'] }}">{{ $card['label'] }}</span>
                </span>
                <strong class="mt-[9px] block text-center text-[38px] leading-none {{ $tone['text'] }} max-[650px]:text-[31px]">{{ $this->attendanceStats[$card['stat']] }}</strong>
            </button>
        @endforeach
    </section>

    <section class="overflow-hidden rounded-[17px] border border-[#dce7ff] bg-white shadow-[0_2px_3px_rgb(15_23_42_/_3%)]">
        <div class="px-6 pt-[27px] pb-[18px] max-[650px]:px-4 max-[650px]:pt-5 max-[650px]:pb-[15px]">
            <h2 id="owner-attendance-table-title" class="mt-0 mb-1 text-base font-bold text-[#172033]">Daftar Presensi Hari Ini</h2>
            <p class="m-0 text-xs text-[#8190a9]">Aktivitas catatan kehadiran karyawan secara rinci hari ini.</p>
        </div>

        <div class="grid grid-cols-[minmax(180px,1fr)_176px_160px] gap-3 px-6 pb-4 max-[1100px]:grid-cols-[minmax(0,1fr)_160px] max-[650px]:grid-cols-1 max-[650px]:px-4 max-[650px]:pb-[15px]">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="⌕  Cari nama atau ID karyawan..." aria-label="Cari nama atau ID karyawan" class="h-9 min-w-0 rounded-[9px] border border-[#dce4f0] bg-[#f8fafc] px-[11px] font-sans text-xs text-[#334155] outline-none focus:border-[#2864ed] focus:shadow-[0_0_0_3px_rgb(40_100_237_/_8%)]" />
            <select wire:model.live="statusFilter" aria-label="Filter status presensi" class="h-9 min-w-0 rounded-[9px] border border-[#dce4f0] bg-[#f8fafc] px-[11px] font-sans text-xs text-[#334155] outline-none focus:border-[#2864ed] focus:shadow-[0_0_0_3px_rgb(40_100_237_/_8%)]">
                <option value="semua">Semua Status</option>
                <option value="hadir">Hadir</option>
                <option value="tidak-hadir">Tidak Hadir</option>
                <option value="terlambat">Terlambat</option>
                <option value="lembur">Lembur</option>
            </select>
            <input type="date" wire:model.live="selectedDate" aria-label="Tanggal presensi" class="h-9 min-w-0 rounded-[9px] border border-[#dce4f0] bg-[#f8fafc] px-[11px] font-sans text-xs text-[#334155] outline-none focus:border-[#2864ed] focus:shadow-[0_0_0_3px_rgb(40_100_237_/_8%)] max-[1100px]:col-span-2 max-[650px]:col-span-1" />
        </div>

        <div tabindex="0" role="region" aria-labelledby="owner-attendance-table-title" class="w-full overflow-x-auto focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2864ed]">
            <table class="w-full min-w-[980px] table-fixed border-collapse text-left">
                <colgroup>
                    <col class="w-[34%]">
                    <col class="w-[13%]">
                    <col class="w-[13%]">
                    <col class="w-[15%]">
                    <col class="w-[14%]">
                    <col class="w-[11%]">
                </colgroup>
                <thead class="bg-[#f8fafc]">
                    <tr>
                        @foreach (['KARYAWAN', 'JAM MASUK', 'JAM KELUAR', 'KETERLAMBATAN', 'STATUS', 'AKSI'] as $heading)
                            <th scope="col" @class([
                                'border-y border-[#e9eef6] px-4 py-[15px] text-[10px] font-semibold tracking-[0.04em] text-[#8a9bb5] whitespace-nowrap',
                                'text-center' => in_array($heading, ['STATUS', 'AKSI'], true),
                            ])>{{ $heading }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->paginatedAttendance as $record)
                        <tr wire:key="owner-attendance-{{ $record['id'] }}" class="hover:bg-[#fbfcff]">
                            <td class="border-b border-[#edf1f7] px-4 py-[14px] text-xs text-[#40506a]">
                                <div class="flex items-center gap-[11px]">
                                    <x-owner.avatar :name="$record['name']" :initials="$record['initials']" :src="$record['photo_url']" @class(['h-9 w-9 text-[11px] font-bold']) :fallback-class="match ($record['avatar_class']) { 'avatar-yellow' => 'bg-[#fef3c7] text-[#b45309]', 'avatar-purple' => 'bg-[#e0e7ff] text-[#6d28d9]', 'avatar-gray' => 'bg-[#f1f5f9] text-[#475569]', 'avatar-pink' => 'bg-[#ffe4e6] text-[#be123c]', default => 'bg-[#dbeafe] text-[#1d4ed8]' }" />
                                    <span class="min-w-0">
                                        <strong class="mb-[3px] block text-xs font-semibold text-[#172033]">{{ $record['name'] }}</strong>
                                        <small class="block text-[10px] leading-4 text-[#8ca0bd]">
                                            {{ $record['employee_code'] }} <span aria-hidden="true">·</span> {{ $record['position'] }}
                                        </small>
                                    </span>
                                </div>
                            </td>
                            <td class="border-b border-[#edf1f7] px-4 py-[14px] text-xs text-[#40506a] whitespace-nowrap">
                                @if ($record['presensi_status_key'] === 'tidak-hadir' || $record['check_in_muted'])
                                    <span class="text-[#91a2bc] italic">{{ $record['presensi_status_key'] === 'tidak-hadir' ? '—' : $record['check_in_display'] }}</span>
                                @else
                                    {{ $record['check_in_display'] }}
                                @endif
                                @if ($record['presensi_status_key'] !== 'tidak-hadir' && ! $record['check_in_muted'])
                                    <x-presensi.source-label :source="$record['check_in_source']" />
                                @endif
                            </td>
                            <td class="border-b border-[#edf1f7] px-4 py-[14px] text-xs text-[#40506a] whitespace-nowrap">
                                {{ $record['presensi_status_key'] === 'tidak-hadir' ? '—' : $record['check_out_display'] }}
                                @if ($record['presensi_status_key'] !== 'tidak-hadir' && filled($record['check_out_display']) && $record['check_out_display'] !== '—')
                                    <x-presensi.source-label :source="$record['check_out_source']" />
                                @endif
                            </td>
                            <td class="border-b border-[#edf1f7] px-4 py-[14px] text-xs text-[#40506a] whitespace-nowrap">
                                @if (filled($record['lateness_display']))
                                    <span class="font-semibold tabular-nums text-[#b45309]">{{ $record['lateness_display'] }}</span>
                                @else
                                    <span class="text-[#91a2bc]">—</span>
                                @endif
                            </td>
                            <td class="border-b border-[#edf1f7] px-4 py-[14px] text-center text-xs text-[#40506a] whitespace-nowrap">
                                <span @class([
                                    'inline-flex items-center gap-1.5 rounded-lg border px-[10px] py-1 text-[11px] font-medium',
                                    'border-[#bbf7d0] bg-[#e8faf2] text-[#059669]' => $record['presensi_status_key'] === 'hadir',
                                    'border-[#fecdd3] bg-[#fff0f2] text-[#be123c]' => $record['presensi_status_key'] === 'tidak-hadir',
                                    'border-[#fed7aa] bg-[#fff3d6] text-[#b45309]' => $record['presensi_status_key'] === 'terlambat',
                                    'border-[#ddd6fe] bg-[#f3e8ff] text-[#6d28d9]' => $record['presensi_status_key'] === 'lembur',
                                ])>{{ $record['presensi_status_label'] }}</span>
                            </td>
                            <td class="border-b border-[#edf1f7] px-4 py-[14px] text-center text-xs whitespace-nowrap">
                                <a class="inline-flex min-w-[66px] items-center justify-center rounded-lg border border-[#d4e3ff] bg-[#f5f9ff] px-[10px] py-[7px] text-[11px] text-[#1458f5] hover:border-[#2864ed] hover:bg-[#eaf1ff]" href="{{ route('owner.presensi.riwayat', ['employeeId' => $record['id']]) }}">Riwayat</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($this->paginatedAttendance->total() === 0)
            <div class="px-4 py-7 text-center text-xs text-[#8190a9]" role="status">Tidak ada data yang sesuai dengan filter.</div>
        @endif

        <div class="flex items-center justify-between gap-3 border-t border-[#edf1f7] px-6 py-[14px] max-[650px]:items-start max-[650px]:flex-col max-[650px]:px-4">
            <span class="text-[11px] text-[#71819b]" aria-live="polite">
                @if ($this->paginatedAttendance->total() > 0)
                    Menampilkan {{ $this->paginatedAttendance->firstItem() }}–{{ $this->paginatedAttendance->lastItem() }} dari {{ $this->paginatedAttendance->total() }} data presensi
                @else
                    Menampilkan 0 dari {{ count($this->attendanceRecords) }} data presensi
                @endif
            </span>
            @if ($this->paginatedAttendance->total() > 0)
                <nav class="flex items-center gap-[5px]" aria-label="Navigasi halaman presensi">
                    <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($this->paginatedAttendance->onFirstPage()) class="min-w-8 h-[33px] rounded-lg border border-transparent px-[9px] text-[11px] text-[#475569] hover:border-[#dce4f0] hover:bg-[#f8fafc] disabled:cursor-not-allowed disabled:border-[#e7ebf2] disabled:text-[#b9c4d5]">Sebelumnya</button>
                    @for ($page = 1; $page <= $this->paginatedAttendance->lastPage(); $page++)
                        <button type="button" wire:click="setPage({{ $page }})" wire:loading.attr="disabled" @if ($page === $this->paginatedAttendance->currentPage()) aria-current="page" @endif @class([
                            'min-w-8 h-[33px] rounded-lg border px-[9px] text-[11px]',
                            'border-[#2864ed] bg-[#2864ed] text-white' => $page === $this->paginatedAttendance->currentPage(),
                            'border-transparent text-[#475569] hover:border-[#dce4f0] hover:bg-[#f8fafc]' => $page !== $this->paginatedAttendance->currentPage(),
                        ])>{{ $page }}</button>
                    @endfor
                    <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled(! $this->paginatedAttendance->hasMorePages()) class="min-w-8 h-[33px] rounded-lg border border-transparent px-[9px] text-[11px] text-[#475569] hover:border-[#dce4f0] hover:bg-[#f8fafc] disabled:cursor-not-allowed disabled:border-[#e7ebf2] disabled:text-[#b9c4d5]">Berikutnya</button>
                </nav>
            @endif
        </div>
    </section>
    @else
        @include('livewire.owner.attendance.locations')
    @endif
</div>
