@props([
    'detail' => null,
])

@php
    $timeFields = [
        'check_in' => ['label' => 'Jam masuk', 'icon' => 'log-in'],
        'check_out' => ['label' => 'Jam keluar', 'icon' => 'log-out'],
    ];
@endphp

{{-- Bottom sheet di mobile, modal di tengah layar mulai breakpoint sm. Bisa ditutup dengan menggeser handle ke bawah. --}}
@if ($detail)
    <div
        x-data="{
            startY: 0,
            dragY: 0,
            dragging: false,
            scrollLocked: false,
            savedScrollY: 0,
            init() { this.lockScroll() },
            destroy() { this.unlockScroll() },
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
                if (this.dragY > 75) this.$wire.closeDetail();
                this.dragY = 0;
            }
        }"
        x-on:touchmove.capture="if (dragging) { $event.preventDefault(); moveDrag($event.touches[0].clientY); }"
        x-on:touchend.window="endDrag()"
        x-on:touchcancel.window="endDrag()"
        x-on:mousemove.window="if (dragging) moveDrag($event.clientY)"
        x-on:mouseup.window="endDrag()"
        x-on:keydown.escape.window="$wire.closeDetail()"
        role="dialog"
        aria-modal="true"
        aria-labelledby="detail-presensi-title"
        class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4"
    >
        {{-- Latar: klik untuk menutup --}}
        <div
            wire:click="closeDetail"
            class="absolute inset-0 bg-slate-900/50 backdrop-blur-xs"
            aria-hidden="true"
        ></div>

        <div
            x-bind:style="dragY > 0 ? `transform: translateY(${dragY}px); transition: none;` : ''"
            class="relative z-10 flex max-h-[92dvh] w-full max-w-[460px] flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:rounded-3xl"
        >
            {{-- Handle: geser ke bawah untuk menutup --}}
            <div
                x-on:touchstart.passive="beginDrag($event.touches[0].clientY)"
                x-on:mousedown.prevent="beginDrag($event.clientY)"
                class="flex w-full shrink-0 cursor-grab touch-none items-center justify-center pt-2.5 pb-1 select-none active:cursor-grabbing"
                title="Geser ke bawah untuk menutup"
                aria-label="Geser ke bawah untuk menutup"
            >
                <span class="h-1.5 w-11 rounded-full bg-slate-300 transition-colors hover:bg-slate-400"></span>
            </div>

            {{-- Isi: bagian ini yang bisa di-scroll --}}
            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 pt-2 pb-[max(1.25rem,env(safe-area-inset-bottom))] sm:px-6 sm:pt-3 sm:pb-6">

                {{-- Judul & tombol tutup --}}
                <div class="flex items-center justify-between gap-3">
                    <h2 id="detail-presensi-title" class="text-lg font-bold tracking-tight text-slate-900">
                        Detail presensi
                    </h2>

                    <button
                        type="button"
                        wire:click="closeDetail"
                        aria-label="Tutup detail"
                        class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition-colors hover:bg-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                    >
                        <x-ui.icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                {{-- Tanggal --}}
                <div class="mt-4 flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                        <x-ui.icon name="calendar-check" class="h-5 w-5" />
                    </span>

                    <div>
                        <p class="text-xs text-slate-500">Catatan kehadiran</p>
                        <p class="text-sm font-bold text-slate-900 sm:text-base">{{ $detail['date_long'] }}</p>
                    </div>
                </div>

                {{-- Jam masuk & keluar beserta sumbernya --}}
                <div class="mt-4 grid grid-cols-2 divide-x divide-slate-200/80 rounded-2xl border border-slate-200/80 bg-slate-50/70 py-4">
                    @foreach ($timeFields as $field => $meta)
                        <div class="px-4">
                            <p class="flex items-center gap-1.5 text-xs text-slate-500">
                                <x-ui.icon :name="$meta['icon']" class="h-4 w-4 text-blue-600" />
                                {{ $meta['label'] }}
                            </p>

                            <p
                                @class([
                                    'mt-2 text-xl font-bold tabular-nums',
                                    'text-slate-900' => filled($detail[$field]),
                                    'text-slate-300' => blank($detail[$field]),
                                ])
                            >
                                {{ $detail[$field] ?? '—' }}
                            </p>

                            <x-presensi.source-label
                                :source="filled($detail[$field]) ? $detail[$field.'_source'] : null"
                            />
                        </div>
                    @endforeach
                </div>

                {{-- Status & keterlambatan --}}
                <dl class="mt-4 divide-y divide-slate-100 text-sm">
                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="text-slate-500">Status presensi</dt>
                        <dd><x-presensi.status-badge :status="$detail['status']" /></dd>
                    </div>

                    <div class="flex items-center justify-between gap-3 py-3">
                        <dt class="text-slate-500">Keterlambatan</dt>
                        <dd
                            @class([
                                'font-semibold tabular-nums',
                                'text-amber-600' => filled($detail['late']),
                                'text-slate-400' => blank($detail['late']),
                            ])
                        >
                            {{ $detail['late'] ?? '—' }}
                        </dd>
                    </div>
                </dl>

                {{-- Keterangan: hanya tampil bila ada datanya (mis. alasan izin / cuti) --}}
                @if (filled($detail['note']))
                    <div class="mt-1 rounded-xl bg-slate-50 px-4 py-3">
                        <p class="text-xs text-slate-500">Keterangan</p>
                        <p class="mt-1 whitespace-pre-line break-words text-sm leading-relaxed text-slate-800">{{ $detail['note'] }}</p>
                    </div>
                @endif

                <p class="mt-3 text-[11px] leading-relaxed text-slate-400 sm:text-xs">
                    Kamu hanya dapat melihat catatan presensi.
                </p>

                <x-ui.button
                    type="button"
                    wire:click="closeDetail"
                    class="mt-5 w-full py-3"
                >
                    Tutup detail
                </x-ui.button>
            </div>
        </div>
    </div>
@endif