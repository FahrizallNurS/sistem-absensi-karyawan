{{-- Popup Modal (Desktop) & Bottom Sheet (Mobile / iPhone) Pilihan Pengajuan --}}
<div
    x-show="pengajuanModalOpen"
    x-cloak
    @keydown.escape.window="pengajuanModalOpen = false"
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-pengajuan-title"
    style="display: none;"
>
    {{-- Backdrop Gelap dengan Efek Blur --}}
    <div
        x-show="pengajuanModalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="pengajuanModalOpen = false"
        class="fixed inset-0 bg-slate-900/35 backdrop-blur-[3px]"
    ></div>

    {{-- Kontainer Card --}}
    <div
        x-data="{
            startY: 0,
            dragY: 0,
            dragging: false,
            scrollLocked: false,
            savedScrollY: 0,
            lockScroll() {
                if (this.scrollLocked) return;
                this.savedScrollY = window.scrollY;
                document.body.style.position = 'fixed';
                document.body.style.top = `-${this.savedScrollY}px`;
                document.body.style.left = '0';
                document.body.style.right = '0';
                document.body.style.width = '100%';
                document.body.style.overflow = 'hidden';
                document.documentElement.style.overscrollBehavior = 'none';
                this.scrollLocked = true;
            },
            unlockScroll() {
                if (!this.scrollLocked) return;
                document.body.style.position = '';
                document.body.style.top = '';
                document.body.style.left = '';
                document.body.style.right = '';
                document.body.style.width = '';
                document.body.style.overflow = '';
                document.documentElement.style.overscrollBehavior = '';
                document.body.classList.remove('overflow-hidden');
                window.scrollTo(0, this.savedScrollY);
                this.scrollLocked = false;
            },
            beginDrag(clientY) {
                this.startY = clientY;
                this.dragging = true;
            },
            moveDrag(clientY) {
                if (!this.dragging) return;
                this.dragY = Math.max(0, clientY - this.startY);
            },
            endDrag() {
                if (!this.dragging) return;
                this.dragging = false;
                if (this.dragY > 75) pengajuanModalOpen = false;
                this.dragY = 0;
            }
        }"
        x-show="pengajuanModalOpen"
        x-effect="if (pengajuanModalOpen) { lockScroll(); } else { unlockScroll(); }"
        x-on:touchmove.capture="if (dragging) { $event.preventDefault(); moveDrag($event.touches[0].clientY); }"
        x-on:touchend.window="endDrag()"
        x-on:mousemove.window="if (dragging) moveDrag($event.clientY)"
        x-on:mouseup.window="endDrag()"
        x-bind:style="dragY > 0 ? `transform: translateY(${dragY}px); transition: none;` : ''"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
        class="relative z-10 w-full sm:max-w-[440px] bg-white rounded-t-[28px] sm:rounded-[24px] shadow-2xl shadow-slate-900/15 border border-slate-100/80 px-6 pt-2 sm:pt-2 pb-[max(1.5rem,env(safe-area-inset-bottom))] sm:pb-6 pl-[max(1.5rem,env(safe-area-inset-left))] pr-[max(1.5rem,env(safe-area-inset-right))]"
    >
        {{-- Handle untuk menggeser atau menutup bottom sheet di layar HP --}}
        <div
            x-on:touchstart.passive="beginDrag($event.touches[0].clientY)"
            x-on:mousedown.prevent="beginDrag($event.clientY)"
            class="flex w-full cursor-grab touch-none items-center justify-center pt-1 pb-1 select-none active:cursor-grabbing"
            title="Geser ke bawah untuk menutup"
            aria-label="Geser ke bawah untuk menutup"
        >
            <span class="h-1.5 w-11 rounded-full bg-slate-300 transition-colors hover:bg-slate-400"></span>
        </div>

        {{-- Header Modal --}}
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="modal-pengajuan-title" class="text-[18px] sm:text-[19px] font-bold text-[#1E293B] tracking-tight">
                    Pengajuan
                </h2>
                <p class="mt-1.5 text-[13.5px] text-slate-400 leading-relaxed">
                    Pilih jenis pengajuan yang kamu perlukan.
                </p>
            </div>

            <button
                type="button"
                @click="pengajuanModalOpen = false"
                class="w-9 h-9 rounded-full bg-[#F1F5F9] hover:bg-slate-200/80 active:bg-slate-200 text-slate-500 flex items-center justify-center shrink-0 transition-colors"
                aria-label="Tutup pilihan pengajuan"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="border-t border-slate-100 mt-5"></div>

        {{-- Daftar 4 Jenis Pengajuan --}}
        <div class="divide-y divide-slate-100">

            {{-- 1. Pengajuan Izin --}}
            <a
                href="{{ route('karyawan.pengajuan.create', ['jenis' => 'izin']) }}"
                @click="pengajuanModalOpen = false; $event.preventDefault(); Livewire.dispatch('open-izin-modal')"
                class="flex items-center justify-between gap-3.5 py-3.5 sm:py-4 px-2 -mx-2 rounded-2xl hover:bg-slate-50/90 active:bg-slate-100/80 transition-colors group"
            >
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#EBF2FE] text-[#5584E5] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 3H7a2 2 0 00-2 2v14a2 2 0 002 2h10a2 2 0 002-2V8l-5-5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 3v5h5M9 13h6M9 17h4" />
                        </svg>
                    </div>
                    <span class="text-[14.5px] font-medium text-[#1E293B] group-hover:text-[#5584E5] transition-colors truncate">
                        Pengajuan Izin
                    </span>
                </div>

                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            {{-- 2. Pengajuan Cuti (Desktop/Tablet = Popup Modal, HP = Halaman Mobile) --}}
            <a
                href="{{ route('karyawan.pengajuan.create', ['jenis' => 'cuti']) }}"
                @click="
                    pengajuanModalOpen = false;
                    if (window.innerWidth >= 768) {
                        $event.preventDefault();
                        Livewire.dispatch('open-cuti-modal');
                    }
                "
                class="flex items-center justify-between gap-3.5 py-3.5 sm:py-4 px-2 -mx-2 rounded-2xl hover:bg-slate-50/90 active:bg-slate-100/80 transition-colors group"
            >
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#F3EEFE] text-[#8B5CF6] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 3v3m8-3v3M4 9h16M6 5h12a2 2 0 012 2v11a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 12v4m-2-2h4" />
                        </svg>
                    </div>
                    <span class="text-[14.5px] font-medium text-[#1E293B] group-hover:text-[#8B5CF6] transition-colors truncate">
                        Pengajuan Cuti
                    </span>
                </div>

                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            {{-- 3. Pengajuan Lembur --}}
            <a
                href="{{ route('karyawan.pengajuan.create', ['jenis' => 'lembur']) }}"
                @click="pengajuanModalOpen = false; $event.preventDefault(); Livewire.dispatch('open-lembur-modal')"
                class="flex items-center justify-between gap-3.5 py-3.5 sm:py-4 px-2 -mx-2 rounded-2xl hover:bg-slate-50/90 active:bg-slate-100/80 transition-colors group"
            >
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#FFF4E5] text-[#E0823D] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.94 13A9 9 0 1 0 13 20.94" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 15v6m-3-3h6" />
                        </svg>
                    </div>
                    <span class="text-[14.5px] font-medium text-[#1E293B] group-hover:text-[#E0823D] transition-colors truncate">
                        Pengajuan Lembur
                    </span>
                </div>

                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            {{-- 4. Reimbursement --}}
            <a
                href="{{ route('karyawan.pengajuan.create', ['jenis' => 'reimbursement']) }}"
                @click="pengajuanModalOpen = false; $event.preventDefault(); Livewire.dispatch('open-reimbursement-modal')"
                class="flex items-center justify-between gap-3.5 py-3.5 sm:py-4 px-2 -mx-2 rounded-2xl hover:bg-slate-50/90 active:bg-slate-100/80 transition-colors group"
            >
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#FDF2F4] text-[#D96B78] flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2h12a2 2 0 002-2v-1" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h15a1 1 0 011 1v8a1 1 0 01-1 1H4" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 12h4v2h-4a1 1 0 010-2z" />
                        </svg>
                    </div>
                    <span class="text-[14.5px] font-medium text-[#1E293B] group-hover:text-[#D96B78] transition-colors truncate">
                        Reimbursement
                    </span>
                </div>

                <svg class="w-4 h-4 text-slate-400 group-hover:text-slate-600 group-hover:translate-x-0.5 transition-all shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </a>

        </div>
    </div>
</div>
