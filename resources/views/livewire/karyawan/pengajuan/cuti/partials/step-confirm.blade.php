<div class="px-6 pt-2 sm:pt-5 flex justify-end shrink-0">
    <button
        type="button"
        wire:click="closeModal"
        class="w-9 h-9 rounded-full bg-[#F1F5F9] hover:bg-slate-200/80 active:bg-slate-200 text-slate-500 flex items-center justify-center transition-colors cursor-pointer"
        aria-label="Tutup konfirmasi pengajuan cuti"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>

<div class="flex-1 overflow-y-auto overscroll-contain px-6 sm:px-7 pb-[max(1.75rem,env(safe-area-inset-bottom))] sm:pb-7">

    {{-- Ikon Kalender Centang Tengah --}}
    <div class="flex flex-col items-center text-center">
        <div class="w-16 h-16 rounded-full bg-[#EBF2FE] ring-8 ring-[#F5F8FF] text-[#1559B7] flex items-center justify-center">
            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <rect x="3" y="5" width="18" height="16" rx="2.5" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 15l1.8 1.8 3.5-3.6" />
            </svg>
        </div>

        <h2 id="cuti-modal-title" class="mt-4 text-[20px] sm:text-[21px] font-bold text-[#1E293B] tracking-tight">
            Konfirmasi Pengajuan Cuti
        </h2>
        <p class="mt-1.5 text-[13.5px] text-slate-400 leading-relaxed max-w-xs">
            Pastikan data pengajuan cuti Anda sudah benar sebelum dikirim kepada Admin.
        </p>
    </div>

    {{-- Kartu Ringkasan Pengajuan --}}
    <div class="mt-5 rounded-2xl bg-white border border-slate-200/85 p-4 sm:p-5 shadow-2xs space-y-4">

        <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-slate-100">
            <div class="flex items-center gap-2 text-[#1E293B]">
                <svg class="w-4 h-4 text-[#1559B7] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span class="text-[14px] font-bold">Ringkasan Pengajuan</span>
            </div>

            <span class="px-3 py-1 rounded-lg bg-[#EBF2FE] text-[#1559B7] text-[12px] font-bold whitespace-nowrap">
                {{ $this->totalHari }} Hari Kerja
            </span>
        </div>

        <div class="flex items-center justify-between text-xs text-slate-500">
            <span>Pemohon</span>
            <span class="font-semibold text-[#1E293B]">{{ $namaPemohon }} ({{ $kodeKaryawan }})</span>
        </div>

        <div>
            <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-slate-400">
                CUTI KARENA APA
            </p>
            <div class="mt-1.5 flex items-center gap-2 text-[#1E293B]">
                <svg class="w-4 h-4 text-[#1559B7] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <rect x="3" y="7" width="18" height="13" rx="2.5" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2M3 13h18" />
                </svg>
                <span class="text-[14.5px] font-bold">{{ $kategori_cuti }}</span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="rounded-2xl border border-slate-200/80 p-3.5">
                <div class="flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-[0.06em] text-slate-400">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <rect x="3" y="5" width="18" height="16" rx="2.5" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                    </svg>
                    <span>MULAI CUTI</span>
                </div>
                <p class="mt-2 text-[14.5px] font-bold text-[#1E293B]">
                    {{ $this->formatTanggalIndo($tanggal_mulai) }}
                </p>
                <p class="mt-0.5 text-[12px] text-slate-400">
                    {{ $this->formatHariIndo($tanggal_mulai) }}
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 p-3.5">
                <div class="flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-[0.06em] text-slate-400">
                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <rect x="3" y="5" width="18" height="16" rx="2.5" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                    </svg>
                    <span>SELESAI CUTI</span>
                </div>
                <p class="mt-2 text-[14.5px] font-bold text-[#1E293B]">
                    {{ $this->formatTanggalIndo($tanggal_selesai) }}
                </p>
                <p class="mt-0.5 text-[12px] text-slate-400">
                    {{ $this->formatHariIndo($tanggal_selesai) }}
                </p>
            </div>
        </div>

        <div>
            <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-slate-400">
                ALASAN CUTI
            </p>
            <div class="mt-1.5 rounded-xl bg-[#F4F6FA] px-3.5 py-2.5 text-[13.5px] italic text-slate-700">
                "{{ $alasan }}"
            </div>
        </div>

        @if ($lampiran)
            <div class="flex items-center justify-between gap-2 pt-1 text-xs">
                <span class="text-slate-400">Lampiran Bukti</span>
                <span class="font-semibold text-[#1559B7] truncate max-w-[200px]">
                    {{ $lampiran->getClientOriginalName() }}
                </span>
            </div>
        @endif

    </div>

    <div class="mt-5 space-y-2.5">
        <button
            type="button"
            wire:click="konfirmasiDanKirim"
            wire:loading.attr="disabled"
            class="w-full h-[50px] rounded-2xl bg-[#1559B7] hover:bg-[#114A9A] active:scale-[0.99] disabled:opacity-60 text-white text-[15px] font-semibold shadow-sm transition-all flex items-center justify-center gap-2.5 cursor-pointer"
        >
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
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