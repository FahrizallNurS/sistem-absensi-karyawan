@props([
    'employee',
    'editing' => false,
    'replacementNames' => [],
])

@php
    $documents = [
        [
            'key' => 'pasfoto',
            'label' => 'Pasfoto',
            'color' => 'bg-blue-50 text-blue-600',
        ],
        [
            'key' => 'ktp',
            'label' => 'Foto KTP',
            'color' => 'bg-indigo-50 text-indigo-600',
        ],
        [
            'key' => 'kk',
            'label' => 'Kartu Keluarga (KK)',
            'color' => 'bg-orange-50 text-orange-600',
        ],
    ];
@endphp

<section
    x-data="{ preview: null }"
    aria-labelledby="documents-title"
    class="rounded-2xl border border-slate-200
           bg-white p-6 shadow-sm"
>
    <h2
        id="documents-title"
        class="border-b border-slate-100 pb-4
               text-base font-bold text-slate-900"
    >
        Dokumen Pendukung
    </h2>

    @if ($editing)
        <p
            wire:transition
            class="mt-3 text-xs text-amber-700"
        >
            Mode simulasi: hanya nama file yang dicatat.
            Jangan gunakan dokumen pribadi asli.
        </p>
    @endif

    <div class="mt-4 space-y-3">

        @foreach ($documents as $document)

            @php
                $key = $document['key'];

                $available = $employee['documents'][$key]
                    ?? false;

                $savedName = $employee['document_names'][$key]
                    ?? null;

                $newName = $replacementNames[$key]
                    ?? null;
            @endphp

            <div
                wire:key="document-{{ $key }}"
                class="flex items-center justify-between gap-4
                       rounded-xl border border-slate-100
                       bg-slate-50 px-4 py-3"
            >
                {{-- Informasi dokumen --}}
                <div class="flex min-w-0 items-center gap-3">

                    <div
                        class="flex h-11 w-11 shrink-0
                               items-center justify-center rounded-lg
                               {{ $document['color'] }}"
                    >
                        <x-ui.icon
                            name="file-text"
                            class="h-5 w-5"
                        />
                    </div>

                    <div class="min-w-0">

                        <p class="text-sm font-medium text-slate-800">
                            {{ $document['label'] }}
                        </p>

                        <p
                            @class([
                                'mt-1 text-xs',
                                'text-green-600' => $available,
                                'text-slate-400' => ! $available,
                            ])
                        >
                            {{ $available
                                ? '● Tersedia (Simulasi)'
                                : 'Tidak tersedia' }}
                        </p>

                        @if ($newName)
                            <p
                                class="mt-1 max-w-sm truncate
                                       text-xs text-blue-700"
                                title="{{ $newName }}"
                            >
                                Dipilih: {{ $newName }}
                            </p>

                        @elseif ($savedName)
                            <p
                                class="mt-1 max-w-sm truncate
                                       text-xs text-slate-500"
                                title="{{ $savedName }}"
                            >
                                Nama file simulasi: {{ $savedName }}
                            </p>
                        @endif

                    </div>
                </div>

                {{-- Aksi --}}
                <div class="flex shrink-0 items-center gap-2">

                    @if ($editing)

                        <div wire:transition>

                            <input
                                x-ref="file_{{ $key }}"
                                type="file"
                                accept=".jpg,.jpeg,.png,.pdf"
                                aria-label="Pilih pengganti {{ $document['label'] }}"
                                class="hidden"
                                x-on:change="
                                    $wire.set(
                                        'replacementNames.{{ $key }}',
                                        $event.target.files?.[0]?.name ?? ''
                                    )
                                "
                            />

                            <button
                                type="button"
                                x-on:click="$refs.file_{{ $key }}.click()"
                                class="rounded-lg bg-orange-500
                                       px-4 py-2 text-xs font-semibold
                                       text-white transition-colors
                                       hover:bg-orange-600"
                            >
                                Ganti
                            </button>
                        </div>

                    @endif

                    <button
                        type="button"
                        @disabled(! $available)
                        x-on:click="
                            preview = '{{ $key }}';
                            $refs.previewDialog.showModal();
                        "
                        class="rounded-lg border border-blue-100
                               bg-white px-4 py-2 text-xs
                               font-semibold text-blue-700
                               transition-colors hover:bg-blue-50
                               disabled:cursor-not-allowed
                               disabled:opacity-50"
                    >
                        Lihat
                    </button>

                </div>
            </div>

        @endforeach

    </div>

    {{-- Reuse modal preview existing --}}
    <x-karyawan.document-preview :employee="$employee" />

</section>
