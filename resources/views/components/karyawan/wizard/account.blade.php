@props([
    'email' => '',
])

@php
    $inputClass = 'w-full rounded-xl border border-transparent
        bg-[#EEF3FF] py-3 pl-11 pr-12 text-sm text-slate-800
        outline-none transition-colors
        placeholder:text-slate-400
        focus:border-blue-400 focus:bg-white
        focus:ring-2 focus:ring-blue-100';

    $passwordFields = [
        [
            'model' => 'password',
            'id' => 'account-password',
            'label' => 'Password',
            'placeholder' => 'Minimal 8 karakter',
        ],
        [
            'model' => 'passwordConfirmation',
            'id' => 'account-confirmation',
            'label' => 'Konfirmasi Password',
            'placeholder' => 'Ulangi password',
        ],
    ];

    $emailValid = filter_var(
        $email,
        FILTER_VALIDATE_EMAIL
    ) !== false && ! $errors->has('accountEmail');
@endphp

<section
    x-data="{
        visible: {
            password: false,
            passwordConfirmation: false
        },

        secrets: {
            password: '',
            passwordConfirmation: ''
        },

        get strengthLabel() {
            const password = this.secrets.password;

            if (!password) return 'Belum diisi';

            const meetsMinimum =
                password.length >= 8 &&
                /[a-zA-Z]/.test(password) &&
                /[0-9]/.test(password);

            if (!meetsMinimum) return 'Lemah';

            const strong =
                password.length >= 12 &&
                /[A-Z]/.test(password) &&
                /[^a-zA-Z0-9]/.test(password);

            return strong ? 'Sangat Baik' : 'Baik';
        },

        get passwordsMatch() {
            return this.secrets.passwordConfirmation.length > 0 &&
                this.secrets.password ===
                this.secrets.passwordConfirmation;
        }
    }"
    aria-labelledby="account-form-title"
    class="rounded-3xl bg-white p-7 shadow-sm xl:p-8"
>
    <form wire:submit="continueToFingerprint">

        {{-- Header --}}
        <div class="mb-9 flex items-start justify-between gap-4">

            <div>
                <div class="flex items-center gap-3">

                    <x-ui.icon
                        name="user-plus"
                        class="h-6 w-6 text-blue-700"
                    />

                    <h2
                        id="account-form-title"
                        class="text-xl font-bold text-slate-900"
                    >
                        Pembuatan Akun
                    </h2>
                </div>

                <p class="mt-2 text-sm text-slate-500">
                    Pembuatan Akun Presensi Karyawan
                </p>
            </div>

            <span
                class="rounded-full bg-violet-50 px-3 py-1.5
                       text-xs font-semibold text-violet-700"
            >
                Akun Karyawan
            </span>
        </div>

        <div class="space-y-6">

            {{-- Email Karyawan --}}
            <div>
                <label
                    for="account-email"
                    class="mb-2 block text-sm font-semibold
                           text-slate-800"
                >
                    Email Karyawan
                    <span class="text-red-500">*</span>
                </label>

                <div class="relative">

                    <svg
                        class="pointer-events-none absolute left-4
                               top-1/2 h-4 w-4 -translate-y-1/2
                               text-slate-400"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <rect
                            x="3" y="5" width="18" height="14" rx="2"
                        />
                        <path d="m3 7 9 6 9-6"/>
                    </svg>

                    <input
                        id="account-email"
                        type="email"
                        wire:model.live.debounce.500ms="accountEmail"
                        autocomplete="off"
                        maxlength="255"
                        placeholder="nama@example.com"
                        required
                        class="{{ $inputClass }}"
                    />

                    @if ($emailValid)
                        <svg
                            class="pointer-events-none absolute
                                   right-4 top-1/2 h-5 w-5
                                   -translate-y-1/2 text-green-600"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="m5 12 4 4L19 6"/>
                        </svg>
                    @endif
                </div>

                @error('accountEmail')
                    <p class="mt-2 text-xs text-red-600">
                        {{ $message }}
                    </p>
                @enderror

                <p class="mt-2 text-xs text-slate-500">
                    Gunakan email yang dimiliki karyawan.
                </p>
            </div>

            {{-- Password dan Konfirmasi Password --}}
            @foreach ($passwordFields as $field)

                @php
                    $isConfirmation =
                        $field['model'] === 'passwordConfirmation';
                @endphp

                <div wire:key="account-field-{{ $field['model'] }}">

                    <div
                        class="mb-2 flex items-center
                               justify-between gap-3"
                    >
                        <label
                            for="{{ $field['id'] }}"
                            class="text-sm font-semibold text-slate-800"
                        >
                            {{ $field['label'] }}
                            <span class="text-red-500">*</span>
                        </label>

                        @if ($isConfirmation)

                            <span
                                x-show="passwordsMatch"
                                x-cloak
                                class="rounded-full bg-green-100
                                       px-3 py-1 text-xs
                                       font-medium text-green-700"
                            >
                                ✓ Password cocok
                            </span>

                        @else

                            <span class="text-xs text-slate-500">
                                Kekuatan:
                                <span
                                    x-text="strengthLabel"
                                    x-bind:class="{
                                        'text-red-600':
                                            strengthLabel === 'Lemah',
                                        'text-green-600':
                                            strengthLabel === 'Baik' ||
                                            strengthLabel === 'Sangat Baik'
                                    }"
                                ></span>
                            </span>

                        @endif
                    </div>

                    {{-- Input Password --}}
                    <div class="relative">

                        {{-- Lock Icon --}}
                        <svg
                            class="pointer-events-none absolute
                                   left-4 top-1/2 h-4 w-4
                                   -translate-y-1/2 text-slate-400"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <rect
                                x="5" y="10"
                                width="14" height="11" rx="2"
                            />
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                        </svg>

                        <input
                            id="{{ $field['id'] }}"
                            type="password"
                            x-bind:type="visible.{{ $field['model'] }}
                                ? 'text' : 'password'"
                            x-model="secrets.{{ $field['model'] }}"
                            wire:model="{{ $field['model'] }}"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="128"
                            placeholder="{{ $field['placeholder'] }}"
                            required
                            class="{{ $inputClass }}"
                        />

                        {{-- Toggle Visibility --}}
                        <button
                            type="button"
                            x-on:click="
                                visible.{{ $field['model'] }} =
                                !visible.{{ $field['model'] }}
                            "
                            x-bind:aria-label="
                                visible.{{ $field['model'] }}
                                    ? 'Sembunyikan password'
                                    : 'Tampilkan password'
                            "
                            class="absolute right-3 top-1/2
                                   -translate-y-1/2 rounded-lg
                                   p-1.5 text-slate-500
                                   hover:bg-blue-100"
                        >
                            <svg
                                class="h-5 w-5"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                {{-- Eye --}}
                                <path
                                    d="M2 12s3.5-6 10-6
                                       10 6 10 6-3.5 6-10 6
                                       S2 12 2 12z"
                                />

                                <circle
                                    cx="12" cy="12" r="3"
                                />

                                {{-- Slash saat tersembunyi --}}
                                <path
                                    x-show="!visible.{{ $field['model'] }}"
                                    d="M3 3l18 18"
                                />
                            </svg>
                        </button>
                    </div>

                    {{-- Error Validasi --}}
                    @error($field['model'])
                        <p class="mt-2 text-xs text-red-600">
                            {{ $message }}
                        </p>
                    @enderror

                    @if ($isConfirmation)

                        <p class="mt-2 text-xs text-slate-500">
                            Masukkan ulang password yang sama persis.
                        </p>

                        <p
                            x-show="
                                secrets.passwordConfirmation.length > 0 &&
                                !passwordsMatch
                            "
                            x-cloak
                            class="mt-2 text-xs text-red-600"
                        >
                            Password belum cocok.
                        </p>

                    @else

                        <p class="mt-2 text-xs text-slate-500">
                            Minimal 8 karakter, mengandung
                            huruf dan angka.
                        </p>

                    @endif

                </div>

            @endforeach
        </div>

        {{-- Informasi penyimpanan --}}
        <p class="mt-6 text-xs leading-5 text-slate-500">
            Email disimpan otomatis dalam draft.
            Password tidak disimpan dalam draft dan
            perlu diisi ulang jika halaman dibuka kembali.
        </p>

        {{-- Navigasi --}}
        <div class="mt-12 flex items-center justify-between gap-3">

            <x-ui.button
                type="button"
                variant="soft"
                wire:click="backToDocuments"
            >
                <x-ui.icon
                    name="chevron-left"
                    class="h-5 w-5 stroke-[2.2]"
                />
                Kembali
            </x-ui.button>

            <x-ui.button
                type="submit"
                variant="primary"
                wire:loading.attr="disabled"
                wire:target="continueToFingerprint"
            >
                <span
                    wire:loading.remove
                    wire:target="continueToFingerprint"
                >
                    Lanjut ke Fingerprint
                </span>

                <span
                    wire:loading
                    wire:target="continueToFingerprint"
                >
                    Memvalidasi...
                </span>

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
                    <path d="m9 18 6-6-6-6"/>
                </svg>
            </x-ui.button>
        </div>

    </form>
</section>
