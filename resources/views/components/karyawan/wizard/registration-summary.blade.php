@props(['summary'])

<div class="space-y-5">
    <section
        aria-labelledby="review-title"
        class="rounded-3xl bg-white p-6 shadow-sm xl:p-8"
    >
        <div class="mb-6 flex flex-wrap items-start justify-between gap-3 border-b border-blue-100 pb-5">
            <div>
                <h2 id="review-title" class="text-xl font-bold text-slate-900">
                    Review Pendaftaran
                </h2>

                <p class="mt-2 text-sm text-slate-500">
                    Pastikan semua data benar sebelum membuat akun.
                </p>
            </div>

            <span class="rounded-full bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700">
                Belum Difinalisasi
            </span>
        </div>

        <div class="mb-7">
            <x-karyawan.wizard.identity-card :summary="$summary" />
        </div>

        {{-- Biodata --}}
        <div class="mb-6">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h3 class="text-sm font-bold text-slate-900">
                    1. Biodata Karyawan
                </h3>

                <button
                    type="button"
                    wire:click="editRegistrationStep(1)"
                    wire:loading.attr="disabled"
                    wire:target="editRegistrationStep"
                    class="text-xs font-semibold text-blue-700 hover:underline disabled:opacity-50"
                >
                    Ubah
                </button>
            </div>

            <dl class="grid gap-x-5 gap-y-4 rounded-2xl bg-[#F5F7FC] p-5 sm:grid-cols-2">
                @foreach ($summary['biodata'] as $field)
                    <div class="min-w-0">
                        <dt class="text-xs text-slate-500">
                            {{ $field['label'] }}
                        </dt>

                        <dd class="mt-1 break-words text-sm font-medium text-slate-800">
                            {{ $field['value'] }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- Dokumen --}}
        <div class="mb-6">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h3 class="text-sm font-bold text-slate-900">
                    2. Dokumen Pendukung
                </h3>

                <button
                    type="button"
                    wire:click="editRegistrationStep(2)"
                    wire:loading.attr="disabled"
                    wire:target="editRegistrationStep"
                    class="text-xs font-semibold text-blue-700 hover:underline disabled:opacity-50"
                >
                    Ubah
                </button>
            </div>

            <div class="space-y-2 rounded-2xl bg-[#F5F7FC] p-4">
                @foreach ($summary['documents'] as $document)
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white px-4 py-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-700">
                                {{ $document['label'] }}
                            </p>

                            <p class="mt-1 break-all text-xs text-slate-500">
                                {{ $document['filename'] }}
                            </p>
                        </div>

                        <span
                            @class([
                                'shrink-0 rounded-full px-2.5 py-1 text-[11px] font-medium',
                                'bg-emerald-50 text-emerald-700' => $document['ready_to_save'],
                                'bg-red-50 text-red-600' => ! $document['ready_to_save'] && $document['required'],
                                'bg-slate-100 text-slate-500' => ! $document['ready_to_save'] && ! $document['required'],
                            ])
                        >
                            {{ $document['ready_to_save']
                                ? 'Akan disimpan'
                                : ($document['required'] ? 'Belum dipilih' : 'Tidak diunggah') }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Akun --}}
        <div>
            <div class="mb-3 flex items-center justify-between gap-3">
                <h3 class="text-sm font-bold text-slate-900">
                    3. Akun & Fingerprint
                </h3>

                <button
                    type="button"
                    wire:click="editRegistrationStep(3)"
                    wire:loading.attr="disabled"
                    wire:target="editRegistrationStep"
                    class="text-xs font-semibold text-blue-700 hover:underline disabled:opacity-50"
                >
                    Ubah
                </button>
            </div>

            <div class="rounded-2xl bg-[#EEF3FF] p-5">
                <p class="text-xs text-slate-500">
                    Password
                </p>

                <p class="mt-1 text-sm font-medium text-slate-800">
                    Sudah diisi (tidak ditampilkan)
                </p>

                <p class="mt-2 text-xs text-slate-500">
                    Email dan ID-Slot terlihat pada kartu ringkasan di atas.
                </p>
            </div>
        </div>
    </section>

    {{-- Konfirmasi --}}
    <section class="rounded-2xl border border-blue-100 bg-blue-50 p-5">
        <h3 class="text-sm font-bold text-slate-800">
            Konfirmasi Pendaftaran
        </h3>

        <p class="mt-2 text-xs leading-6 text-slate-600">
            Setelah Buat Akun ditekan, data tidak bisa diedit lagi dari wizard ini.
            Pastikan seluruh informasi dan dokumen sudah sesuai.
        </p>

        <p class="mt-2 text-xs font-semibold leading-6 text-blue-700">
            Seluruh data biodata, akun, ID-Slot Fingerprint, dan dokumen yang diunggah
            akan disimpan melalui proses finalisasi pendaftaran.
        </p>

        <p class="mt-2 text-xs leading-6 text-slate-500">
            Data akun dan karyawan disimpan ke database MySQL.
            File dokumen disimpan pada public storage, sedangkan path file dicatat
            pada database.
        </p>
    </section>

    {{-- Navigasi --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ui.button
            variant="soft"
            wire:click="editRegistrationStep(3)"
            wire:loading.attr="disabled"
            wire:target="editRegistrationStep,finalizeRegistration"
        >
            <x-ui.icon name="chevron-left" class="h-5 w-5 stroke-[2.2]" />
            Kembali
        </x-ui.button>

        <x-ui.button
            variant="primary"
            wire:click="finalizeRegistration"
            wire:loading.attr="disabled"
            wire:target="finalizeRegistration,editRegistrationStep"
        >
            <span wire:loading.remove wire:target="finalizeRegistration">
                Buat Akun
            </span>

            <span wire:loading wire:target="finalizeRegistration">
                Memproses...
            </span>

            <x-ui.icon name="check" class="h-5 w-5" />
        </x-ui.button>
    </div>
</div>