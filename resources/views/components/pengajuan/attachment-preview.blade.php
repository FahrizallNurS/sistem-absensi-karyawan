@props([
    'attachment' => null,
    'title' => 'Lampiran Bukti Izin',
    'previewTitle' => 'Preview Lampiran Izin',
    'emptyText' => 'Tidak ada lampiran',
])

@php
    $titleId = 'attachment-title-' . \Illuminate\Support\Str::slug($title);
@endphp

<section x-data aria-label="{{ $title }}">
    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
        {{ $title }}
    </h3>

    @if ($attachment)
        @php
            $documentUrl = filled($attachment['path'] ?? null)
                ? asset($attachment['path'])
                : null;

            $isImage = in_array(
                strtolower(pathinfo($attachment['name'], PATHINFO_EXTENSION)),
                ['jpg', 'jpeg', 'png'],
                true
            );
        @endphp

        {{-- Informasi Dokumen --}}
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-blue-100 bg-blue-50 p-4">
            <div class="flex min-w-0 items-center gap-3">
                <span @class([
                    'rounded-lg p-2',
                    'bg-blue-100 text-blue-600' => $isImage,
                    'bg-red-100 text-red-600' => ! $isImage,
                ])>
                    <x-ui.icon
                        :name="$isImage ? 'image' : 'file-text'"
                        class="h-5 w-5"
                    />
                </span>

                <div class="min-w-0">
                    <p class="break-all text-sm font-semibold text-slate-900">
                        {{ $attachment['name'] }}
                    </p>

                    <p class="text-xs text-slate-500">
                        {{ $attachment['size'] }}
                        · Dokumen simulasi
                    </p>
                </div>
            </div>

            @if ($documentUrl)
                <x-ui.button
                    variant="outline"
                    size="sm"
                    x-on:click="$refs.attachmentPreview.showModal()"
                >
                    <x-ui.icon name="eye" class="h-4 w-4" />
                    Lihat Dokumen
                </x-ui.button>
            @else
                <span class="text-xs text-slate-500">
                    Pratinjau tidak tersedia pada mode simulasi
                </span>
            @endif
        </div>

        {{-- Modal Preview --}}
        @if ($documentUrl)
            <x-ui.modal
                :open-on-mount="false"
                max-width="2xl"
                x-ref="attachmentPreview"
                aria-labelledby="{{ $titleId }}"
            >
                <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-4">
                    <div class="min-w-0">
                        <h2
                            id="{{ $titleId }}"
                            class="text-lg font-bold text-slate-900"
                        >
                            {{ $previewTitle }}
                        </h2>

                        <p class="mt-1 break-all text-xs text-slate-500">
                            {{ $attachment['name'] }}
                        </p>
                    </div>

                    <button
                        type="button"
                        x-on:click="$refs.attachmentPreview.close()"
                        aria-label="Tutup preview"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-xl text-slate-600 hover:bg-slate-100"
                    >
                        &times;
                    </button>
                </header>

                <div class="bg-slate-100 p-4">
                    @if ($isImage)
                        <img
                            src="{{ $documentUrl }}"
                            alt="Preview {{ $attachment['name'] }}"
                            loading="lazy"
                            class="mx-auto max-h-[60vh] w-auto max-w-full rounded-lg border border-slate-200 bg-white"
                        >
                    @else
                        <iframe
                            src="{{ $documentUrl }}"
                            title="Preview {{ $attachment['name'] }}"
                            loading="lazy"
                            class="h-[60vh] min-h-[280px] w-full rounded-lg border border-slate-200 bg-white"
                        ></iframe>
                    @endif
                </div>

                <footer class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 px-6 py-4">
                    <a
                        href="{{ $documentUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="text-xs font-medium text-blue-600 hover:underline"
                    >
                        Buka file di tab baru
                    </a>

                    <x-ui.button x-on:click="$refs.attachmentPreview.close()">
                        Tutup
                    </x-ui.button>
                </footer>
            </x-ui.modal>
        @endif

    @else
        <p class="rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-500">
            {{ $emptyText }}
        </p>
    @endif
</section>
