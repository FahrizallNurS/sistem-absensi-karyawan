@props([
    'documents' => [],
    'selectedCount' => 0,
    'profilePhoto' => null,
    'ktpPhoto' => null,
    'kkPhoto' => null,
])

@php
    $documentTypes = [
        [
            'key' => 'pasfoto',
            'label' => 'Pasfoto Karyawan',
            'color' => 'bg-blue-100 text-blue-700',
            'hint' => 'Panduan ukuran foto 3×4',
            'model' => 'profilePhoto',
            'accept' => '.jpg,.jpeg,.png,image/jpeg,image/png',
            'formats' => 'JPG, JPEG, PNG',
            'maxSize' => '2 MB',
        ],
        [
            'key' => 'ktp',
            'label' => 'Kartu Tanda Penduduk (KTP)',
            'color' => 'bg-indigo-100 text-indigo-700',
            'hint' => 'Dokumen identitas',
            'model' => 'ktpPhoto',
            'accept' => '.jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf',
            'formats' => 'JPG, JPEG, PNG, PDF',
            'maxSize' => '5 MB',
        ],
        [
            'key' => 'kk',
            'label' => 'Kartu Keluarga (KK)',
            'color' => 'bg-orange-100 text-orange-700',
            'hint' => 'Dokumen keluarga',
            'model' => 'kkPhoto',
            'accept' => '.jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf',
            'formats' => 'JPG, JPEG, PNG, PDF',
            'maxSize' => '5 MB',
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
    aria-label="Dokumen Pendukung"
    class="rounded-3xl bg-white p-7 shadow-sm xl:p-8"
>
    {{-- Daftar dokumen --}}
    <div class="space-y-4">
        @foreach ($documentTypes as $document)
            @php
                $key = $document['key'];
                $required = \App\Support\Employees\RegistrationSchema::isDocumentRequired($key);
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
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex min-w-0 flex-1 items-center gap-4">
                        <div
                            class="flex h-20 w-16 shrink-0 flex-col items-center justify-center rounded-xl {{ $document['color'] }}"
                        >
                            <x-ui.icon name="file-text" class="h-6 w-6" />

                            @if ($key === 'pasfoto')
                                <span class="mt-1 text-[10px]">
                                    3×4
                                </span>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900">
                                {{ $document['label'] }}
                                <span
                                    @class([
                                        'text-xs font-normal',
                                        'text-red-600' => $required,
                                        'text-slate-500' => ! $required,
                                    ])
                                >
                                    {{ $required ? '(wajib)' : '(opsional)' }}
                                </span>
                            </p>

                            @if ($hasSelection)
                                <p
                                    class="mt-1 truncate text-xs text-slate-600"
                                    title="{{ $selected['name'] }}"
                                >
                                    {{ $selected['name'] }}
                                    · {{ $sizeLabel }}
                                </p>

                                <p class="mt-2 text-xs font-medium text-green-700">
                                    <span aria-hidden="true">●</span>
                                    Siap disimpan
                                </p>
                            @else
                                <p class="mt-1 text-xs text-slate-500">
                                    Belum ada file yang dipilih
                                </p>
                            @endif

                            <p class="mt-1 text-[11px] text-slate-400">
                                {{ $document['formats'] }}
                                (Maks. {{ $document['maxSize'] }})
                                · {{ $document['hint'] }}
                            </p>
                        </div>
                    </div>

                    {{-- Input upload --}}
                    <input
                        type="file"
                        x-ref="file_{{ $key }}"
                        accept="{{ $document['accept'] }}"
                        class="hidden"
                        aria-label="Pilih {{ $document['label'] }}"
                        wire:model="{{ $document['model'] }}"
                    />

                    {{-- Tombol aksi --}}
                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        @if ($hasSelection)
                            <button
                                type="button"
                                x-on:click="
                                    preview = '{{ $key }}';
                                    $refs.previewDialog.showModal();
                                "
                                class="rounded-full bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                            >
                                Lihat Dokumen
                            </button>
                        @endif

                        {{-- Dokumen opsional bisa dibatalkan --}}
                        @if ($hasSelection && ! $required)
                            <button
                                type="button"
                                wire:click="$set('{{ $document['model'] }}', null)"
                                class="rounded-full bg-white px-4 py-2 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50"
                            >
                                Hapus
                            </button>
                        @endif

                        <button
                            type="button"
                            x-on:click="$refs.file_{{ $key }}.click()"
                            class="rounded-full px-4 py-2 text-xs font-semibold transition-colors
                                {{ $hasSelection
                                    ? 'bg-white text-blue-700 hover:bg-blue-50'
                                    : 'bg-blue-700 text-white hover:bg-blue-800' }}"
                        >
                            {{ $hasSelection ? 'Ganti File' : 'Pilih File' }}
                        </button>
                    </div>
                </div>

                @error($document['model'])
                    <p class="mt-3 text-xs font-medium text-red-600">
                        {{ $message }}
                    </p>
                @enderror
            </div>
        @endforeach
    </div>

    {{-- Navigasi --}}
    <div class="mt-10 flex items-center justify-between gap-3">
        <x-ui.button
            variant="soft"
            wire:click="backToBiodata"
            wire:loading.attr="disabled"
            wire:target="backToBiodata,profilePhoto,ktpPhoto,kkPhoto"
            class="bg-blue-100 text-slate-800 hover:bg-blue-200"
        >
            <x-ui.icon name="chevron-left" class="h-5 w-5 stroke-[2.2]" />
            Kembali ke Biodata
        </x-ui.button>

        <x-ui.button
            variant="primary"
            wire:click="continueToAccount"
            wire:loading.attr="disabled"
            wire:target="continueToAccount,profilePhoto,ktpPhoto,kkPhoto"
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

    {{-- Modal preview --}}
    <dialog
        x-ref="previewDialog"
        x-on:close="preview = null"
        aria-labelledby="wizard-preview-title"
        class="m-auto w-[min(94vw,32rem)] overflow-hidden rounded-2xl border-0 bg-white p-0 shadow-2xl backdrop:bg-slate-950/60"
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
                class="flex min-h-44 flex-col items-center justify-center rounded-xl border-2 border-dashed border-blue-200 bg-blue-50 p-6 text-center"
            >
                {{-- Preview pasfoto --}}
                @if ($profilePhoto && ! $errors->has('profilePhoto'))
                    <img
                        x-show="preview === 'pasfoto'"
                        src="{{ $profilePhoto->temporaryUrl() }}"
                        alt="Pratinjau pasfoto"
                        class="max-h-64 rounded-lg object-contain"
                    />
                @endif

                {{-- Preview KTP --}}
                @if ($ktpPhoto && ! $errors->has('ktpPhoto'))
                    @if (in_array(strtolower($ktpPhoto->getClientOriginalExtension()), ['jpg', 'jpeg', 'png'], true))
                        <img
                            x-show="preview === 'ktp'"
                            src="{{ $ktpPhoto->temporaryUrl() }}"
                            alt="Pratinjau KTP"
                            class="max-h-64 rounded-lg object-contain"
                        />
                    @else
                        <div x-show="preview === 'ktp'" class="text-sm text-slate-600">
                            <x-ui.icon name="file-text" class="mx-auto mb-3 h-10 w-10 text-blue-600" />
                            <p class="font-semibold">Dokumen KTP PDF</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $ktpPhoto->getClientOriginalName() }}
                            </p>
                            <p class="mt-2 text-xs text-slate-500">
                                File PDF berhasil dipilih dan siap disimpan.
                            </p>
                        </div>
                    @endif
                @endif

                {{-- Preview KK --}}
                @if ($kkPhoto && ! $errors->has('kkPhoto'))
                    @if (in_array(strtolower($kkPhoto->getClientOriginalExtension()), ['jpg', 'jpeg', 'png'], true))
                        <img
                            x-show="preview === 'kk'"
                            src="{{ $kkPhoto->temporaryUrl() }}"
                            alt="Pratinjau KK"
                            class="max-h-64 rounded-lg object-contain"
                        />
                    @else
                        <div x-show="preview === 'kk'" class="text-sm text-slate-600">
                            <x-ui.icon name="file-text" class="mx-auto mb-3 h-10 w-10 text-blue-600" />
                            <p class="font-semibold">Dokumen KK PDF</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $kkPhoto->getClientOriginalName() }}
                            </p>
                            <p class="mt-2 text-xs text-slate-500">
                                File PDF berhasil dipilih dan siap disimpan.
                            </p>
                        </div>
                    @endif
                @endif
            </div>
        </div>

        <div class="flex justify-end border-t border-slate-100 p-4">
            <x-ui.button x-on:click="$refs.previewDialog.close()">
                Tutup
            </x-ui.button>
        </div>
    </dialog>
</section>