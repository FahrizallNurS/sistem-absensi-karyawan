<div class="mx-auto w-full max-w-[1440px] px-6 py-8 xl:px-8">

    {{-- Breadcrumb --}}
    <x-ui.breadcrumb
        class="mb-7"
        :items="[
            ['label' => 'Karyawan', 'url' => $backUrl],
            ['label' => 'Detail Karyawan'],
        ]"
    />

    {{-- Page Header --}}
    <div class="mb-7 flex items-center justify-between gap-6">

        <div>
            <h1 class="text-2xl font-bold text-slate-900">
                Detail Karyawan
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Lihat informasi dan kelola data karyawan.
            </p>
        </div>

        <div class="flex items-center gap-2">

            {{-- Tombol utama berganti sesuai mode --}}
            <div class="flex min-w-48 justify-end">

                @if ($isEditing)

                    <x-ui.button
                        wire:key="save-employee-button"
                        wire:transition="employee-primary-action"
                        wire:click="saveChanges"
                        wire:loading.attr="disabled"
                        wire:target="saveChanges"
                        class="min-w-48"
                    >
                        <svg
                            class="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                            <path d="M17 21v-8H7v8M7 3v5h8"/>
                        </svg>

                        <span wire:loading.remove wire:target="saveChanges">
                            Simpan Perubahan
                        </span>

                        <span wire:loading wire:target="saveChanges">
                            Menyimpan...
                        </span>
                    </x-ui.button>

                @else

                    <x-ui.button
                        wire:key="edit-employee-button"
                        wire:transition="employee-primary-action"
                        wire:click="startEditing"
                        class="min-w-48"
                    >
                        <svg
                            class="h-4 w-4"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M12 20h9"/>
                            <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4L16.5 3.5z"/>
                        </svg>

                        Edit Data Karyawan
                    </x-ui.button>

                @endif

            </div>

            {{-- Tindakan akun --}}
            <div
                x-data="{ open: false }"
                x-on:click.outside="open = false"
                x-on:keydown.escape.window="open = false"
                class="relative"
            >
                <button
                    type="button"
                    x-on:click="open = !open"
                    x-bind:aria-expanded="open.toString()"
                    aria-haspopup="true"
                    aria-label="Tindakan lainnya"
                    class="flex h-10 w-10 items-center
                           justify-center rounded-lg
                           border border-slate-200 bg-white
                           text-xl text-slate-600
                           transition-colors hover:bg-slate-50"
                >
                    &#8942;
                </button>

                <div
                    x-show="open"
                    x-transition
                    x-cloak
                    class="absolute right-0 top-full z-20 mt-2
                           w-52 rounded-xl border border-slate-200
                           bg-white p-2 shadow-lg"
                >
                    {{-- Tombol Toggle Nonaktif / Aktif --}}
                    <button
                        type="button"
                        wire:click="toggleActiveStatus"
                        x-on:click="open = false"
                        class="w-full rounded-lg px-3 py-2 text-left
                               text-sm text-slate-700 hover:bg-slate-100 transition-colors"
                    >
                        {{ $employee['status'] === 'aktif'
                            ? 'Nonaktifkan Akun'
                            : 'Aktifkan Akun' }}
                    </button>

                    <div class="my-1 border-t border-slate-100"></div>

                    {{-- Tombol Hapus Karyawan (Soft Delete dengan konfirmasi sederhana) --}}
                    <button
                        type="button"
                        wire:click="deleteEmployee"
                        wire:confirm="Apakah Anda yakin ingin menghapus data karyawan ini?"
                        x-on:click="open = false"
                        class="w-full rounded-lg px-3 py-2 text-left
                               text-sm text-red-600 hover:bg-red-50 transition-colors"
                    >
                        Hapus Karyawan
                    </button>
                </div>
            </div>

        </div>
    </div>

    {{-- Feedback penyimpanan --}}
    @if ($notice)
        <div
            wire:transition
            role="status"
            class="mb-6 rounded-xl border border-green-200
                   bg-green-50 px-4 py-3 text-sm text-green-700"
        >
            {{ $notice }}
        </div>
    @endif

    {{-- Identitas Karyawan --}}
    <x-karyawan.profile-card :employee="$employee" />

    {{-- Biodata dan Informasi Akun --}}
    <x-karyawan.overview
        :employee="$employee"
        :editing="$isEditing"
        :form="$form"
    />

    {{-- Dokumen Pendukung --}}
    <x-karyawan.documents
        :employee="$employee"
        :editing="$isEditing"
        :replacement-names="$replacementNames"
    />

    {{-- Navigasi Bawah --}}
    <div class="mt-10 flex justify-end gap-3">

        @if ($isEditing)

            <x-ui.button
                wire:transition
                variant="outline"
                wire:click="cancelEditing"
            >
                Batal Edit
            </x-ui.button>

        @else

            <x-ui.button
                variant="soft"
                :href="$backUrl"
                class="rounded-2xl border border-blue-100
                       bg-blue-50 px-5 py-3 text-slate-800
                       hover:bg-blue-100"
            >
                <x-ui.icon
                    name="chevron-left"
                    class="h-5 w-5 stroke-[2.2]"
                />

                Kembali
            </x-ui.button>

        @endif

    </div>

</div>
