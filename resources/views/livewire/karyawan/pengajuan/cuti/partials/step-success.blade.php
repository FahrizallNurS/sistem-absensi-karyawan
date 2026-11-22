<div class="px-6 sm:px-7 pt-6 sm:pt-8 pb-[max(1.75rem,env(safe-area-inset-bottom))] sm:pb-8 text-center">
    <div class="w-16 h-16 rounded-full bg-emerald-50 ring-8 ring-emerald-50/50 text-emerald-600 flex items-center justify-center mx-auto">
        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
    </div>

    <h2 id="cuti-modal-title" class="mt-4 text-[20px] font-bold text-[#1E293B]">
        Pengajuan Cuti Terkirim!
    </h2>
    <p class="mt-1.5 text-[13.5px] text-slate-400 max-w-xs mx-auto leading-relaxed">
        Pengajuan cuti <span class="font-semibold text-slate-600">{{ $kategori_cuti }}</span> ({{ $this->totalHari }} Hari Kerja) telah tercatat dan menunggu persetujuan Admin.
    </p>

    <div class="mt-6">
        <button
            type="button"
            wire:click="closeModal"
            class="w-full h-[48px] rounded-2xl bg-[#1559B7] hover:bg-[#114A9A] text-white text-[14.5px] font-semibold transition-colors cursor-pointer"
        >
            Selesai
        </button>
    </div>
</div>