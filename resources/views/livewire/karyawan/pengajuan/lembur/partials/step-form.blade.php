<div class="px-6 sm:px-7 pt-3 sm:pt-7 pb-4 flex items-start justify-between gap-4 shrink-0">
    <div>
        <h2 id="lembur-modal-title" class="text-[19px] sm:text-[20px] font-bold text-[#1E293B] tracking-tight">
            Pengajuan Lembur
        </h2>
        <p class="mt-1 text-[13.5px] text-slate-400">
            Lengkapi detail pengajuan lembur di bawah ini.
        </p>
    </div>

    <button
        type="button"
        wire:click="closeModal"
        class="w-9 h-9 rounded-full bg-[#F1F5F9] hover:bg-slate-200/80 active:bg-slate-200 text-slate-500 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
        aria-label="Tutup form pengajuan lembur"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>

<form wire:submit="submit" class="flex-1 flex flex-col min-h-0 overflow-hidden">
    <div class="flex-1 overflow-y-auto overscroll-contain px-6 sm:px-7 pb-5 space-y-4">
        <div>
            <label for="modal_tanggal_lembur" class="block text-[13.5px] font-semibold text-[#1E293B] mb-1.5">
                Tanggal Lembur <span class="text-rose-500">*</span>
            </label>

            <div class="relative">
                <div class="w-full h-[48px] rounded-2xl bg-[#F4F6FA] px-3.5 flex items-center justify-between gap-2 pointer-events-none">
                    <span class="text-[13px] sm:text-[14px] font-semibold text-[#1E293B] truncate">
                        {{ $tanggalLembur ? $this->formatTanggalIndo($tanggalLembur) : 'Pilih Tanggal' }}
                    </span>
                    <svg class="w-5 h-5 text-[#5584E5] shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                        <rect x="3" y="5" width="18" height="16" rx="2.5" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                    </svg>
                </div>

                <input
                    id="modal_tanggal_lembur"
                    type="date"
                    wire:model.live="tanggalLembur"
                    min="{{ $minimumDate }}"
                    aria-label="Tanggal Lembur"
                    aria-invalid="{{ $errors->has('tanggalLembur') ? 'true' : 'false' }}"
                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer text-base"
                >
            </div>

            @error('tanggalLembur')
                <p class="mt-1 text-xs font-medium text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div class="min-w-0">
                <label for="modal_jam_mulai_lembur" class="block text-[13px] sm:text-[13.5px] font-semibold text-[#1E293B] mb-1.5">
                    Jam Mulai <span class="text-rose-500">*</span>
                </label>

                <div class="relative">
                    <div class="w-full h-[48px] rounded-2xl bg-[#F4F6FA] px-3.5 flex items-center justify-between gap-2 pointer-events-none">
                        <span class="text-[13px] sm:text-[14px] font-semibold text-[#1E293B]">{{ $jamMulai ?: 'Pilih Jam' }}</span>
                        <svg class="w-5 h-5 text-[#5584E5] shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                        </svg>
                    </div>

                    <input
                        id="modal_jam_mulai_lembur"
                        type="time"
                        wire:model.live="jamMulai"
                        aria-label="Jam Mulai Lembur"
                        aria-invalid="{{ $errors->has('jamMulai') ? 'true' : 'false' }}"
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer text-base"
                    >
                </div>

                @error('jamMulai')
                    <p class="mt-1 text-xs font-medium text-rose-500" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div class="min-w-0">
                <label for="modal_jam_selesai_lembur" class="block text-[13px] sm:text-[13.5px] font-semibold text-[#1E293B] mb-1.5">
                    Jam Selesai <span class="text-rose-500">*</span>
                </label>

                <div class="relative">
                    <div class="w-full h-[48px] rounded-2xl bg-[#F4F6FA] px-3.5 flex items-center justify-between gap-2 pointer-events-none">
                        <span class="text-[13px] sm:text-[14px] font-semibold text-[#1E293B]">{{ $jamSelesai ?: 'Pilih Jam' }}</span>
                        <svg class="w-5 h-5 text-[#5584E5] shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                        </svg>
                    </div>

                    <input
                        id="modal_jam_selesai_lembur"
                        type="time"
                        wire:model.live="jamSelesai"
                        aria-label="Jam Selesai Lembur"
                        aria-invalid="{{ $errors->has('jamSelesai') ? 'true' : 'false' }}"
                        class="absolute inset-0 w-full h-full opacity-0 cursor-pointer text-base"
                    >
                </div>

                @error('jamSelesai')
                    <p class="mt-1 text-xs font-medium text-rose-500" role="alert">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="rounded-xl bg-[#EBF2FE] px-3.5 py-3 flex items-center justify-between gap-3 text-[#1559B7]">
            <div class="flex items-center gap-2 text-[13.5px] font-semibold">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                </svg>
                <span>Durasi Lembur</span>
            </div>
            <span class="text-[14px] font-bold tabular-nums">{{ $this->durasiLembur }}</span>
        </div>

        <div>
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <label for="modal_alasan_lembur" class="text-[13.5px] font-semibold text-[#1E293B]">
                    Alasan Lembur <span class="text-rose-500">*</span>
                </label>
                <span class="text-[11.5px] font-medium text-slate-400 tabular-nums shrink-0">{{ mb_strlen($alasanLembur) }} / 30</span>
            </div>

            <textarea
                id="modal_alasan_lembur"
                rows="3"
                maxlength="30"
                wire:model.live="alasanLembur"
                required
                aria-invalid="{{ $errors->has('alasanLembur') ? 'true' : 'false' }}"
                placeholder="Tuliskan alasan lembur..."
                class="w-full rounded-2xl bg-white border border-slate-200 p-3.5 text-base sm:text-[14px] text-[#1E293B] placeholder:text-slate-400 focus:outline-none focus:border-[#5887D9] focus:ring-3 focus:ring-[#5887D9]/15 transition-all resize-y min-h-[92px]"
            ></textarea>

            @error('alasanLembur')
                <p class="mt-1 text-xs font-medium text-rose-500" role="alert">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="shrink-0 border-t border-slate-100 bg-white px-6 sm:px-7 pt-3.5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6">
        <p class="text-[11.5px] text-slate-400 mb-2.5">
            Pastikan tanggal, jam, dan alasan lembur sudah sesuai sebelum melanjutkan.
        </p>

        <button type="submit" wire:loading.attr="disabled" class="w-full h-[48px] sm:h-[50px] rounded-2xl bg-[#1559B7] hover:bg-[#114A9A] active:scale-[0.99] disabled:opacity-60 text-white text-[14.5px] sm:text-[15px] font-semibold shadow-xs transition-all flex items-center justify-center gap-2 cursor-pointer">
            <span wire:loading.remove wire:target="submit">Kirim Pengajuan Lembur</span>
            <span wire:loading wire:target="submit">Memeriksa data...</span>
        </button>
    </div>
</form>
