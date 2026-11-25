<div class="px-6 pt-2 sm:pt-5 flex justify-end shrink-0">
    <button
        type="button"
        wire:click="closeModal"
        class="w-9 h-9 rounded-full bg-[#F1F5F9] hover:bg-slate-200/80 active:bg-slate-200 text-slate-500 flex items-center justify-center transition-colors cursor-pointer"
        aria-label="Tutup konfirmasi pengajuan reimbursement"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>

<div class="flex-1 overflow-y-auto overscroll-contain px-6 sm:px-7 pb-[max(1.75rem,env(safe-area-inset-bottom))] sm:pb-7">
    <div class="flex flex-col items-center text-center">
        <div class="w-16 h-16 rounded-full bg-[#EBF2FE] ring-8 ring-[#F5F8FF] text-[#1559B7] flex items-center justify-center">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 3h8l5 5v11a2 2 0 01-2 2H6a2 2 0 01-2-2V5a2 2 0 012-2h1z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 13h8M8 17h5M14 3v5h5" />
            </svg>
        </div>

        <h2 id="reimbursement-modal-title" class="mt-4 text-[20px] sm:text-[21px] font-bold text-[#1E293B] tracking-tight">
            Konfirmasi Pengajuan Reimbursement
        </h2>
        <p class="mt-1.5 text-[13.5px] text-slate-400 leading-relaxed max-w-xs">
            Pastikan detail pengeluaran dan bukti transaksi Anda sudah benar sebelum dikirim.
        </p>
    </div>

    <div class="mt-5 rounded-2xl bg-white border border-slate-200/85 p-4 sm:p-5 shadow-2xs space-y-4">
        <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-slate-100">
            <div class="flex items-center gap-2 text-[#1E293B]">
                <svg class="w-4 h-4 text-[#1559B7] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-1M4 7h15a1 1 0 011 1v8a1 1 0 01-1 1H4" />
                </svg>
                <span class="text-[14px] font-bold">Ringkasan Pengajuan</span>
            </div>

            <span class="px-3 py-1 rounded-lg bg-[#EBF2FE] text-[#1559B7] text-[12px] font-bold whitespace-nowrap">
                {{ $this->formatRupiah($nominal) }}
            </span>
        </div>

        <div>
            <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-slate-400">KEPERLUAN PENGELUARAN</p>
            <div class="mt-1.5 flex items-center gap-2 text-[#1E293B]">
                <svg class="w-4 h-4 text-[#1559B7] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-1M4 7h15a1 1 0 011 1v8a1 1 0 01-1 1H4" />
                </svg>
                <span class="text-[14.5px] font-bold">{{ $keperluanPengeluaran }}</span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="rounded-2xl border border-slate-200/80 p-3.5">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.06em] text-slate-400">TANGGAL TRANSAKSI</p>
                <p class="mt-2 text-[14px] font-bold text-[#1E293B]">{{ $this->formatTanggalIndo($tanggalTransaksi) }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200/80 p-3.5">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.06em] text-slate-400">NOMINAL PENGAJUAN</p>
                <p class="mt-2 text-[14px] font-bold text-[#1E293B]">{{ $this->formatRupiah($nominal) }}</p>
            </div>
        </div>

        <div class="flex items-center justify-between gap-2 pt-1 text-xs">
            <span class="text-slate-400">Bukti Transaksi</span>
            <span class="font-semibold text-[#1559B7] truncate max-w-[200px]">{{ $lampiran?->getClientOriginalName() }}</span>
        </div>
    </div>

    <div class="mt-5 space-y-2.5">
        <button
            type="button"
            wire:click="konfirmasiDanKirim"
            wire:loading.attr="disabled"
            wire:target="konfirmasiDanKirim"
            class="w-full h-[50px] rounded-2xl bg-[#1559B7] hover:bg-[#114A9A] active:scale-[0.99] disabled:opacity-60 text-white text-[15px] font-semibold shadow-sm transition-all flex items-center justify-center gap-2.5 cursor-pointer"
        >
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" />
            </svg>
            <span wire:loading.remove wire:target="konfirmasiDanKirim">Konfirmasi &amp; Kirim</span>
            <span wire:loading wire:target="konfirmasiDanKirim">Mengirim pengajuan...</span>
        </button>

        <button
            type="button"
            wire:click="kembaliKeForm"
            class="w-full h-[48px] rounded-2xl bg-white hover:bg-slate-50 active:bg-slate-100/80 border border-slate-200 text-[#1E293B] text-[14.5px] font-semibold transition-colors cursor-pointer"
        >
            Periksa Kembali
        </button>
    </div>
</div>
