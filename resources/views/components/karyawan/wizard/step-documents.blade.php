@props([
    'documents' => [],
    'selectedCount' => 0,
    'profilePhoto' => null,
])

@php
    $documentTypes = [
        [
            'key' => 'pasfoto',
            'label' => 'Pasfoto Karyawan',
            'color' => 'bg-blue-100 text-blue-700',
            'hint' => 'Panduan ukuran foto 3×4',
        ],
        [
            'key' => 'ktp',
            'label' => 'Kartu Tanda Penduduk (KTP)',
            'color' => 'bg-indigo-100 text-indigo-700',
            'hint' => 'Dokumen identitas simulasi',
        ],
        [
            'key' => 'kk',
            'label' => 'Kartu Keluarga (KK)',
            'color' => 'bg-orange-100 text-orange-700',
            'hint' => 'Dokumen keluarga simulasi',
        ],
    ];
@endphp

<section
    x-data="{
        preview: null,
        labels: {
            pasfoto: 'Pasfoto Karyawan',
            ktp: 'Kartu Tanda Penduduk (KTP)',
            kk: 'Kartu Keluarga (KK)'
        }
    }"
    aria-labelledby="wizard-documents-title"
    class="rounded-3xl bg-white p-7 shadow-sm xl:p-8"
>
    {{-- Header --}}
    <div class="mb-7 flex flex-wrap items-start justify-between gap-4">

        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2
                    id="wizard-documents-title"
                    class="text-xl font-bold text-slate-900"
                >
                    Dokumen Pendukung
                </h2>

                <span
                    class="rounded-md bg-blue-50 px-2 py-1
                           text-[11px] font-medium text-blue-600"
                >
                    Opsional
                </span>
            </div>

            <p class="mt-2 text-sm text-slate-500">
                Pasfoto dapat disimpan. KTP dan KK tetap tampil sebagai simulasi opsional.
            </p>
        </div>

        <span
            class="rounded-lg bg-blue-50 px-3 py-2
                   text-xs font-medium text-blue-700"
        >
            {{ $selectedCount }}/3 Dokumen Dipilih
        </span>
    </div>

    {{-- Keterangan simulasi --}}
    <p class="mb-5 text-xs leading-5 text-amber-700">
        Pasfoto disimpan secara privat saat akun berhasil dibuat. KTP dan KK hanya
        mencatat nama file sementara dalam draft. Jangan pilih dokumen pribadi asli.
    </p>

    {{-- Daftar dokumen --}}
    <div class="space-y-4">

        @foreach ($documentTypes as $document)
            @php
                $key = $document['key'];
                $selected = $documents[$key] ?? null;
                $hasSelection = is_array($selected);

                $sizeLabel = $hasSelection
                    ? number_format(
                        ($selected['size_bytes'] ?? 0) / 1024,
                        0,
                        ',',
                        '.'
                    ) . ' KB'
                    : null;
            @endphp

            <div
                wire:key="wizard-document-{{ $key }}"
                class="rounded-2xl bg-[#EEF3FF] p-5"
            >
                <div
                    class="flex flex-wrap items-center
                           justify-between gap-4"
                >
                    <div class="flex min-w-0 flex-1 items-center gap-4">

                        {{-- Thumbnail placeholder --}}
                        <div
                            class="flex h-20 w-16 shrink-0
                                   flex-col items-center
                                   justify-center rounded-xl
                                   {{ $document['color'] }}"
                        >
                            <x-ui.icon
                                name="file-text"
                                class="h-6 w-6"
                            />

                            @if ($key === 'pasfoto')
                                <span class="mt-1 text-[10px]">
                                    3×4
                                </span>
                            @endif
                        </div>

                        {{-- Informasi dokumen --}}
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900">
                                {{ $document['label'] }}
                                <span class="text-xs font-normal text-slate-500">(opsional)</span>
                            </p>

                            @if ($hasSelection)
                                <p
                                    class="mt-1 truncate text-xs
                                           text-slate-600"
                                    title="{{ $selected['name'] }}"
                                >
                                    {{ $selected['name'] }}
                                    · {{ $sizeLabel }}
                                </p>

                                <p
                                    class="mt-2 text-xs font-medium
                                           text-green-700"
                                >
                                    <span aria-hidden="true">●</span>
                                    {{ $key === 'pasfoto' ? 'Siap disimpan' : 'Dipilih (simulasi)' }}
                                </p>
                            @else
                                <p class="mt-1 text-xs text-slate-500">
                                    Belum ada file yang dipilih
                                </p>
                            @endif

                            <p class="mt-1 text-[11px] text-slate-400">
                                JPG, PNG (Maks. 2 MB)
                                · {{ $document['hint'] }}
                            </p>
                        </div>
                    </div>

                    {{-- Pasfoto: upload nyata. KTP/KK: hanya metadata simulasi. --}}
                    <input
                        type="file"
                        x-ref="file_{{ $key }}"
                        accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                        class="hidden"
                        aria-label="Pilih {{ $document['label'] }}"
                        @if ($key === 'pasfoto')
                            wire:model="profilePhoto"
                        @else
                            x-on:change="
                                const file = $event.target.files?.[0];
                                if (file) {
                                    $wire.selectDocument('{{ $key }}', file.name, file.size);
                                }
                                $event.target.value = '';
                            "
                        @endif
                    />

                    {{-- Tombol Aksi --}}
                    <div class="flex shrink-0 flex-wrap items-center gap-2">

                        @if ($hasSelection)
                            <button
                                type="button"
                                x-on:click="
                                    preview = '{{ $key }}';
                                    $refs.previewDialog.showModal();
                                "
                                class="rounded-full bg-white
                                       px-4 py-2 text-xs
                                       font-semibold text-slate-700
                                       transition-colors hover:bg-slate-50"
                            >
                                Lihat Dokumen
                            </button>
                        @endif

                        <button
                            type="button"
                            x-on:click="$refs.file_{{ $key }}.click()"
                            class="rounded-full px-4 py-2 text-xs
                                   font-semibold transition-colors
                                   {{ $hasSelection
                                       ? 'bg-white text-blue-700 hover:bg-blue-50'
                                       : 'bg-blue-700 text-white hover:bg-blue-800' }}"
                        >
                            {{ $hasSelection ? 'Ganti File' : 'Pilih File' }}
                        </button>
                    </div>
                </div>

                @error('documents.' . $key)
                    <p class="mt-3 text-xs font-medium text-red-600">
                        {{ $message }}
                    </p>
                @enderror
                @if ($key === 'pasfoto')
                    @error('profilePhoto')
                        <p class="mt-3 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                @endif
            </div>
        @endforeach
    </div>

    {{-- Navigasi --}}
    <div class="mt-10 flex items-center justify-between gap-3">

        <x-ui.button
            variant="soft"
            wire:click="backToBiodata"
            class="bg-blue-100 text-slate-800 hover:bg-blue-200"
        >
            <x-ui.icon
                name="chevron-left"
                class="h-5 w-5 stroke-[2.2]"
            />

            Kembali ke Biodata
        </x-ui.button>

        <x-ui.button
            variant="primary"
            wire:click="continueToAccount"
            wire:loading.attr="disabled"
            wire:target="continueToAccount,profilePhoto"
        >
            Lanjut

            <svg
                class="h-5 w-5"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.2"
                stroke-linecap="round"
                stroke-linejoin="round"
                aria-hidden="true"
            >
                <path d="m9 18 6-6-6-6" />
            </svg>
        </x-ui.button>
    </div>

    {{-- Modal preview simulasi --}}
    <dialog
        x-ref="previewDialog"
        x-on:close="preview = null"
        aria-labelledby="wizard-preview-title"
        class="m-auto w-[min(94vw,32rem)]
               overflow-hidden rounded-2xl
               border-0 bg-white p-0 shadow-2xl
               backdrop:bg-slate-950/60"
    >
        <div class="border-b border-slate-100 px-6 py-4">
            <h3
                id="wizard-preview-title"
                class="text-lg font-bold text-slate-900"
                x-text="labels[preview] || 'Dokumen'"
            ></h3>
        </div>

        <div class="p-6">
            <div
                class="flex min-h-44 flex-col items-center
                       justify-center rounded-xl
                       border-2 border-dashed
                       border-blue-200 bg-blue-50 p-6 text-center"
            >
                <x-ui.icon
                    name="file-text"
                    class="h-10 w-10 text-blue-600"
                />

                @if ($profilePhoto && ! $errors->has('profilePhoto'))
                    <img x-show="preview === 'pasfoto'" src="{{ $profilePhoto->temporaryUrl() }}"
                        alt="Pratinjau pasfoto" class="max-h-64 rounded-lg object-contain" />
                @endif
                <div x-show="preview !== 'pasfoto'" class="mt-4 text-center">
                    <p class="text-sm font-semibold text-slate-800">Preview Simulasi</p>
                    <p class="mt-2 max-w-xs text-xs leading-5 text-slate-600">
                        Hanya nama file KTP/KK yang tercatat sementara pada draft.
                        Berkas asli tidak disimpan di server.
                    </p>
                </div>
            </div>
        </div>

        <div class="flex justify-end border-t border-slate-100 p-4">
            <x-ui.button
                x-on:click="$refs.previewDialog.close()"
            >
                Tutup
            </x-ui.button>
        </div>
    </dialog>
</section>
