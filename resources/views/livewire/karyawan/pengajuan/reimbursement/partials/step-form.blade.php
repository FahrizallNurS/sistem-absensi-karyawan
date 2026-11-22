<div class="px-6 sm:px-7 pt-3 sm:pt-7 pb-4 flex items-start justify-between gap-4 shrink-0">
    <div>
        <h2 id="reimbursement-modal-title" class="text-[19px] sm:text-[20px] font-bold text-[#1E293B] tracking-tight">
            Pengajuan Reimbursement
        </h2>
        <p class="mt-1 text-[13.5px] text-slate-400">
            Lengkapi detail pengeluaran dan unggah bukti transaksi.
        </p>
    </div>

    <button
        type="button"
        wire:click="closeModal"
        class="w-9 h-9 rounded-full bg-[#F1F5F9] hover:bg-slate-200/80 active:bg-slate-200 text-slate-500 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
        aria-label="Tutup form pengajuan reimbursement"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>

<form wire:submit="submit" class="flex-1 flex flex-col min-h-0 overflow-hidden">
    <div class="flex-1 overflow-y-auto overscroll-contain px-6 sm:px-7 pb-5 space-y-4">
        <div>
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <label for="modal_keperluan_pengeluaran" class="text-[13.5px] font-semibold text-[#1E293B]">
                    Keperluan Pengeluaran <span class="text-rose-500">*</span>
                </label>
                <span class="text-[11.5px] font-medium text-slate-400 tabular-nums shrink-0">{{ mb_strlen($keperluanPengeluaran) }} / {{ $maxTextLength }}</span>
            </div>

            <input
                id="modal_keperluan_pengeluaran"
                type="text"
                maxlength="{{ $maxTextLength }}"
                wire:model.live="keperluanPengeluaran"
                required
                aria-invalid="{{ $errors->has('keperluanPengeluaran') ? 'true' : 'false' }}"
                placeholder="Misal: Pembelian perlengkapan kerja..."
                class="w-full h-[48px] rounded-2xl bg-[#F4F6FA] border border-transparent px-3.5 text-base sm:text-[14px] text-[#1E293B] placeholder:text-slate-400 focus:outline-none focus:border-[#5887D9] focus:ring-3 focus:ring-[#5887D9]/15 transition-all"
            >

            @error('keperluanPengeluaran')
                <p class="mt-1 text-xs font-medium text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="modal_tanggal_transaksi" class="block text-[13.5px] font-semibold text-[#1E293B] mb-1.5">
                Tanggal Transaksi <span class="text-rose-500">*</span>
            </label>
            <p class="mb-1.5 text-[12px] text-slate-500">Tanggal pembayaran saat pengeluaran dilakukan</p>

            <div class="relative">
                <div class="w-full h-[48px] rounded-2xl bg-[#F4F6FA] px-3.5 flex items-center justify-between gap-2 pointer-events-none">
                    <span class="text-[13px] sm:text-[14px] font-semibold text-[#1E293B] truncate">
                        {{ $tanggalTransaksi ? $this->formatTanggalIndo($tanggalTransaksi) : 'Pilih Tanggal' }}
                    </span>
                    <svg class="w-5 h-5 text-[#1559B7] shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2.5" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                    </svg>
                </div>

                <input
                    id="modal_tanggal_transaksi"
                    type="date"
                    wire:model.live="tanggalTransaksi"
                    max="{{ $today }}"
                    aria-label="Tanggal Transaksi"
                    aria-invalid="{{ $errors->has('tanggalTransaksi') ? 'true' : 'false' }}"
                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer text-base"
                >
            </div>

            @error('tanggalTransaksi')
                <p class="mt-1 text-xs font-medium text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="modal_nominal_reimbursement" class="block text-[13.5px] font-semibold text-[#1E293B] mb-1.5">
                Nominal Pengajuan <span class="text-rose-500">*</span>
            </label>

            <div
                x-data="{ formattedAmount: @js($nominal !== '' ? number_format((int) (preg_replace('/\\D/', '', $nominal) ?: 0), 0, ',', '.') : '') }"
                class="w-full h-[50px] rounded-2xl bg-[#EBF2FE] px-2.5 flex items-center gap-3"
            >
                <span class="flex h-9 min-w-10 items-center justify-center rounded-lg bg-[#DCE9FF] px-2 text-[13px] font-semibold text-[#1559B7]">Rp</span>
                <input
                    id="modal_nominal_reimbursement"
                    type="text"
                    inputmode="numeric"
                    autocomplete="off"
                    x-bind:value="formattedAmount"
                    x-on:input="const digits = $event.target.value.replace(/\D/g, ''); formattedAmount = digits ? new Intl.NumberFormat('id-ID').format(Number(digits)) : ''; $event.target.value = formattedAmount; $wire.set('nominal', digits)"
                    required
                    aria-label="Nominal Pengajuan dalam Rupiah"
                    aria-invalid="{{ $errors->has('nominal') ? 'true' : 'false' }}"
                    placeholder="0"
                    class="min-w-0 flex-1 bg-transparent text-[18px] font-bold text-[#1E293B] placeholder:text-slate-400 focus:outline-none"
                >
            </div>
            <p class="mt-1 text-[11.5px] text-slate-400">Maksimal {{ $this->formatRupiah((string) $maxAmount) }}</p>

            @error('nominal')
                <p class="mt-1 text-xs font-medium text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-[13.5px] font-semibold text-[#1E293B] mb-1">
                Bukti Transaksi <span class="text-rose-500">*</span>
            </label>
            <p class="mb-2 text-[12px] text-slate-500">Upload bukti transaksi (Foto, Struk Transaksi)</p>

            @if ($lampiran)
                <div class="rounded-2xl bg-[#F4F6FA] border border-slate-200 px-3.5 py-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-[#EBF2FE] text-[#5584E5] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-[#1E293B] truncate">{{ $lampiran->getClientOriginalName() }}</p>
                            <p class="text-[11px] text-slate-400">{{ number_format($lampiran->getSize() / 1024, 0) }} KB</p>
                        </div>
                    </div>
                    <button type="button" wire:click="hapusLampiran" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold shrink-0 transition-colors cursor-pointer">Hapus</button>
                </div>
            @else
                <div class="grid grid-cols-2 gap-3 sm:hidden">
                    <label class="cursor-pointer rounded-2xl bg-white border border-slate-100 active:scale-[0.99] transition-all py-4 px-3 flex flex-col items-center justify-center text-center shadow-sm">
                        <div class="w-11 h-11 rounded-full bg-[#EBF2FE] text-[#1559B7] flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h2l1.5-2h7L17 7h2a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <circle cx="12" cy="13" r="3.2" />
                            </svg>
                        </div>
                        <span class="text-[13.5px] font-bold text-[#1E293B]">Kamera</span>
                        <span class="mt-0.5 text-[11.5px] text-slate-400">Ambil langsung</span>
                        <input type="file" accept="image/*" capture="environment" wire:model="lampiran" class="sr-only">
                    </label>

                    <label class="cursor-pointer rounded-2xl bg-white border border-slate-100 active:scale-[0.99] transition-all py-4 px-3 flex flex-col items-center justify-center text-center shadow-sm">
                        <div class="w-11 h-11 rounded-full bg-[#EBF2FE] text-[#1559B7] flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                            </svg>
                        </div>
                        <span class="text-[13.5px] font-bold text-[#1E293B]">Galeri / Dokumen</span>
                        <span class="mt-0.5 text-[11.5px] text-slate-400">Pilih dari perangkat</span>
                        <input type="file" accept=".jpg,.jpeg,.png,.pdf" wire:model="lampiran" class="sr-only">
                    </label>
                </div>

                <label class="hidden sm:flex cursor-pointer rounded-2xl border border-dashed border-slate-200 hover:border-[#5887D9] bg-[#F8FAFC]/70 hover:bg-[#EBF2FE]/30 px-4 py-3 items-center justify-between gap-3 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#EBF2FE] text-[#1559B7] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-[#1E293B] truncate">Pilih foto struk atau dokumen bukti</p>
                            <p class="text-[11px] text-slate-400 truncate">Format: JPG, PNG, PDF (Maks. {{ number_format($maxAttachmentKb / 1024, 0) }} MB)</p>
                        </div>
                    </div>
                    <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-600 shrink-0">Pilih File</span>
                    <input type="file" accept=".jpg,.jpeg,.png,.pdf,image/*" wire:model="lampiran" class="sr-only">
                </label>

                <div class="mt-3 rounded-xl border border-slate-100 bg-white py-3 px-3 text-center text-[11.5px] text-slate-400 shadow-sm">
                    Upload dengan format: Jpg, Png, atau PDF (Maks. {{ number_format($maxAttachmentKb / 1024, 0) }} Mb)
                </div>
            @endif

            <div wire:loading wire:target="lampiran" class="mt-1.5 text-xs font-medium text-[#5887D9]" role="status">Mengunggah bukti transaksi...</div>

            @error('lampiran')
                <p class="mt-1 text-xs font-medium text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="shrink-0 border-t border-slate-100 bg-white px-6 sm:px-7 pt-3.5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6">
        <p class="text-[11.5px] text-slate-400 mb-2.5">Pastikan keperluan, tanggal, dan nominal sudah sesuai sebelum melanjutkan.</p>
        <button type="submit" wire:loading.attr="disabled" wire:target="submit,lampiran" class="w-full h-[48px] sm:h-[50px] rounded-2xl bg-[#1559B7] hover:bg-[#114A9A] active:scale-[0.99] disabled:opacity-60 text-white text-[14.5px] sm:text-[15px] font-semibold shadow-xs transition-all flex items-center justify-center gap-2 cursor-pointer">
            <span wire:loading.remove wire:target="submit">Kirim Pengajuan Reimbursement</span>
            <span wire:loading wire:target="submit">Memeriksa data...</span>
        </button>
    </div>
</form>
