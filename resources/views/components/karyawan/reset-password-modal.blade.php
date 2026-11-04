@props(['employee'])

<dialog
    x-ref="resetPasswordDialog"
    aria-labelledby="reset-password-title"
    aria-describedby="reset-password-description"
    class="m-auto w-[calc(100%-2rem)] max-w-[410px]
           overflow-hidden rounded-2xl border-0
           bg-white p-0 shadow-2xl
           backdrop:bg-slate-900/40"
>
    {{-- Konten Modal --}}
    <div class="p-6">

        {{-- Header --}}
        <div class="flex items-center gap-3">

            {{-- Icon Reset --}}
            <div
                class="flex h-10 w-10 shrink-0
                       items-center justify-center
                       rounded-full bg-blue-50 text-blue-600"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-5 w-5"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <rect x="5" y="10" width="14" height="11" rx="2" />
                    <path d="M8 10V7a4 4 0 0 1 7.5-2" />
                    <path d="m15 4 1.5 2.5L19 5" />
                    <path d="m10 15 1.5 1.5L14 14" />
                </svg>
            </div>

            <h2
                id="reset-password-title"
                class="text-lg font-bold text-slate-900"
            >
                Reset Password?
            </h2>

        </div>

        {{-- Deskripsi --}}
        <p
            id="reset-password-description"
            class="mt-4 text-sm leading-6 text-slate-600"
        >
            Apakah Anda yakin ingin mereset password akun karyawan berikut menjadi <strong class="font-semibold text-slate-900">crog2026</strong>?
        </p>

        {{-- Identitas Karyawan --}}
        <div
            class="mt-4 rounded-xl border border-slate-100
                   bg-slate-50 px-4 py-3"
        >
            <p class="font-semibold text-sm text-slate-900">
                {{ $employee['name'] }}
            </p>

            <p class="mt-1 break-all text-xs text-slate-500">
                {{ $employee['email'] }}
            </p>
        </div>

        {{-- Tombol Konfirmasi --}}
        <div class="mt-8 flex items-center justify-end gap-3">

            {{-- Batal --}}
            <x-ui.button
                variant="outline"
                size="sm"
                autofocus
                x-on:click="$refs.resetPasswordDialog.close()"
            >
                Batal
            </x-ui.button>

            {{-- Konfirmasi Reset --}}
            <x-ui.button
                variant="primary"
                size="sm"
                wire:click="resetPassword"
                x-on:click="$refs.resetPasswordDialog.close()"
                wire:loading.attr="disabled"
                wire:target="resetPassword"
            >
                <span wire:loading.remove wire:target="resetPassword">Ya, Reset</span>
                <span wire:loading wire:target="resetPassword">Mereset...</span>
            </x-ui.button>

        </div>
    </div>
</dialog>