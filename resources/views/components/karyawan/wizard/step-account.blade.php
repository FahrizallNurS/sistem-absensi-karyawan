@props(['emailValid' => false, 'slots' => [], 'selectedSlot' => ''])

@use('App\Support\Employees\RegistrationSchema')

<section x-data="employeeRegistrationPassword" aria-labelledby="account-form-title"
    class="rounded-3xl bg-white p-7 shadow-sm xl:p-8">
    <form wire:submit="continueToReview">
        <div class="mb-9 flex items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <x-ui.icon name="user-plus" class="h-6 w-6 text-blue-700" />
                    <h2 id="account-form-title" class="text-xl font-bold text-slate-900">Pembuatan Akun</h2>
                </div>
                <p class="mt-2 text-sm text-slate-500">Pembuatan Akun Presensi Karyawan</p>
            </div>
            <span class="rounded-full bg-violet-50 px-3 py-1.5 text-xs font-semibold text-violet-700">
                Akun Karyawan
            </span>
        </div>

        <div class="space-y-6">
            <div>
                <label for="account-email" class="mb-2 block text-sm font-semibold text-slate-800">
                    Email Karyawan <span class="text-red-500">*</span>
                </label>
                <div class="relative">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
                        <rect x="3" y="5" width="18" height="14" rx="2" /><path d="m3 7 9 6 9-6" />
                    </svg>
                    <input id="account-email" type="email" wire:model.live.debounce.500ms="accountEmail"
                        autocomplete="off" maxlength="{{ RegistrationSchema::MAX_LENGTH['email'] }}" placeholder="nama@example.com" required
                        class="w-full rounded-xl border border-transparent bg-[#EEF3FF] py-3 pl-11 pr-12 text-sm text-slate-800 outline-none transition-colors placeholder:text-slate-400 focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100" />
                    @if ($emailValid && ! $errors->has('accountEmail'))
                        <x-ui.icon name="check" class="pointer-events-none absolute right-4 top-1/2 h-5 w-5 -translate-y-1/2 text-green-600" />
                    @endif
                </div>
                @error('accountEmail')
                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-2 text-xs text-slate-500">Gunakan email yang dimiliki karyawan.</p>
            </div>

            <div>
                <label for="account-fingerprint-slot" class="mb-2 block text-sm font-semibold text-slate-800">
                    ID-Slot Fingerprint <span class="text-red-500">*</span>
                </label>
                
                <div class="relative">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                        class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400">
                        <rect x="4" y="3" width="16" height="18" rx="3" /><path d="M8 8h8M8 12h8M8 16h4" />
                    </svg>
                    <input id="account-fingerprint-slot" type="text" inputmode="numeric"
                        pattern="{{ '[0-9]{'.RegistrationSchema::SLOT_DIGITS.'}' }}"
                        wire:model.live.debounce.500ms="fingerprintSlot" autocomplete="off"
                        maxlength="{{ RegistrationSchema::SLOT_DIGITS }}"
                        placeholder="Contoh: {{ RegistrationSchema::formatSlot(RegistrationSchema::SLOT_MIN) }}" required
                        class="w-full rounded-xl border border-transparent bg-[#EEF3FF] py-3 pl-11 pr-12 text-sm text-slate-800 outline-none transition-colors placeholder:text-slate-400 focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100" />
                </div>
                @error('fingerprintSlot')
                    <p class="mt-2 text-xs text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-2 text-xs leading-5 text-slate-500">
                    {{ RegistrationSchema::SLOT_DIGITS }} digit angka,
                    {{ RegistrationSchema::formatSlot(RegistrationSchema::SLOT_MIN) }}–{{ RegistrationSchema::formatSlot(RegistrationSchema::SLOT_MAX) }},
                    sesuai slot pada perangkat fingerprint dan belum dipakai karyawan lain.
                </p>
                    <x-karyawan.wizard.slot-picker :slots="$slots" :selected="$selectedSlot" />   {{-- ← BARIS BARU --}}
            </div>

            <x-karyawan.wizard.password-field model="password" id="account-password"
                label="Password" placeholder="Minimal 8 karakter"
                hint="Minimal 8 karakter, mengandung huruf dan angka." />

            <x-karyawan.wizard.password-field model="passwordConfirmation" id="account-confirmation"
                label="Konfirmasi Password" placeholder="Ulangi password"
                hint="Masukkan ulang password yang sama persis." :confirmation="true" />
        </div>

        <p class="mt-6 text-xs leading-5 text-slate-500">
            Email dan ID-Slot tersimpan sementara di draft dan disimpan ke database saat pendaftaran difinalisasi.
            Password tidak disimpan ke file draft dan perlu diisi ulang setelah halaman dimuat ulang.
        </p>

        <div class="mt-12 flex items-center justify-between gap-3">
            <x-ui.button variant="soft" wire:click="backToDocuments">
                <x-ui.icon name="chevron-left" class="h-5 w-5 stroke-[2.2]" /> Kembali
            </x-ui.button>
            <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="continueToReview">
                <span wire:loading.remove wire:target="continueToReview">Lanjut ke Review</span>
                <span wire:loading wire:target="continueToReview">Memvalidasi...</span>
                <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2.2"><path d="m9 18 6-6-6-6" /></svg>
            </x-ui.button>
        </div>
    </form>
</section>