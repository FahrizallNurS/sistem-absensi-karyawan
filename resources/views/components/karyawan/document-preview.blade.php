@props(['employee'])

<dialog
    x-ref="previewDialog"
    x-on:close="preview = null"
    x-on:click.self="$el.close()"
    aria-labelledby="preview-title"
    class="m-auto w-[min(94vw,44rem)] max-h-[85vh]
           overflow-hidden rounded-2xl border-0
           bg-white p-0 shadow-2xl
           backdrop:bg-slate-950/60"
>
    {{-- Header --}}
    <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
        <div>
            <h2
                id="preview-title"
                class="text-lg font-bold text-slate-900"
                x-text="{
                    pasfoto: 'Preview Pasfoto',
                    ktp: 'Preview Foto KTP',
                    kk: 'Preview Kartu Keluarga'
                }[preview] || 'Preview Dokumen'"
            ></h2>

            <p class="mt-1 text-xs text-slate-500">
                Dokumen resmi karyawan yang terdaftar.
            </p>
        </div>

        <button
            type="button"
            x-on:click="$refs.previewDialog.close()"
            aria-label="Tutup preview"
            class="flex h-9 w-9 items-center justify-center rounded-lg text-xl text-slate-600 hover:bg-slate-100"
        >
            &times;
        </button>
    </div>

    {{-- Preview Content --}}
    <div class="max-h-[65vh] overflow-y-auto bg-slate-100 p-6">

        {{-- Pasfoto --}}
        <div x-show="preview === 'pasfoto'" x-cloak class="mx-auto max-w-xs">
            @if (!empty($employee['document_paths']['pasfoto']))
                <div class="overflow-hidden rounded-xl border-4 border-white bg-white shadow-md">
                    <img
                        src="{{ asset('storage/' . $employee['document_paths']['pasfoto']) }}"
                        alt="Pasfoto {{ $employee['name'] }}"
                        class="w-full h-auto object-cover"
                    />
                </div>
            @else
                <div class="flex aspect-[3/4] flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-white p-6 text-center">
                    <p class="text-sm font-semibold text-slate-500">Pasfoto tidak tersedia</p>
                </div>
            @endif
        </div>

        {{-- KTP --}}
        <div x-show="preview === 'ktp'" x-cloak class="mx-auto max-w-xl">
            @if (!empty($employee['document_paths']['ktp']))
                <div class="overflow-hidden rounded-xl border-4 border-white bg-white shadow-md">
                    <img
                        src="{{ asset('storage/' . $employee['document_paths']['ktp']) }}"
                        alt="KTP {{ $employee['name'] }}"
                        class="w-full h-auto object-cover"
                    />
                </div>
            @else
                <div class="flex min-h-48 flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-white p-6 text-center">
                    <p class="text-sm font-semibold text-slate-500">Foto KTP tidak tersedia</p>
                </div>
            @endif
        </div>

        {{-- Kartu Keluarga --}}
        <div x-show="preview === 'kk'" x-cloak class="mx-auto max-w-xl">
            @if (!empty($employee['document_paths']['kk']))
                <div class="overflow-hidden rounded-xl border-4 border-white bg-white shadow-md">
                    <img
                        src="{{ asset('storage/' . $employee['document_paths']['kk']) }}"
                        alt="KK {{ $employee['name'] }}"
                        class="w-full h-auto object-cover"
                    />
                </div>
            @else
                <div class="flex min-h-48 flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-white p-6 text-center">
                    <p class="text-sm font-semibold text-slate-500">Kartu Keluarga tidak tersedia</p>
                </div>
            @endif
        </div>

    </div>

    {{-- Footer --}}
    <div class="flex items-center justify-end border-t border-slate-200 px-6 py-4">
        <x-ui.button x-on:click="$refs.previewDialog.close()">
            Tutup
        </x-ui.button>
    </div>
</dialog>
