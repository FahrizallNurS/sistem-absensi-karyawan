@props([
    'detail' => null,
])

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
        aria-labelledby="detail-pengajuan-title"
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
                <h2 id="detail-pengajuan-title" class="text-lg font-bold tracking-tight text-slate-900">
                    Detail pengajuan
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

            {{-- Jenis & waktu diajukan --}}
            <div class="mt-4 flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                    <x-ui.icon name="file-text" class="h-5 w-5" />
                </span>

                <div>
                    <p class="text-xs text-slate-500">Pengajuan</p>
                    <p class="text-sm font-bold text-slate-900 sm:text-base">{{ $detail['type_label'] }}</p>
                </div>
            </div>

            <dl class="mt-4 divide-y divide-slate-100 text-sm">
                <div class="flex items-center justify-between gap-3 py-3">
                    <dt class="text-slate-500">Status</dt>
                    <dd><x-karyawan.riwayat.submission-status :status="$detail['status']" /></dd>
                </div>

                <div class="flex items-start justify-between gap-4 py-3">
                    <dt class="shrink-0 text-slate-500">Diajukan</dt>
                    <dd class="text-right font-medium text-slate-800">{{ $detail['submitted_label'] }}</dd>
                </div>

                @if (filled($detail['processed_label']))
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="shrink-0 text-slate-500">Diproses</dt>
                        <dd class="text-right font-medium text-slate-800">{{ $detail['processed_label'] }}</dd>
                    </div>
                @endif

                @foreach ($detail['fields'] as $field)
                    <div class="flex items-start justify-between gap-4 py-3">
                        <dt class="shrink-0 text-slate-500">{{ $field['label'] }}</dt>
                        <dd class="whitespace-pre-line break-words text-right font-medium text-slate-800">{{ $field['value'] }}</dd>
                    </div>
                @endforeach
            </dl>

            {{-- Alasan penolakan --}}
            @if ($detail['status'] === 'ditolak' && filled($detail['rejection_reason']))
                <div class="mt-1 rounded-xl border border-red-100 bg-red-50 px-4 py-3">
                    <p class="text-xs font-semibold text-red-700">Alasan penolakan</p>
                    <p class="mt-1 whitespace-pre-line break-words text-sm leading-relaxed text-red-900">{{ $detail['rejection_reason'] }}</p>
                </div>
            @endif

            {{-- Lampiran --}}
            @if (count($detail['attachments']) > 0)
                <div class="mt-3 space-y-2">
                    @foreach ($detail['attachments'] as $file)
                        <a
                            href="{{ $file['url'] }}"
                            target="_blank"
                            rel="noopener"
                            class="flex items-center gap-3 rounded-xl bg-slate-50 px-4 py-3 transition-colors hover:bg-slate-100"
                        >
                            <x-ui.icon name="file-text" class="h-4 w-4 shrink-0 text-blue-600" />

                            <span class="min-w-0 flex-1">
                                <span class="block text-xs text-slate-500">{{ $file['label'] }}</span>
                                <span class="block truncate text-sm font-medium text-slate-800">{{ $file['name'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif

            <p class="mt-3 text-[11px] leading-relaxed text-slate-400 sm:text-xs">
                Kamu hanya dapat melihat riwayat pengajuan.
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