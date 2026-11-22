<div class="px-6 sm:px-7 pt-3 sm:pt-7 pb-4 flex items-start justify-between gap-4 shrink-0">
    <div>
        <h2 id="cuti-modal-title" class="text-[19px] sm:text-[20px] font-bold text-[#1E293B] tracking-tight">
            Pengajuan Cuti
        </h2>
        <p class="mt-1 text-[13.5px] text-slate-400">
            Lengkapi detail pengajuan cuti di bawah ini.
        </p>
    </div>

    <button
        type="button"
        wire:click="closeModal"
        class="w-9 h-9 rounded-full bg-[#F1F5F9] hover:bg-slate-200/80 active:bg-slate-200 text-slate-500 flex items-center justify-center shrink-0 transition-colors cursor-pointer"
        aria-label="Tutup form pengajuan cuti"
    >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
    </button>
</div>

<form wire:submit="submit" class="flex-1 flex flex-col min-h-0 overflow-hidden">
    {{-- Area Input Scrollable --}}
    <div class="flex-1 overflow-y-auto overscroll-contain px-6 sm:px-7 pb-5 space-y-4">

        {{-- 1. Pemohon Cuti --}}
        <div>
            <label class="block text-[13.5px] font-semibold text-[#1E293B] mb-1.5">
                Pemohon Cuti
            </label>

            <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-2xl bg-[#F8FAFC] border border-slate-200/80">
                <div class="flex items-center gap-3 min-w-0">
                    @if ($user?->profile_photo_url)
                        <img
                            src="{{ $user->profile_photo_url }}"
                            alt="{{ $namaPemohon }}"
                            class="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0"
                        >
                    @else
                        <div class="w-9 h-9 rounded-full bg-[#EBF2FE] text-[#5584E5] text-xs font-bold flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </div>
                    @endif

                    <div class="min-w-0">
                        <p class="text-[13.5px] font-semibold text-[#1E293B] truncate">
                            {{ $namaPemohon }}
                        </p>
                        <p class="text-[11.5px] text-slate-400 truncate">
                            {{ $kodeKaryawan }} &middot; Karyawan
                        </p>
                    </div>
                </div>

                <span class="px-2.5 py-1 rounded-lg bg-[#EBF2FE] text-[#5584E5] text-[11px] font-semibold whitespace-nowrap shrink-0">
                    Sisa {{ $sisaCuti }} hari
                </span>
            </div>
        </div>

        {{-- 2. Cuti Karena Apa? * --}}
        <div>
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <label for="modal_kategori_cuti" class="text-[13.5px] font-semibold text-[#1E293B]">
                    Cuti Karena Apa? <span class="text-rose-500">*</span>
                </label>
                <span class="text-[11.5px] font-medium text-slate-400 tabular-nums shrink-0">
                    {{ mb_strlen($kategori_cuti) }} / 30
                </span>
            </div>

            <input
                id="modal_kategori_cuti"
                type="text"
                maxlength="30"
                wire:model.live="kategori_cuti"
                placeholder="Misal: Cuti tahunan, Acara keluarga..."
                class="w-full h-[48px] rounded-2xl bg-white border border-slate-200 px-3.5 text-base sm:text-[14px] text-[#1E293B] placeholder:text-slate-400 focus:outline-none focus:border-[#5887D9] focus:ring-3 focus:ring-[#5887D9]/15 transition-all"
            >

            @error('kategori_cuti')
                <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- 3. Tanggal Mulai Cuti * & Tanggal Selesai Cuti * --}}
        <div>
            <div class="grid grid-cols-2 gap-3">
                {{-- Tanggal Mulai --}}
                <div class="min-w-0">
                    <label for="modal_tanggal_mulai" class="block text-[13px] sm:text-[13.5px] font-semibold text-[#1E293B] mb-1.5 truncate">
                        Tanggal Mulai Cuti <span class="text-rose-500">*</span>
                    </label>

                    <div class="relative">
                        <div class="w-full h-[48px] rounded-2xl bg-[#F4F6FA] px-3.5 flex items-center justify-between gap-2 pointer-events-none">
                            <span class="text-[13px] sm:text-[13.5px] font-semibold text-[#1E293B] truncate">
                                {{ $tanggal_mulai ? $this->formatTanggalIndo($tanggal_mulai) : 'Pilih Tanggal' }}
                            </span>

                            <svg class="w-4 h-4 text-[#5584E5] shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <rect x="3" y="5" width="18" height="16" rx="2.5" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                            </svg>
                        </div>

                        <input
                            id="modal_tanggal_mulai"
                            type="date"
                            wire:model.live="tanggal_mulai"
                            aria-label="Tanggal Mulai Cuti"
                            class="absolute inset-0 w-full h-full opacity-0 cursor-pointer text-base"
                        >
                    </div>

                    @error('tanggal_mulai')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Tanggal Selesai --}}
                <div class="min-w-0">
                    <label for="modal_tanggal_selesai" class="block text-[13px] sm:text-[13.5px] font-semibold text-[#1E293B] mb-1.5 truncate">
                        Tanggal Selesai Cuti <span class="text-rose-500">*</span>
                    </label>

                    <div class="relative">
                        <div class="w-full h-[48px] rounded-2xl px-3.5 flex items-center justify-between gap-2 pointer-events-none {{ $tanggal_mulai ? 'bg-[#F4F6FA]' : 'bg-[#F8FAFC]' }}">
                            <span class="text-[13px] sm:text-[13.5px] truncate {{ $tanggal_mulai ? 'font-semibold text-[#1E293B]' : 'font-medium text-slate-400' }}">
                                {{ $tanggal_selesai ? $this->formatTanggalIndo($tanggal_selesai) : 'Pilih Tanggal' }}
                            </span>

                            <svg class="w-4 h-4 shrink-0 {{ $tanggal_mulai ? 'text-[#5584E5]' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <rect x="3" y="5" width="18" height="16" rx="2.5" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                            </svg>
                        </div>

                        <input
                            id="modal_tanggal_selesai"
                            type="date"
                            wire:model.live="tanggal_selesai"
                            min="{{ $tanggal_mulai }}"
                            @disabled($tanggal_mulai === '')
                            aria-label="Tanggal Selesai Cuti"
                            class="absolute inset-0 w-full h-full opacity-0 text-base {{ $tanggal_mulai ? 'cursor-pointer' : 'cursor-not-allowed' }}"
                        >
                    </div>

                    @error('tanggal_selesai')
                        <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if ($tanggal_mulai === '')
                <p class="mt-1.5 text-[11.5px] text-slate-400 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[#5887D9] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01" />
                    </svg>
                    <span>Isi tanggal mulai cuti terlebih dahulu untuk mengaktifkan tanggal selesai.</span>
                </p>
            @elseif ($this->totalHari > 0)
                <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#EBF2FE] text-[#5584E5] text-xs font-semibold">
                    <span>Total durasi: {{ $this->totalHari }} Hari Kerja</span>
                </div>
            @endif
        </div>

        {{-- 4. Alasan Cuti * --}}
        <div>
            <div class="flex items-center justify-between gap-2 mb-1.5">
                <label for="modal_alasan_cuti" class="text-[13.5px] font-semibold text-[#1E293B]">
                    Alasan Cuti <span class="text-rose-500">*</span>
                </label>
                <span class="text-[11.5px] font-medium text-slate-400 tabular-nums shrink-0">
                    {{ mb_strlen($alasan) }} / 200
                </span>
            </div>

            <textarea
                id="modal_alasan_cuti"
                rows="3"
                maxlength="200"
                wire:model.live="alasan"
                placeholder="Tuliskan detail alasan Anda di sini..."
                class="w-full rounded-2xl bg-white border border-slate-200 p-3.5 text-base sm:text-[14px] text-[#1E293B] placeholder:text-slate-400 focus:outline-none focus:border-[#5887D9] focus:ring-3 focus:ring-[#5887D9]/15 transition-all resize-y min-h-[92px]"
            ></textarea>

            @error('alasan')
                <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
            @enderror
        </div>

        {{-- 5. Lampiran Bukti (Opsional) --}}
        <div>
            <label class="block text-[13.5px] font-semibold text-[#1E293B] mb-2">
                Lampiran Bukti <span class="text-xs font-normal text-slate-400">(Opsional)</span>
            </label>

            @if ($lampiran)
                <div class="rounded-2xl bg-[#F4F6FA] border border-slate-200 px-3.5 py-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-[#EBF2FE] text-[#5584E5] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-[#1E293B] truncate">
                                {{ $lampiran->getClientOriginalName() }}
                            </p>
                            <p class="text-[11px] text-slate-400">
                                {{ number_format($lampiran->getSize() / 1024, 0) }} KB
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        wire:click="hapusLampiran"
                        class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold shrink-0 transition-colors cursor-pointer"
                    >
                        Hapus
                    </button>
                </div>
            @else
                {{-- Tampilan HP: 2 Kartu Kamera & Dokumen --}}
                <div class="grid grid-cols-2 gap-3 sm:hidden">
                    <label class="cursor-pointer rounded-2xl bg-[#F4F6FA] active:scale-[0.99] transition-all py-4 px-3 flex flex-col items-center justify-center text-center">
                        <div class="w-11 h-11 rounded-full bg-[#EBF2FE] text-[#5584E5] flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h2l1.5-2h7L17 7h2a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <circle cx="12" cy="13" r="3.2" />
                            </svg>
                        </div>
                        <span class="text-[13.5px] font-bold text-[#1E293B]">Kamera</span>
                        <span class="mt-0.5 text-[11.5px] text-slate-400">Ambil foto</span>

                        <input
                            type="file"
                            accept="image/*"
                            capture="environment"
                            wire:model="lampiran"
                            class="sr-only"
                        >
                    </label>

                    <label class="cursor-pointer rounded-2xl bg-[#F4F6FA] active:scale-[0.99] transition-all py-4 px-3 flex flex-col items-center justify-center text-center">
                        <div class="w-11 h-11 rounded-full bg-[#EBF2FE] text-[#5584E5] flex items-center justify-center mb-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                            </svg>
                        </div>
                        <span class="text-[13.5px] font-bold text-[#1E293B]">Dokumen</span>
                        <span class="mt-0.5 text-[11.5px] text-slate-400">Pilih file</span>

                        <input
                            type="file"
                            accept=".jpg,.jpeg,.png,.pdf"
                            wire:model="lampiran"
                            class="sr-only"
                        >
                    </label>
                </div>

                {{-- Tampilan Desktop/Tablet: Dropzone Ringkas --}}
                <label class="hidden sm:flex cursor-pointer rounded-2xl border border-dashed border-slate-200 hover:border-[#5887D9] bg-[#F8FAFC]/70 hover:bg-[#EBF2FE]/30 px-4 py-3 items-center justify-between gap-3 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-xl bg-[#EBF2FE] text-[#5584E5] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[13px] font-medium text-[#1E293B] truncate">
                                Pilih foto atau dokumen bukti
                            </p>
                            <p class="text-[11px] text-slate-400 truncate">
                                Format didukung: JPG, PNG, PDF (Max 2 MB)
                            </p>
                        </div>
                    </div>

                    <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-600 shrink-0">
                        Pilih File
                    </span>

                    <input
                        type="file"
                        accept=".jpg,.jpeg,.png,.pdf,image/*"
                        wire:model="lampiran"
                        class="sr-only"
                    >
                </label>

                <div class="mt-2.5 sm:hidden rounded-xl border border-slate-200/80 py-2 px-3 text-center text-[11.5px] text-slate-400">
                    Format didukung: JPG, PNG, PDF (Max 2 Mb)
                </div>
            @endif

            <div wire:loading wire:target="lampiran" class="mt-1.5 text-xs font-medium text-[#5887D9]">
                Mengunggah lampiran...
            </div>

            @error('lampiran')
                <p class="mt-1 text-xs font-medium text-rose-500">{{ $message }}</p>
            @enderror
        </div>

    </div>

    {{-- 6. Sticky Footer Tombol Lanjut ke Konfirmasi --}}
    <div class="shrink-0 border-t border-slate-100 bg-white px-6 sm:px-7 pt-3.5 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:pb-6">
        <p class="text-[11.5px] text-slate-400 mb-2.5">
            Pastikan tanggal dan alasan cuti sudah sesuai sebelum melanjutkan.
        </p>

        <button
            type="submit"
            wire:loading.attr="disabled"
            class="w-full h-[48px] sm:h-[50px] rounded-2xl bg-[#1559B7] hover:bg-[#114A9A] active:scale-[0.99] disabled:opacity-60 text-white text-[14.5px] sm:text-[15px] font-semibold shadow-xs transition-all flex items-center justify-center gap-2 cursor-pointer"
        >
            <span wire:loading.remove wire:target="submit">Kirim Pengajuan Cuti</span>
            <span wire:loading wire:target="submit">Memeriksa data...</span>
        </button>
    </div>
</form>