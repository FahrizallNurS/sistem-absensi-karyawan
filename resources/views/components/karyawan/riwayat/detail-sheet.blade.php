@props([
    'detail' => null,
])

@php
    $timeFields = [
        'check_in' => ['label' => 'Jam masuk', 'icon' => 'log-in'],
        'check_out' => ['label' => 'Jam keluar', 'icon' => 'log-out'],
    ];
@endphp

{{-- Bottom sheet di mobile, modal di tengah layar mulai breakpoint sm. --}}
@if ($detail)
    <div
        x-data="{
            init() { document.body.classList.add('overflow-hidden') },
            destroy() { document.body.classList.remove('overflow-hidden') },
        }"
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

        <div class="relative z-10 flex max-h-[92dvh] w-full max-w-[460px] flex-col overflow-y-auto rounded-t-3xl bg-white px-5 pt-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-2xl sm:rounded-3xl sm:p-6">
            <div class="mx-auto mb-4 h-1 w-10 shrink-0 rounded-full bg-slate-200 sm:hidden" aria-hidden="true"></div>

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
@endif