@if ($jenisPengajuan === 'cuti')
    @php
        $user = auth()->user();

        $namaPemohon = $user?->nama ?? 'Rafid Dwi Putra Andino';

        $kodeKaryawan = $user?->karyawan?->kode_karyawan
            ?? $user?->karyawan?->nip
            ?? 'KRY-' . str_pad((string) ($user?->karyawan?->id ?? $user?->id ?? 1), 4, '0', STR_PAD_LEFT);

        $sisaCuti = $user?->karyawan?->sisa_cuti ?? 12;

        $initials = collect(explode(' ', trim($namaPemohon)))
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    @endphp
@endif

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
            if (this.dragY > 75) $wire.closeModal();
            this.dragY = 0;
        }
    }"
    x-effect="if ($wire.open) { lockScroll(); } else { unlockScroll(); }"
    x-on:touchmove.capture="if (dragging) { $event.preventDefault(); moveDrag($event.touches[0].clientY); }"
    x-on:touchend.window="endDrag()"
    x-on:mousemove.window="if (dragging) moveDrag($event.clientY)"
    x-on:mouseup.window="endDrag()"
>
    @if ($open)
        <div
            @keydown.escape.window="$wire.closeModal()"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="{{ $jenisPengajuan }}-modal-title"
        >
            <div
                wire:click="closeModal"
                class="fixed inset-0 bg-slate-900/40 backdrop-blur-[3px] transition-opacity"
            ></div>

            <div
                x-bind:style="dragY > 0 ? `transform: translateY(${dragY}px); transition: none;` : ''"
                class="relative z-10 w-full sm:max-w-[500px] max-h-[92dvh] sm:max-h-[90dvh] flex flex-col bg-white rounded-t-[28px] sm:rounded-[24px] shadow-2xl shadow-slate-900/15 border border-slate-100 overflow-hidden pl-[env(safe-area-inset-left)] pr-[env(safe-area-inset-right)]"
            >
                <div
                    x-on:touchstart.passive="beginDrag($event.touches[0].clientY)"
                    x-on:mousedown.prevent="beginDrag($event.clientY)"
                    class="flex w-full shrink-0 cursor-grab touch-none items-center justify-center pt-2.5 pb-1 select-none active:cursor-grabbing"
                    title="Geser ke bawah untuk menutup"
                    aria-label="Geser ke bawah untuk menutup"
                >
                    <span class="h-1.5 w-11 rounded-full bg-slate-300 transition-colors hover:bg-slate-400"></span>
                </div>

                @if ($step === 'form')
                    @include('livewire.karyawan.pengajuan.'.$jenisPengajuan.'.partials.step-form')
                @elseif ($step === 'confirm')
                    @include('livewire.karyawan.pengajuan.'.$jenisPengajuan.'.partials.step-confirm')
                @else
                    @include('livewire.karyawan.pengajuan.'.$jenisPengajuan.'.partials.step-success')
                @endif
            </div>
        </div>
    @endif
</div>
