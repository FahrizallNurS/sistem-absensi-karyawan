@php
    $user = auth()->user();

    $kodeKaryawan = $user?->karyawan?->kode_karyawan
        ?? $user?->karyawan?->nip
        ?? 'KRY-' . str_pad((string) ($user?->karyawan?->id ?? $user?->id ?? 1), 4, '0', STR_PAD_LEFT);

    $sisaCuti = $user?->karyawan?->sisa_cuti ?? 12;

    $initials = collect(explode(' ', trim($user->nama ?? 'K')))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="w-full min-h-dvh bg-white sm:bg-transparent">
    <div class="w-full max-w-2xl mx-auto sm:bg-white sm:rounded-[24px] sm:border sm:border-slate-100 sm:shadow-xs overflow-hidden">

        {{-- ===============================================================
             HEADER PUTIH BERSIH (Aman untuk Notch / Dynamic Island iOS)
             =============================================================== --}}
        <div class="sticky top-0 z-20 bg-white/95 backdrop-blur-xs border-b border-slate-100 px-5 sm:px-8 pt-[max(0.875rem,env(safe-area-inset-top))] pb-3.5">
            <div class="flex items-center justify-between gap-3">
                <a
                    href="{{ route('karyawan.pengajuan.index') }}"
                    class="inline-flex items-center gap-2.5 py-1.5 -ml-1.5 px-1.5 rounded-xl text-[#1E293B] hover:bg-slate-100 active:bg-slate-200/70 transition-colors"
                >
                    <svg class="w-5 h-5 text-slate-600 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span class="text-[16px] font-bold tracking-tight">Pengajuan Cuti</span>
                </a>

                <span class="px-3 py-1 rounded-full bg-[#EBF2FE] text-[#5584E5] text-[11.5px] font-semibold whitespace-nowrap shrink-0">
                    Sisa {{ $sisaCuti }} Hari
                </span>
            </div>
        </div>

        {{-- ===============================================================
             ISI FORMULIR PENGAJUAN CUTI
             =============================================================== --}}
        <div class="px-5 sm:px-8 pt-5 pb-[calc(2.25rem+env(safe-area-inset-bottom))] sm:pb-8">

            <p class="text-[13.5px] text-slate-400 mb-4">
                Lengkapi detail pengajuan cuti di bawah ini.
            </p>

            {{-- Kartu Pemohon Cuti --}}
            <div class="mb-6 rounded-2xl bg-[#F8FAFC] border border-slate-200/80 px-4 py-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if ($user?->profile_photo_url)
                        <img
                            src="{{ $user->profile_photo_url }}"
                            alt="{{ $user->nama }}"
                            class="w-10 h-10 rounded-full object-cover border border-slate-200 shrink-0"
                        >
                    @else
                        <div class="w-10 h-10 rounded-full bg-[#EBF2FE] text-[#5584E5] text-xs font-bold flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </div>
                    @endif

                    <div class="min-w-0">
                        <p class="text-[10.5px] font-semibold uppercase tracking-[0.08em] text-slate-400">
                            PEMOHON CUTI
                        </p>
                        <p class="text-[14.5px] font-bold text-[#1E293B] truncate">
                            {{ $user?->nama ?? 'Karyawan' }}
                        </p>
                        <p class="text-[11.5px] text-slate-400 truncate">
                            {{ $kodeKaryawan }} &middot; Karyawan
                        </p>
                    </div>
                </div>
            </div>

            {{-- Notifikasi Sukses Sementara --}}
            @if ($berhasilPratinjau)
                <div class="mb-6 rounded-2xl bg-emerald-50 border border-emerald-200/80 p-4 flex items-start gap-3">
                    <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 mt-0.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div class="text-sm text-emerald-900">
                        <p class="font-semibold">Formulir pengajuan cuti siap dikirim!</p>
                        <p class="mt-0.5 text-xs text-emerald-700">
                            {{ $kategori_cuti }} ({{ $this->totalHari }} hari) telah tervalidasi dan siap disambungkan ke database tim.
                        </p>
                    </div>
                </div>
            @endif

            <form wire:submit="submit" class="space-y-6">

                {{-- 1. Cuti Karena Apa? * --}}
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <label for="kategori_cuti" class="text-[14.5px] font-bold text-[#1E293B]">
                            Cuti Karena Apa? <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[12.5px] font-medium text-slate-400 tabular-nums shrink-0">
                            {{ mb_strlen($kategori_cuti) }} / 30
                        </span>
                    </div>

                    <input
                        id="kategori_cuti"
                        type="text"
                        maxlength="30"
                        wire:model.live="kategori_cuti"
                        placeholder="Misal: Cuti tahunan, Acara keluarga..."
                        class="w-full h-[52px] rounded-2xl bg-white border border-slate-200/90 focus:border-[#5887D9] focus:ring-3 focus:ring-[#5887D9]/15 px-4 text-base sm:text-[14.5px] text-[#1E293B] placeholder:text-slate-400 transition-all focus:outline-none"
                    >

                    @error('kategori_cuti')
                        <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 2. Tanggal Mulai Cuti * & Tanggal Selesai Cuti * --}}
                <div>
                    <div class="grid grid-cols-2 gap-3.5">

                        {{-- Tanggal Mulai Cuti --}}
                        <div class="min-w-0">
                            <label for="tanggal_mulai" class="block text-[13.5px] sm:text-[14px] font-bold text-[#1E293B] mb-2.5 truncate">
                                Tanggal Mulai Cuti <span class="text-rose-500">*</span>
                            </label>

                            <div class="relative">
                                <div class="w-full h-[50px] rounded-2xl bg-[#F4F6FA] px-4 flex items-center justify-between gap-2 pointer-events-none">
                                    <span class="text-[13.5px] font-semibold text-[#1E293B] truncate">
                                        {{ $tanggal_mulai ? \Carbon\Carbon::parse($tanggal_mulai)->translatedFormat('d M Y') : 'Pilih Tanggal' }}
                                    </span>

                                    <svg class="w-5 h-5 text-[#5584E5] shrink-0" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                                        <rect x="3" y="5" width="18" height="16" rx="2.5" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                                    </svg>
                                </div>

                                <input
                                    id="tanggal_mulai"
                                    type="date"
                                    wire:model.live="tanggal_mulai"
                                    aria-label="Tanggal Mulai Cuti"
                                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer text-base"
                                >
                            </div>

                            @error('tanggal_mulai')
                                <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Tanggal Selesai Cuti (Terkunci sebelum Tanggal Mulai diisi) --}}
                        <div class="min-w-0">
                            <label for="tanggal_selesai" class="block text-[13.5px] sm:text-[14px] font-bold text-[#1E293B] mb-2.5 truncate">
                                Tanggal Selesai Cuti <span class="text-rose-500">*</span>
                            </label>

                            <div class="relative">
                                <div class="w-full h-[50px] rounded-2xl px-4 flex items-center justify-between gap-2 pointer-events-none {{ $tanggal_mulai ? 'bg-[#F4F6FA]' : 'bg-[#F8FAFC]' }}">
                                    <span class="text-[13.5px] truncate {{ $tanggal_mulai ? 'font-semibold text-[#1E293B]' : 'font-medium text-slate-400' }}">
                                        {{ $tanggal_selesai ? \Carbon\Carbon::parse($tanggal_selesai)->translatedFormat('d M Y') : 'Pilih Tanggal' }}
                                    </span>

                                    <svg class="w-5 h-5 shrink-0 {{ $tanggal_mulai ? 'text-[#5584E5]' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.85" viewBox="0 0 24 24">
                                        <rect x="3" y="5" width="18" height="16" rx="2.5" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 3v4M8 3v4M3 10h18" />
                                    </svg>
                                </div>

                                <input
                                    id="tanggal_selesai"
                                    type="date"
                                    wire:model.live="tanggal_selesai"
                                    min="{{ $tanggal_mulai }}"
                                    @disabled($tanggal_mulai === '')
                                    aria-label="Tanggal Selesai Cuti"
                                    class="absolute inset-0 w-full h-full opacity-0 text-base {{ $tanggal_mulai ? 'cursor-pointer' : 'cursor-not-allowed' }}"
                                >
                            </div>

                            @error('tanggal_selesai')
                                <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>

                    @if ($tanggal_mulai === '')
                        <p class="mt-2 text-[11.5px] text-slate-400 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-[#5584E5] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="12" r="9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01" />
                            </svg>
                            <span>Isi tanggal mulai cuti terlebih dahulu sebelum memilih tanggal selesai.</span>
                        </p>
                    @elseif ($this->totalHari > 0)
                        <div class="mt-2.5 inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-[#EBF2FE] text-[#5584E5] text-xs font-semibold">
                            <span>Total durasi pengajuan: {{ $this->totalHari }} hari</span>
                        </div>
                    @endif
                </div>

                {{-- 3. Alasan Cuti * --}}
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2.5">
                        <label for="alasan_cuti" class="text-[14.5px] font-bold text-[#1E293B]">
                            Alasan Cuti <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[12.5px] font-medium text-slate-400 tabular-nums shrink-0">
                            {{ mb_strlen($alasan) }} / 200
                        </span>
                    </div>

                    <textarea
                        id="alasan_cuti"
                        rows="4"
                        maxlength="200"
                        wire:model.live="alasan"
                        placeholder="Tuliskan detail alasan Anda di sini..."
                        class="w-full rounded-2xl bg-white border border-slate-200/90 focus:border-[#5887D9] focus:ring-3 focus:ring-[#5887D9]/15 p-4 text-base sm:text-[14.5px] text-[#1E293B] placeholder:text-slate-400 transition-all focus:outline-none resize-y min-h-[124px]"
                    ></textarea>

                    @error('alasan')
                        <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 4. Lampiran Bukti (Kamera & Dokumen) --}}
                <div>
                    <label class="block text-[14.5px] font-bold text-[#1E293B] mb-3">
                        Lampiran Bukti <span class="text-xs font-normal text-slate-400">(Opsional)</span>
                    </label>

                    @if ($lampiran)
                        <div class="rounded-2xl bg-[#F4F6FA] border border-slate-200/80 p-3.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-11 h-11 rounded-full bg-[#EBF2FE] text-[#5584E5] flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-[#1E293B] truncate">
                                        {{ $lampiran->getClientOriginalName() }}
                                    </p>
                                    <p class="text-xs text-slate-400">
                                        {{ number_format($lampiran->getSize() / 1024, 0) }} KB
                                    </p>
                                </div>
                            </div>

                            <button
                                type="button"
                                wire:click="hapusLampiran"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold shrink-0 transition-colors"
                            >
                                Hapus
                            </button>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-3.5">
                            {{-- Kartu Kamera --}}
                            <label class="cursor-pointer rounded-2xl bg-[#F4F6FA] hover:bg-[#ECEFF5] active:scale-[0.99] transition-all py-6 px-3 flex flex-col items-center justify-center text-center">
                                <div class="w-12 h-12 rounded-full bg-[#EBF2FE] text-[#5584E5] flex items-center justify-center mb-3">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h2l1.5-2h7L17 7h2a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <circle cx="12" cy="13" r="3.2" />
                                    </svg>
                                </div>
                                <span class="text-[14px] font-bold text-[#1E293B]">Kamera</span>
                                <span class="mt-0.5 text-[12px] text-slate-400">Ambil foto</span>

                                <input
                                    type="file"
                                    accept="image/*"
                                    capture="environment"
                                    wire:model="lampiran"
                                    class="sr-only"
                                >
                            </label>

                            {{-- Kartu Dokumen --}}
                            <label class="cursor-pointer rounded-2xl bg-[#F4F6FA] hover:bg-[#ECEFF5] active:scale-[0.99] transition-all py-6 px-3 flex flex-col items-center justify-center text-center">
                                <div class="w-12 h-12 rounded-full bg-[#EBF2FE] text-[#5584E5] flex items-center justify-center mb-3">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z" />
                                    </svg>
                                </div>
                                <span class="text-[14px] font-bold text-[#1E293B]">Dokumen</span>
                                <span class="mt-0.5 text-[12px] text-slate-400">Pilih file</span>

                                <input
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    wire:model="lampiran"
                                    class="sr-only"
                                >
                            </label>
                        </div>
                    @endif

                    <div wire:loading wire:target="lampiran" class="mt-2 text-xs font-medium text-[#5584E5]">
                        Mengunggah lampiran...
                    </div>

                    <div class="mt-3.5 rounded-2xl border border-slate-200/90 py-3 px-4 text-center text-[12.5px] text-slate-500">
                        Format didukung: JPG, PNG, PDF (Max 2 Mb)
                    </div>

                    @error('lampiran')
                        <p class="mt-1.5 text-xs font-medium text-rose-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 5. Tombol Kirim Pengajuan --}}
                <div class="pt-1">
                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="w-full h-[50px] rounded-2xl bg-[#5887D9] hover:bg-[#4976C7] active:scale-[0.99] disabled:opacity-60 text-white text-[15px] font-semibold shadow-xs transition-all flex items-center justify-center gap-2"
                    >
                        <span wire:loading.remove wire:target="submit">Kirim Pengajuan Cuti</span>
                        <span wire:loading wire:target="submit">Memproses pengajuan...</span>
                    </button>
                </div>

            </form>
        </div>

    </div>
</div>