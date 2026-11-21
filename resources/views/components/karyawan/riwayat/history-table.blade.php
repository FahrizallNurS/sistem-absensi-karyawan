@props([
    'records',
    'periodLabel',
    'sortOptions',
    'hasActiveFilters' => false,
])

@php
    $headerCell = 'whitespace-nowrap px-4 py-3 sm:px-6 sm:py-3.5';
    $bodyCell = 'px-4 py-3.5 sm:px-6 sm:py-4';

    $timeFields = [
        'check_in' => 'Jam Masuk',
        'check_out' => 'Jam Keluar',
    ];
@endphp

<x-ui.table-card
    title="Riwayat presensi"
    :description="$periodLabel.' · Catatan presensi berdasarkan filter terpilih'"
    :records="$records"
    wire:loading.class="opacity-60"
    wire:target="applyFilters,clearFilters,sort,previousPage,nextPage,setPage"
>
    <x-slot:badge>
        <div class="flex shrink-0 flex-col items-end gap-2 sm:flex-row sm:items-center sm:gap-3">
            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                {{ $records->total() }} data
            </span>

            {{-- Urutan tanggal; berlaku langsung --}}
            <label class="flex items-center gap-2 text-xs text-slate-500">
                <span>Urutkan</span>

                <span class="relative">
                    <select
                        wire:model.live="sort"
                        class="h-9 cursor-pointer appearance-none rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-xs font-medium text-slate-700 outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                    >
                        @foreach ($sortOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    <x-ui.icon
                        name="chevron-down"
                        class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"
                    />
                </span>
            </label>
        </div>
    </x-slot:badge>

    {{--
        Tabel yang bisa digeser ke samping.

        Penanda geser dibuat sendiri (bukan scrollbar browser) karena browser HP
        menyembunyikan scrollbar. Terdiri dari:
        1. batang geser di bawah tabel (bisa diseret / diklik),
        2. efek pudar di tepi kiri / kanan,
        3. seret dengan mouse langsung pada isi tabel (di layar sentuh, geser
           dengan jari sudah bawaan browser).
        Semuanya otomatis hilang bila tabel muat di layar.
    --}}
    <div
        x-data="{
            canScroll: false,
            canScrollLeft: false,
            canScrollRight: false,
            thumbWidth: 100,
            thumbLeft: 0,

            observer: null,

            pending: false,
            dragging: false,
            didDrag: false,
            startX: 0,
            startScroll: 0,

            draggingThumb: false,
            thumbStartX: 0,
            thumbStartScroll: 0,

            update() {
                const el = this.$refs.scroller;
                const max = el.scrollWidth - el.clientWidth;

                this.canScroll = max > 4;
                this.canScrollLeft = el.scrollLeft > 4;
                this.canScrollRight = el.scrollLeft < max - 4;

                if (! this.canScroll) {
                    this.thumbWidth = 100;
                    this.thumbLeft = 0;

                    return;
                }

                this.thumbWidth = Math.max((el.clientWidth / el.scrollWidth) * 100, 15);
                this.thumbLeft = (el.scrollLeft / max) * (100 - this.thumbWidth);
            },

            init() {
                this.update();

                this.observer = new ResizeObserver(() => this.update());
                this.observer.observe(this.$refs.scroller);
                this.observer.observe(this.$refs.table);
            },

            destroy() {
                this.observer?.disconnect();
            },

            {{-- Seret isi tabel dengan mouse --}}
            startDrag(e) {
                if (e.pointerType !== 'mouse' || e.button !== 0 || ! this.canScroll) {
                    return;
                }

                this.pending = true;
                this.didDrag = false;
                this.startX = e.clientX;
                this.startScroll = this.$refs.scroller.scrollLeft;
            },

            moveDrag(e) {
                if (! this.pending) {
                    return;
                }

                const dx = e.clientX - this.startX;

                if (! this.dragging && Math.abs(dx) > 5) {
                    this.dragging = true;
                    this.didDrag = true;
                    this.$refs.scroller.setPointerCapture(e.pointerId);
                    window.getSelection()?.removeAllRanges();
                }

                if (this.dragging) {
                    this.$refs.scroller.scrollLeft = this.startScroll - dx;
                }
            },

            endDrag(e) {
                this.pending = false;

                if (this.dragging) {
                    this.dragging = false;

                    if (this.$refs.scroller.hasPointerCapture(e.pointerId)) {
                        this.$refs.scroller.releasePointerCapture(e.pointerId);
                    }
                }
            },

            {{-- Setelah menyeret, klik pada tombol di baris dibatalkan --}}
            blockClick(e) {
                if (this.didDrag) {
                    e.preventDefault();
                    e.stopPropagation();
                    this.didDrag = false;
                }
            },

            {{-- Batang geser: klik pada jalur --}}
            jumpTo(e) {
                const el = this.$refs.scroller;
                const rect = this.$refs.track.getBoundingClientRect();
                const thumbPx = rect.width * (this.thumbWidth / 100);
                const ratio = (e.clientX - rect.left - thumbPx / 2) / (rect.width - thumbPx);

                el.scrollLeft = Math.min(1, Math.max(0, ratio)) * (el.scrollWidth - el.clientWidth);
            },

            {{-- Batang geser: seret batangnya --}}
            startThumb(e) {
                e.preventDefault();

                this.draggingThumb = true;
                this.thumbStartX = e.clientX;
                this.thumbStartScroll = this.$refs.scroller.scrollLeft;
                e.currentTarget.setPointerCapture(e.pointerId);
            },

            moveThumb(e) {
                if (! this.draggingThumb) {
                    return;
                }

                const el = this.$refs.scroller;
                const trackPx = this.$refs.track.clientWidth;
                const thumbPx = trackPx * (this.thumbWidth / 100);
                const max = el.scrollWidth - el.clientWidth;

                el.scrollLeft = this.thumbStartScroll
                    + (e.clientX - this.thumbStartX) * (max / (trackPx - thumbPx));
            },

            endThumb() {
                this.draggingThumb = false;
            },
        }"
        class="mt-4 sm:mt-5"
    >
        <div class="relative">
            <div
                x-ref="scroller"
                x-on:scroll.passive="update()"
                x-on:pointerdown="startDrag($event)"
                x-on:pointermove="moveDrag($event)"
                x-on:pointerup="endDrag($event)"
                x-on:pointercancel="endDrag($event)"
                x-on:click.capture="blockClick($event)"
                x-bind:class="dragging ? 'cursor-grabbing select-none' : (canScroll ? 'cursor-grab' : '')"
                tabindex="0"
                role="region"
                aria-label="Tabel riwayat presensi, dapat digeser ke samping"
                class="overflow-x-auto rounded-xl border border-slate-200 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >
                <table x-ref="table" class="w-full min-w-[960px] border-collapse text-left">
                    <thead class="bg-slate-50">
                        <tr class="text-xs font-semibold text-slate-500">
                            <th scope="col" class="{{ $headerCell }}">No.</th>
                            <th scope="col" class="{{ $headerCell }}">Tanggal</th>
                            <th scope="col" class="{{ $headerCell }}">Hari</th>

                            @foreach ($timeFields as $label)
                                <th scope="col" class="{{ $headerCell }}">{{ $label }}</th>
                            @endforeach

                            <th scope="col" class="{{ $headerCell }}">Keterlambatan</th>
                            <th scope="col" class="{{ $headerCell }}">Status</th>
                            <th scope="col" class="{{ $headerCell }} text-right">Aksi</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                        @forelse ($records as $row)
                            <tr
                                wire:key="riwayat-{{ $row['date_iso'] }}"
                                class="transition-colors hover:bg-slate-50/70"
                            >
                                {{-- No. berlanjut antarhalaman --}}
                                <td class="{{ $bodyCell }} tabular-nums text-slate-400">
                                    {{ str_pad((string) ($records->firstItem() + $loop->index), 2, '0', STR_PAD_LEFT) }}
                                </td>

                                <td class="{{ $bodyCell }} whitespace-nowrap font-medium text-slate-800">
                                    {{ $row['date'] }}
                                </td>

                                <td class="{{ $bodyCell }} whitespace-nowrap text-slate-600">
                                    {{ $row['day'] }}
                                </td>

                                {{-- Jam masuk & keluar beserta sumbernya; jam masuk oranye bila terlambat --}}
                                @foreach ($timeFields as $field => $label)
                                    <td class="{{ $bodyCell }}">
                                        <span
                                            @class([
                                                'whitespace-nowrap tabular-nums',
                                                'font-semibold text-amber-600' => $field === 'check_in' && filled($row['late']),
                                                'font-semibold text-slate-800' => filled($row[$field]) && ! ($field === 'check_in' && filled($row['late'])),
                                                'text-slate-400' => blank($row[$field]),
                                            ])
                                        >
                                            {{ $row[$field] ?? '—' }}
                                        </span>

                                        <x-presensi.source-label
                                            :source="filled($row[$field]) ? $row[$field.'_source'] : null"
                                        />
                                    </td>
                                @endforeach

                                <td class="{{ $bodyCell }}">
                                    <span
                                        @class([
                                            'whitespace-nowrap tabular-nums',
                                            'font-semibold text-amber-600' => filled($row['late']),
                                            'text-slate-400' => blank($row['late']),
                                        ])
                                    >
                                        {{ $row['late'] ?? '—' }}
                                    </span>
                                </td>

                                <td class="{{ $bodyCell }}">
                                    <x-presensi.status-badge :status="$row['status']" />
                                </td>

                                <td class="{{ $bodyCell }} text-right">
                                    <button
                                        type="button"
                                        wire:click="openDetail('{{ $row['date_iso'] }}')"
                                        class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs font-semibold text-blue-600 transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                    >
                                        <x-ui.icon name="eye" class="h-4 w-4" />
                                        Lihat detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-14 text-center">
                                    <span class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                        <x-ui.icon name="file-text" class="h-5 w-5" />
                                    </span>

                                    <p class="mt-3 text-sm font-semibold text-slate-700">
                                        {{ $hasActiveFilters ? 'Tidak ada data yang sesuai' : 'Belum ada catatan presensi' }}
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $hasActiveFilters
                                            ? 'Ubah atau reset filter status untuk melihat catatan lainnya.'
                                            : 'Catatan presensimu pada '.$periodLabel.' akan muncul di sini.' }}
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Efek pudar tepi kanan: masih ada kolom di sebelah kanan --}}
            <div
                x-show="canScrollRight"
                x-transition.opacity
                aria-hidden="true"
                class="pointer-events-none absolute"
                style="top:1px;bottom:1px;right:1px;width:48px;border-radius:0 11px 11px 0;background:linear-gradient(to left,#fff,rgba(255,255,255,0));"
            ></div>

            {{-- Efek pudar tepi kiri: sudah ada kolom yang tergeser ke kiri --}}
            <div
                x-show="canScrollLeft"
                x-transition.opacity
                aria-hidden="true"
                class="pointer-events-none absolute"
                style="top:1px;bottom:1px;left:1px;width:48px;border-radius:11px 0 0 11px;background:linear-gradient(to right,#fff,rgba(255,255,255,0));"
            ></div>
        </div>

        {{-- Batang geser buatan: tampil hanya bila tabel bisa digeser --}}
        <div x-show="canScroll" aria-hidden="true" class="mt-3 px-1">
            <div
                x-ref="track"
                x-on:pointerdown.self="jumpTo($event)"
                class="relative cursor-pointer rounded-full bg-slate-200"
                style="height:10px;"
            >
                <div
                    x-on:pointerdown="startThumb($event)"
                    x-on:pointermove="moveThumb($event)"
                    x-on:pointerup="endThumb()"
                    x-on:pointercancel="endThumb()"
                    class="absolute top-0 cursor-grab rounded-full bg-slate-500 active:cursor-grabbing"
                    x-bind:style="`height:100%;width:${thumbWidth}%;left:${thumbLeft}%;touch-action:none;`"
                ></div>
            </div>
        </div>
    </div>
</x-ui.table-card>