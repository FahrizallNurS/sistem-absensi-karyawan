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
    <div class="flex items-center justify-between
                border-b border-slate-200 px-6 py-4">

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
                Dokumen dummy untuk pengujian frontend.
            </p>
        </div>

        <button
            type="button"
            x-on:click="$refs.previewDialog.close()"
            aria-label="Tutup preview"
            class="flex h-9 w-9 items-center justify-center
                   rounded-lg text-xl text-slate-600
                   hover:bg-slate-100"
        >
            &times;
        </button>
    </div>

    {{-- Preview Content --}}
    <div class="max-h-[65vh] overflow-y-auto bg-slate-100 p-6">

        {{-- Pasfoto --}}
        <div
            x-show="preview === 'pasfoto'"
            x-cloak
            class="mx-auto max-w-xs"
        >
            <div
                class="flex aspect-[3/4] flex-col
                       items-center justify-center
                       rounded-xl border-4 border-white
                       bg-blue-100 shadow-sm"
            >
                <svg
                    viewBox="0 0 120 140"
                    fill="currentColor"
                    class="h-40 w-40 text-blue-400"
                    aria-hidden="true"
                >
                    <circle cx="60" cy="43" r="26" />
                    <path d="M13 133c0-31 21-49 47-49s47 18 47 49z" />
                </svg>

                <p class="mt-5 text-sm font-bold text-blue-800">
                    PASFOTO DUMMY
                </p>

                <p class="mt-1 text-xs text-blue-700">
                    Bukan foto karyawan asli
                </p>
            </div>
        </div>

        {{-- KTP --}}
        <div
            x-show="preview === 'ktp'"
            x-cloak
            class="mx-auto max-w-xl rounded-2xl
                   border-2 border-dashed
                   border-indigo-300 bg-indigo-50 p-7"
        >
            <p
                class="text-center text-sm font-bold
                       tracking-widest text-indigo-900"
            >
                DOKUMEN IDENTITAS SIMULASI
            </p>

            <p class="mt-2 text-center text-xs text-indigo-600">
                BUKAN KTP RESMI
            </p>

            <div class="mt-7 flex items-start gap-5">

                <div
                    class="flex h-28 w-24 shrink-0
                           items-center justify-center
                           rounded-lg bg-indigo-100
                           text-4xl font-bold text-indigo-500"
                >
                    {{ mb_strtoupper(mb_substr($employee['name'], 0, 1)) }}
                </div>

                <div class="min-w-0 space-y-3 text-sm">

                    <p class="font-semibold text-slate-800">
                        {{ $employee['name'] }}
                    </p>

                    <p class="text-slate-600">
                        {{ $employee['gender'] }}
                    </p>

                    <p class="text-xs text-slate-500">
                        Data simulasi tanpa NIK atau nomor identitas asli.
                    </p>
                </div>
            </div>
        </div>

        {{-- Kartu Keluarga --}}
        <div
            x-show="preview === 'kk'"
            x-cloak
            class="mx-auto max-w-xl rounded-2xl
                   border-2 border-dashed
                   border-orange-300 bg-orange-50 p-7"
        >
            <p
                class="text-center text-sm font-bold
                       tracking-widest text-orange-900"
            >
                KARTU KELUARGA - SIMULASI
            </p>

            <p class="mt-2 text-center text-xs text-orange-700">
                BUKAN DOKUMEN RESMI
            </p>

            <div
                class="mt-7 rounded-lg border
                       border-orange-200 bg-white p-4"
            >
                <p class="text-xs text-slate-500">
                    Contoh Nama Anggota
                </p>

                <p class="mt-2 font-semibold text-slate-800">
                    {{ $employee['name'] }}
                </p>

                <p
                    class="mt-4 border-t border-slate-200
                           pt-3 text-xs leading-6 text-slate-500"
                >
                    Dokumen ini hanya placeholder frontend.
                    Tidak memuat NIK, nomor KK, atau
                    informasi keluarga asli.
                </p>
            </div>
        </div>

    </div>

    {{-- Footer --}}
    <div
        class="flex items-center justify-between gap-4
               border-t border-slate-200 px-6 py-4"
    >
        <p class="text-xs text-slate-500">
            Mode pengujian frontend
        </p>

        <x-ui.button
            x-on:click="$refs.previewDialog.close()"
        >
            Tutup
        </x-ui.button>
    </div>
</dialog>
