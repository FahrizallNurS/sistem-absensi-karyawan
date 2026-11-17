<div class="mx-auto flex w-full min-w-0 max-w-[1600px] flex-col gap-3 text-[#172033]">
    <header>
        <h1 class="mt-0 mb-1.5 text-[25px] font-bold leading-tight max-[650px]:text-[21px]">{{ $pageConfig['title'] }}</h1>
        <p class="m-0 text-[13px] text-[#71819b]">{{ $pageConfig['description'] }}</p>
    </header>

    @php($requests = $this->paginatedRequests)
    <section class="min-w-0 overflow-hidden rounded-[14px] border border-[#e0e8f4] bg-white shadow-[0_2px_3px_rgb(15_23_42_/_3%)]" aria-label="Daftar pengajuan">
        <div class="px-6 pt-[25px] pb-4 max-[650px]:px-4 max-[650px]:pt-5">
            <h2 class="m-0 text-[17px] font-bold text-[#172033]">{{ $pageConfig['list_title'] }}</h2>
        </div>

        <div class="grid grid-cols-[minmax(260px,2fr)_repeat(2,minmax(180px,1fr))] items-center gap-4 px-6 pb-4 max-[1100px]:grid-cols-[minmax(0,1fr)_minmax(140px,0.7fr)] max-[650px]:grid-cols-1 max-[650px]:gap-3 max-[650px]:px-4 max-[650px]:pb-[15px]">
            <label class="flex h-[38px] min-w-0 items-center gap-2 rounded-[9px] border border-[#dce4f0] bg-[#eef4ff] px-[11px] focus-within:border-[#7ba5ff] focus-within:shadow-[0_0_0_3px_rgb(37_99_235_/_8%)]">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-[#7c879c]"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau ID karyawan..." aria-label="Cari nama atau ID karyawan" class="h-full w-full min-w-0 border-0 bg-transparent p-0 font-sans text-xs text-[#172033] outline-none placeholder:text-[#7c879c]" />
            </label>
            <select wire:model.live="statusFilter" aria-label="Filter status pengajuan" class="h-[38px] min-w-0 rounded-[9px] border border-[#dce4f0] bg-[#eef4ff] px-[11px] font-sans text-xs text-[#172033] outline-none focus:border-[#7ba5ff] focus:shadow-[0_0_0_3px_rgb(37_99_235_/_8%)]">
                <option value="semua">Semua Status</option>
                <option value="menunggu">Menunggu</option>
                <option value="disetujui">Disetujui</option>
                <option value="ditolak">Ditolak</option>
            </select>
            <input type="month" wire:model.live="monthFilter" aria-label="Pilih bulan pengajuan" class="h-[38px] min-w-0 rounded-[9px] border border-[#dce4f0] bg-[#eef4ff] px-[11px] font-sans text-xs text-[#172033] outline-none focus:border-[#7ba5ff] focus:shadow-[0_0_0_3px_rgb(37_99_235_/_8%)]" />
        </div>

        <div class="w-full overflow-x-auto">
            <table class="w-full min-w-[880px] border-collapse text-left">
                <thead class="bg-[#f4f7ff]"><tr>
                    @foreach (['KARYAWAN', 'ID', 'TANGGAL PENGAJUAN', $pageConfig['date_column'], $pageConfig['value_column'], 'STATUS', 'AKSI'] as $heading)
                        <th scope="col" class="whitespace-nowrap border-y border-[#dfe7f3] px-4 py-[18px] text-[10px] font-bold tracking-[0.04em] text-[#737c91]">{{ $heading }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @forelse ($requests as $item)
                        @php($statusStyle = match ($item['status_key']) {
                            'disetujui' => 'border-[#a7f3d0] bg-[#dcfce7] text-[#047857]',
                            'ditolak' => 'border-[#fecaca] bg-[#fee2e2] text-[#b91c1c]',
                            default => 'border-[#fde68a] bg-[#fef3c7] text-[#b45309]',
                        })
                        <tr wire:key="submission-{{ $item['request_code'] }}" class="border-b border-[#e4eaf4] last:border-b-0 hover:bg-[#f9fbff]">
                            <td class="whitespace-nowrap px-4 py-[17px] text-xs text-[#434d63]"><div class="flex items-center gap-3">
                                <span @class(['flex h-[34px] w-[34px] shrink-0 items-center justify-center rounded-full text-[11px] font-bold', 'bg-[#f3e8ff] text-[#9333ea]' => $loop->iteration % 2 === 0, 'bg-[#dbe5ff] text-[#1d4ed8]' => $loop->iteration % 2 !== 0])>{{ $item['initials'] }}</span>
                                <strong class="max-w-[110px] whitespace-normal text-xs font-semibold leading-[1.6] text-[#10213d]">{{ $item['employee_name'] }}</strong>
                            </div></td>
                            <td class="whitespace-nowrap px-4 py-[17px] text-xs text-[#434d63]">{{ $item['employee_id'] }}</td>
                            <td class="whitespace-nowrap px-4 py-[17px] text-xs text-[#434d63]">{{ $item['submitted_label'] }}</td>
                            <td class="whitespace-nowrap px-4 py-[17px] text-xs text-[#434d63]">{{ $item['date_label'] }}</td>
                            <td class="whitespace-nowrap px-4 py-[17px] text-xs text-[#434d63]">{{ $item['table_value'] }}</td>
                            <td class="whitespace-nowrap px-4 py-[17px] text-xs text-[#434d63]"><span class="inline-flex items-center justify-center gap-[5px] rounded-md border px-[9px] py-[5px] text-[11px] font-medium leading-[1.2] {{ $statusStyle }}"><i class="h-1.5 w-1.5 rounded-full bg-current"></i>{{ $item['status'] }}</span></td>
                            <td class="whitespace-nowrap px-4 py-[17px] text-center"><button type="button" wire:click="openRequest('{{ $item['request_code'] }}')" class="inline-flex items-center justify-center gap-[7px] rounded-lg border-0 bg-[#e0eafe] px-[11px] py-[7px] text-[11px] font-semibold text-[#0754ee] hover:bg-[#cbdcff]">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-[13px] w-[13px]"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>Detail
                            </button></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-7 text-center text-xs text-[#71819b]">Tidak ada pengajuan yang sesuai dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @php($total = $requests->total())
        @php($first = $total > 0 ? $requests->firstItem() : 0)
        @php($last = $total > 0 ? $requests->lastItem() : 0)
        <footer class="flex items-center justify-between gap-[14px] border-t border-[#e1e8f2] px-6 py-[15px] max-[650px]:flex-col max-[650px]:items-start max-[650px]:px-4 max-[650px]:py-[14px]">
            <span class="text-xs text-[#434d63]">Menampilkan {{ $first }}–{{ $last }} dari {{ $total }} data pengajuan</span>
            <nav class="flex items-center gap-[5px] max-[650px]:flex-wrap" aria-label="Navigasi halaman pengajuan">
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($requests->onFirstPage()) aria-label="Halaman sebelumnya" class="h-8 min-w-8 rounded-lg border border-transparent px-[9px] text-[11px] text-[#434d63] disabled:text-[#b6c1d2]">Sebelumnya</button>
                @foreach ($this->paginationPages as $page)
                    @if ($page === '…')
                        <span aria-hidden="true" class="px-[3px] text-xs text-[#71819b]">…</span>
                    @else
                        <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled" @if ($page === $requests->currentPage()) aria-current="page" @endif @class(['h-8 min-w-8 rounded-lg border border-transparent px-[9px] text-[11px]', 'bg-[#2864ed] text-white' => $page === $requests->currentPage(), 'text-[#434d63]' => $page !== $requests->currentPage()]) aria-label="Halaman {{ $page }}">{{ $page }}</button>
                    @endif
                @endforeach
                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled(! $requests->hasMorePages()) aria-label="Halaman berikutnya" class="h-8 rounded-lg border border-transparent px-[9px] text-[11px] text-[#434d63] disabled:text-[#b6c1d2]">Berikutnya ›</button>
            </nav>
        </footer>
    </section>

    @if ($this->selectedRequest)
        @php($request = $this->selectedRequest)
        @php($requestStatusStyle = match ($request['status_key']) {
            'disetujui' => 'border-[#a7f3d0] bg-[#dcfce7] text-[#047857]',
            'ditolak' => 'border-[#fecaca] bg-[#fee2e2] text-[#b91c1c]',
            default => 'border-[#fde68a] bg-[#fef3c7] text-[#b45309]',
        })
        <div class="owner-submission-modal fixed inset-0 z-[500] flex items-center justify-center p-3 max-[650px]:p-2">
            <div class="absolute inset-0 bg-[rgb(8_15_30_/_68%)] backdrop-blur-[2px]" aria-hidden="true"></div>
            <section wire:key="request-modal-{{ $request['request_code'] }}" class="relative z-[1] flex max-h-[calc(100vh-24px)] w-full max-w-[500px] flex-col overflow-hidden rounded-[18px] border border-[#e3eaf4] bg-white shadow-[0_25px_90px_rgb(0_0_0_/_25%)] max-[650px]:max-h-[calc(100vh-16px)] max-[650px]:rounded-[14px]" role="dialog" aria-modal="true" aria-labelledby="request-modal-title">
                <header class="flex items-center gap-[10px] border-b border-[#e6ecf5] px-[22px] py-[17px] max-[650px]:gap-[7px] max-[650px]:p-[14px]">
                    <div class="flex min-w-0 flex-1 items-center gap-[9px]">
                        <span class="text-[#2563eb]"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5"><path d="M10 5h11M10 12h11M10 19h11M3 4l3 3-3 3M3 14l3 3-3 3"/></svg></span>
                        <h2 id="request-modal-title" class="m-0 text-[15px] font-bold text-[#13213a] max-[650px]:text-[13px]">Detail Pengajuan {{ $pageConfig['label'] }}</h2>
                    </div>
                    <span class="inline-flex shrink-0 items-center gap-[5px] rounded-md border px-[9px] py-[5px] text-[11px] font-medium {{ $requestStatusStyle }}"><i class="h-1.5 w-1.5 rounded-full bg-current"></i>{{ $request['status'] }}</span>
                </header>

                @if ($notice)
                    <div role="status" @class([
                        'mx-5 mt-4 rounded-lg border px-3 py-2 text-xs',
                        'border-[#a7f3d0] bg-[#ecfdf5] text-[#047857]' => $noticeTone === 'success',
                        'border-[#fecaca] bg-[#fff1f2] text-[#b91c1c]' => $noticeTone === 'error',
                    ])>{{ $notice }}</div>
                @endif

                <div class="overflow-y-auto px-6 py-5 max-[650px]:p-[15px]">
                    <div class="mb-[21px] flex items-center gap-[13px] rounded-xl border border-[#dfe8f5] bg-[#f3f7ff] p-[14px]">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#dbe5ff] text-sm font-bold text-[#1d4ed8]">{{ $request['initials'] }}</span>
                        <div class="flex min-w-0 flex-col gap-[5px]"><strong class="text-sm text-[#13213a]">{{ $request['employee_name'] }}</strong><small class="text-[11px] text-[#58657b]">{{ $request['employee_id'] }}</small></div>
                    </div>

                    <section class="mt-5">
                        <h3 class="mb-[11px] flex items-center gap-[7px] text-[10px] font-bold tracking-[0.045em] text-[#737c91]"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>INFORMASI KARYAWAN</h3>
                        <div class="rounded-xl border border-[#dfe8f5] bg-[#f8faff] px-[14px] py-3">
                            @foreach (['Nama Karyawan' => $request['employee_name'], 'ID Karyawan' => $request['employee_id'], 'Jabatan' => $request['position']] as $label => $value)
                                <div class="grid grid-cols-[minmax(95px,0.85fr)_minmax(0,1.15fr)] items-start gap-2 py-[6px] max-[650px]:grid-cols-[minmax(85px,0.85fr)_minmax(0,1.15fr)]"><span class="text-xs leading-[1.5] text-[#737c91]">{{ $label }}</span><strong class="break-words text-right text-xs font-medium leading-[1.5] text-[#18263e]">{{ $value }}</strong></div>
                            @endforeach
                        </div>
                    </section>

                    <section class="mt-5">
                        <h3 class="mb-[11px] flex items-center gap-[7px] text-[10px] font-bold tracking-[0.045em] text-[#737c91]"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M12 5v16M16 13h2M16 9h2M20 19a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2h-4a5 5 0 0 0-4 2 5 5 0 0 0-4-2H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h4a5 5 0 0 1 4 2 5 5 0 0 1 4-2z"/></svg>INFORMASI {{ strtoupper($pageConfig['label']) }}</h3>
                        <div class="rounded-xl border border-[#dfe8f5] bg-[#f8faff] px-[14px] py-3">
                            @foreach ([[$pageConfig['kind_label'], $request['kind'], true], [$pageConfig['start_label'], $request['start_value'], false], [$pageConfig['end_label'], $request['end_value'], false], [$pageConfig['detail_value_label'], $request['detail_value'], false], ['Tanggal Pengajuan', $request['submitted_label'], false], ['Tanggal Diproses', $request['processed_label'], false]] as [$label, $value, $highlight])
                                <div class="grid grid-cols-[minmax(95px,0.85fr)_minmax(0,1.15fr)] items-start gap-2 py-[6px] max-[650px]:grid-cols-[minmax(85px,0.85fr)_minmax(0,1.15fr)]"><span class="text-xs leading-[1.5] text-[#737c91]">{{ $label }}</span><strong @class(['break-words text-right text-xs leading-[1.5]', 'font-semibold text-[#0754ee]' => $highlight, 'font-medium text-[#18263e]' => ! $highlight])>{{ $value }}</strong></div>
                            @endforeach
                            <div class="mt-[9px] border-t border-[#e2eaf5] pt-[11px]"><span class="mb-[7px] block text-[11px] text-[#737c91]">{{ $pageConfig['reason_label'] }}</span><p class="m-0 rounded-lg border border-[#dce5f2] bg-white p-[11px] text-xs leading-[1.6] text-[#18263e]">{{ $request['reason'] }}</p></div>
                        </div>
                    </section>

                    @if (!empty($request['attachment']) || $type === 'reimbursement')
                        <section class="mt-5">
                            <h3 class="mb-[11px] flex items-center gap-[7px] text-[10px] font-bold tracking-[0.045em] text-[#737c91]"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8l6 6v12a2 2 0 0 1-2 2zM14 2v6h6"/></svg>LAMPIRAN</h3>
                            <div class="flex flex-col gap-[10px]">
                                @if (!empty($request['attachment']))
                                    <div class="flex items-center gap-[11px] rounded-[11px] border border-[#dfe8f5] bg-[#f8faff] p-3">
                                        <span class="flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-[9px] border border-[#fecaca] bg-[#fff1f2] text-[10px] font-bold text-[#ef4444]">{{ strtoupper(pathinfo($request['attachment'], PATHINFO_EXTENSION) ?: 'FILE') }}</span>
                                        <div class="flex min-w-0 flex-1 flex-col gap-[5px]"><strong class="break-words text-xs text-[#18263e]">{{ $request['attachment'] }}</strong><small class="text-[10px] text-[#7c879c]">{{ $request['attachment_size'] ?? 'Lampiran pengajuan' }}</small></div>
                                        <button type="button" wire:click="openAttachment('employee')" class="owner-submission-attachment-action" aria-label="Lihat lampiran {{ $request['attachment'] }}"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-[13px] w-[13px]"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>Lihat</button>
                                    </div>
                                @else
                                    <div class="rounded-[11px] border border-[#dfe8f5] bg-[#f8faff] p-3 text-xs text-[#7c879c]">Lampiran tidak tersedia.</div>
                                @endif
                                @if ($type === 'reimbursement')
                                    <div class="flex items-center gap-[11px] rounded-[11px] border border-[#dfe8f5] bg-[#f8faff] p-3">
                                        @if (!empty($request['approval_attachment']))
                                            <span class="flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-[9px] border border-[#fecaca] bg-[#fff1f2] text-[10px] font-bold text-[#ef4444]">JPG</span>
                                            <div class="flex min-w-0 flex-1 flex-col gap-[5px]"><strong class="break-words text-xs text-[#18263e]">{{ $request['approval_attachment'] }}</strong><small class="text-[10px] text-[#7c879c]">{{ $request['approval_attachment_size'] ?? 'File dummy persetujuan Admin' }}</small></div>
                                            <button type="button" wire:click="openAttachment('approval')" aria-label="Lihat bukti reimbursement yang disetujui Admin" class="owner-submission-attachment-action"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-[13px] w-[13px]"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>Lihat</button>
                                        @else
                                            <div class="flex min-w-0 flex-1 flex-col gap-[5px]"><strong class="text-xs text-[#18263e]">Belum tersedia</strong><small class="text-[10px] text-[#7c879c]">Bukti transfer belum tersedia pada data pengajuan ini.</small></div>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </section>
                    @endif

                    @php($processingStyle = match ($request['status_key']) {
                        'disetujui' => 'border-[#a7f3d0] bg-[#ecfdf5] text-[#047857]',
                        'ditolak' => 'border-[#fecaca] bg-[#fff1f2] text-[#b91c1c]',
                        default => 'border-[#fde68a] bg-[#fffbeb] text-[#b45309]',
                    })
                    @php($processingMessage = match ($request['status_key']) {
                        'disetujui' => 'Pengajuan ini telah disetujui.',
                        'ditolak' => 'Pengajuan ini telah ditolak.',
                        default => $request['employee_role'] === 'admin'
                            ? 'Pengajuan Admin ini dapat diproses oleh Owner atau Admin.'
                            : 'Pengajuan ini menunggu pemrosesan oleh Admin.',
                    })
                    <section class="mt-5">
                        <h3 class="mb-[11px] flex items-center gap-[7px] text-[10px] font-bold tracking-[0.045em] text-[#737c91]"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>INFORMASI PEMROSESAN</h3>
                        <div class="rounded-[11px] border p-[13px] text-xs leading-[1.6] {{ $processingStyle }}">{{ $processingMessage }}</div>
                    </section>

                    @if ($request['status_key'] === 'menunggu' && $request['employee_role'] === 'admin')
                        <div class="mt-5 flex flex-wrap justify-end gap-2">
                            <button type="button" wire:click="openRejectModal" class="rounded-lg border border-[#fecaca] bg-white px-4 py-2 text-xs font-semibold text-[#b91c1c] hover:bg-[#fff1f2]">Tolak Pengajuan</button>
                            <button type="button" wire:click="openApproveModal" class="rounded-lg border border-transparent bg-[#2864ed] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1749c5]">Setujui Pengajuan</button>
                        </div>
                    @endif

                    @if ($this->attachmentPreview)
                        @php($preview = $this->attachmentPreview)
                        <div class="fixed inset-0 z-[699] bg-[rgb(8_15_30_/_72%)] backdrop-blur-[2px]" aria-hidden="true"></div>
                        <section class="fixed left-1/2 top-1/2 z-[700] flex max-h-[92vh] w-[calc(100vw-32px)] max-w-[900px] -translate-x-1/2 -translate-y-1/2 flex-col overflow-hidden rounded-2xl border border-[#dfe8f5] bg-white shadow-[0_25px_90px_rgb(0_0_0_/_35%)]">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e6ecf5] p-3">
                                <strong class="text-xs text-[#172033]">Pratinjau: {{ $preview['title'] }}</strong>
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <button type="button" wire:click="closeAttachment" aria-label="Tutup pratinjau" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-[#dce4f0] bg-white text-2xl leading-none text-[#475569] hover:bg-[#f1f5f9]">&times;</button>
                                </div>
                            </div>
                            <div class="flex h-[min(62vh,560px)] min-h-[240px] items-center justify-center overflow-auto bg-[#f1f5f9] p-3 max-[650px]:h-[min(55vh,420px)] max-[650px]:min-h-[200px]">
                                @if (in_array($preview['type'], ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'], true))
                                    <img src="{{ $preview['url'] }}" alt="Pratinjau {{ $preview['title'] }}" style="width: 100%; max-width: min(100%, 360px); max-height: min(52vh, 480px); height: auto; object-fit: contain" class="block shrink-0" />
                                @else
                                    <iframe src="{{ $preview['url'] }}" title="Pratinjau dokumen pengajuan" class="h-full min-h-[240px] w-full border-0 bg-white"></iframe>
                                @endif
                            </div>
                            @if (in_array($preview['type'], ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'], true))
                                <footer class="flex items-center border-t border-[#e6ecf5] bg-white px-5 py-3">
                                    <a href="{{ $preview['url'] }}" target="_blank" rel="noopener noreferrer" class="owner-submission-open-file">Buka gambar di tab baru</a>
                                </footer>
                            @else
                                <footer class="flex flex-col items-start gap-2 border-t border-[#e6ecf5] bg-white px-5 py-3">
                                    <p class="m-0 text-[11px] leading-[1.5] text-[#64748b]">Untuk PDF, gunakan kontrol zoom bawaan penampil PDF.</p>
                                    <a href="{{ $preview['url'] }}" target="_blank" rel="noopener noreferrer" class="owner-submission-open-file">Buka dokumen di tab baru</a>
                                </footer>
                            @endif
                        </section>
                    @endif
                </div>

                <footer class="flex justify-end border-t border-[#e6ecf5] bg-white px-5 py-[14px]"><button type="button" wire:click="closeRequest" class="min-w-[76px] rounded-[9px] border border-[#e0e8f4] bg-[#eff4ff] px-[17px] py-[10px] text-xs text-[#172033] hover:bg-[#dbeafe]">Tutup</button></footer>
            </section>
        </div>

        @if ($showDecisionModal && $this->decisionSubmission)
            <div class="owner-submission-decision-modal">
                <x-pengajuan.decision-modal
                    :submission="$this->decisionSubmission"
                    :mode="$decisionMode"
                    :transfer-proof="$transferProof"
                />
            </div>
        @endif
    @endif
</div>
