<div class="mx-auto flex w-full min-w-0 max-w-[1600px] flex-col gap-[14px] text-[#172033]">
    <nav aria-label="Navigasi kembali">
        <a href="{{ route('owner.karyawan') }}" class="inline-flex items-center gap-2 rounded-lg border border-[#dce4f0] bg-white px-[13px] py-[8px] text-xs text-[#1749c5] no-underline hover:bg-[#f1f6ff]">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>
            Kembali
        </a>
    </nav>

    <header>
        <h1 class="mt-0 mb-1.5 text-[25px] font-bold leading-tight text-[#172033] max-[700px]:text-[21px]">Detail Karyawan</h1>
        <p class="m-0 text-[13px] text-[#71819b]">Lihat informasi dan kelola data karyawan.</p>
    </header>

    <section class="flex min-w-0 items-center gap-[22px] rounded-[14px] border border-[#e1e8f2] bg-white p-[25px] shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[700px]:flex-wrap max-[700px]:gap-[13px] max-[700px]:p-[18px]" aria-label="Profil karyawan">
        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-[#dbeafe] text-[19px] font-bold text-[#1d4ed8] max-[700px]:h-[52px] max-[700px]:w-[52px]">{{ $employee['initials'] }}</div>
        <div class="min-w-0">
            <h2 class="m-0 mb-1 text-[28px] font-semibold leading-tight text-[#111827] [overflow-wrap:anywhere] max-[700px]:text-[21px]">{{ $employee['name'] }}</h2>
            <p class="m-0 text-[15px] text-[#71819b] max-[700px]:text-[13px]">{{ $employee['position'] }}</p>
            <p class="mt-1 mb-0 text-[11px] font-medium text-[#8ca0bd]">ID Karyawan: {{ $employee['employee_code'] }}</p>
        </div>
        @if (($employee['status_key'] ?? '') === 'aktif')
            <span class="ml-auto inline-flex min-w-[72px] items-center justify-center rounded-lg border border-[#a7f3d0] bg-[#ecfdf5] px-[10px] py-1 text-[11px] font-medium text-[#059669] max-[700px]:ml-0">{{ $employee['status'] }}</span>
        @else
            <span class="ml-auto inline-flex min-w-[72px] items-center justify-center rounded-lg border border-[#e2e8f0] bg-[#f1f5f9] px-[10px] py-1 text-[11px] font-medium text-[#475569] max-[700px]:ml-0">{{ $employee['status'] }}</span>
        @endif
    </section>

    <div class="grid grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] items-stretch gap-[14px] max-[1050px]:grid-cols-1">
        <section class="flex min-w-0 flex-col rounded-[14px] border border-[#e1e8f2] bg-white px-6 py-[25px] shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[700px]:px-[15px] max-[700px]:py-[18px]">
            <h2 class="mt-0 mb-[15px] border-b border-[#edf1f7] pb-[14px] text-[15px] font-bold text-[#172033]">Biodata Karyawan</h2>
            @foreach ([
                'Nama Lengkap' => $employee['full_name'] ?? $employee['name'],
                'Alamat' => $employee['address'] ?? '—',
                'Jenis Kelamin' => $employee['gender'] ?? '—',
                'Nomor HP' => $employee['phone'] ?? '—',
                'Jabatan' => $employee['position'] ?? '—',
            ] as $label => $value)
                <div class="grid grid-cols-[minmax(90px,0.8fr)_minmax(0,1.2fr)] gap-[9px] border-b border-[#edf1f7] py-3 text-xs leading-[1.7] last:border-b-0">
                    <span class="text-[#71819b]">{{ $label }}</span>
                    <strong class="font-medium text-[#172033] [overflow-wrap:anywhere]">{{ $value }}</strong>
                </div>
            @endforeach
        </section>

        <section class="flex min-w-0 flex-col rounded-[14px] border border-[#e1e8f2] bg-white px-6 py-[25px] shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[700px]:px-[15px] max-[700px]:py-[18px]">
            <h2 class="mt-0 mb-[15px] border-b border-[#edf1f7] pb-[14px] text-[15px] font-bold text-[#172033]">Informasi Akun</h2>
            @foreach ([
                'Email Login' => $employee['email'] ?? '—',
                'Role' => $employee['role'] ?? 'Karyawan',
            ] as $label => $value)
                <div class="grid grid-cols-[minmax(80px,0.8fr)_minmax(0,1.2fr)] gap-[9px] border-b border-[#edf1f7] py-3 text-xs leading-[1.7]">
                    <span class="text-[#71819b]">{{ $label }}</span>
                    <strong class="text-right font-medium text-[#172033] [overflow-wrap:anywhere]">{{ $value }}</strong>
                </div>
            @endforeach
            <div class="grid grid-cols-[minmax(80px,0.8fr)_minmax(0,1.2fr)] gap-[9px] py-3 text-xs leading-[1.7]">
                <span class="text-[#71819b]">Status Akun</span>
                <strong class="text-right font-medium">
                    @if (($employee['status_key'] ?? '') === 'aktif')
                        <span class="inline-flex min-w-[72px] justify-center rounded-lg border border-[#a7f3d0] bg-[#ecfdf5] px-[10px] py-1 text-[11px] text-[#059669]">{{ $employee['status'] }}</span>
                    @else
                        <span class="inline-flex min-w-[72px] justify-center rounded-lg border border-[#e2e8f0] bg-[#f1f5f9] px-[10px] py-1 text-[11px] text-[#475569]">{{ $employee['status'] }}</span>
                    @endif
                </strong>
            </div>
        </section>
    </div>

    <section class="w-full box-border rounded-[14px] border border-[#e1e8f2] bg-white px-6 py-[25px] shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[700px]:px-[15px] max-[700px]:py-[18px]">
        <h2 class="mt-0 mb-[15px] border-b border-[#edf1f7] pb-[14px] text-[15px] font-bold text-[#172033]">Dokumen Pendukung</h2>
        @foreach ($documents as $index => $document)
            <div wire:key="employee-document-{{ $index }}" class="flex min-w-0 items-center gap-[14px] rounded-[10px] border border-[#edf1f7] bg-[#fbfcfe] px-[14px] py-[13px] max-[700px]:gap-[10px] max-[700px]:p-[10px] {{ $index > 0 ? 'mt-[10px]' : '' }}">
                <div class="relative flex h-[58px] w-[54px] shrink-0 items-center justify-center overflow-hidden rounded-lg border border-[#dce5f3] bg-[#f2f6fc] max-[700px]:h-[50px] max-[700px]:w-[46px]">
                    @if ($document['available'] && $document['file_type'] === 'image')
                        <img src="{{ $document['view_url'] }}" alt="Pratinjau {{ $document['name'] }}" loading="lazy" class="h-full w-full object-cover object-center" />
                    @elseif ($document['available'])
                        <span aria-label="Dokumen PDF" class="rounded bg-[#c13b3b] px-2 py-1 text-[9px] font-bold text-white">PDF</span>
                    @else
                        <span aria-hidden="true" class="text-[9px] text-[#8a9bb5]">Belum ada</span>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <strong class="block text-xs font-semibold text-[#172033] [overflow-wrap:anywhere]">{{ $document['name'] }}</strong>
                    <small class="mt-[5px] block max-w-full overflow-hidden text-ellipsis whitespace-nowrap text-[10px] leading-[1.5] text-[#687994]" @if ($document['filename']) title="{{ $document['filename'] }}" @endif>{{ $document['filename'] ?? 'Dokumen belum tersedia' }}</small>
                </div>
                <div class="flex shrink-0 items-center gap-[9px] max-[700px]:gap-1">
                    @if ($document['available'])
                        <button type="button" wire:click="showDocument({{ $index }})" class="rounded-[7px] border border-[#dce4f0] bg-white px-3 py-[7px] text-[11px] font-semibold text-[#1458f5] hover:bg-[#eff6ff]">Lihat</button>
                        <a href="{{ $document['download_url'] }}" aria-label="Unduh {{ $document['name'] }}" class="inline-flex items-center gap-1 rounded-[7px] border border-[#dce4f0] bg-white px-3 py-[7px] text-[11px] font-semibold text-[#1458f5] no-underline hover:bg-[#eff6ff] max-[700px]:px-2">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-3 w-3"><path d="M12 3v12m0 0 5-5m-5 5-5-5M5 21h14"/></svg><span class="max-[420px]:hidden">Unduh</span>
                        </a>
                    @endif
                </div>
            </div>
        @endforeach
    </section>

    @if ($this->previewDocument)
        <div class="owner-document-preview-modal fixed inset-0 z-[2000] flex items-center justify-center p-6 text-[#172033] max-[700px]:p-[10px]" role="presentation">
            <div class="absolute inset-0 bg-[rgb(15_23_42_/_66%)]" aria-hidden="true"></div>
            <section wire:key="document-preview-{{ $previewDocumentIndex }}" class="relative z-[1] flex max-h-[min(90vh,900px)] w-full max-w-[980px] flex-col overflow-hidden rounded-2xl border border-[#dbe3ef] bg-white shadow-[0_24px_70px_rgb(0_0_0_/_28%)] max-[700px]:max-h-[94vh] max-[700px]:rounded-xl" role="dialog" aria-modal="true" aria-labelledby="owner-document-preview-title" aria-describedby="owner-document-preview-filename">
                <header class="flex items-start justify-between gap-4 border-b border-[#e8edf5] px-5 py-[18px]">
                    <div class="min-w-0">
                        <h2 id="owner-document-preview-title" class="m-0 text-base font-bold leading-[1.4] text-[#172033]">{{ $this->previewDocument['name'] }}</h2>
                        <p id="owner-document-preview-filename" class="mt-[5px] mb-0 break-all text-xs text-[#687994]">{{ $this->previewDocument['filename'] }}</p>
                    </div>
                    <button type="button" wire:click="closeDocumentPreview" aria-label="Tutup preview dokumen" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] border border-[#dce4ef] bg-white text-2xl leading-none text-[#475569] hover:bg-[#f3f6fb]">×</button>
                </header>
                <div class="flex min-h-[180px] items-center justify-center overflow-auto bg-[#f5f7fb] p-[18px]">
                    @if ($this->previewDocument['file_type'] === 'pdf')
                        <iframe src="{{ $this->previewDocument['view_url'] }}" title="Preview PDF {{ $this->previewDocument['name'] }}" class="h-[min(72vh,760px)] w-full rounded-lg border border-[#dce4ef] bg-white"></iframe>
                    @else
                        <img src="{{ $this->previewDocument['view_url'] }}" alt="Preview {{ $this->previewDocument['name'] }} — {{ $this->previewDocument['filename'] }}" class="block max-h-[calc(90vh-145px)] max-w-full rounded bg-white object-contain" />
                    @endif
                </div>
            </section>
        </div>
    @endif
</div>
