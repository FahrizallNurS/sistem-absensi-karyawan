@use('App\Support\Employees\RegistrationSchema')

@php
    $inputClass = 'w-full rounded-xl border
        border-transparent bg-[#F5F7FC]
        px-4 py-3 text-sm text-slate-800
        outline-none transition-all duration-200
        placeholder:text-slate-400
        focus:border-blue-400 focus:bg-white
        focus:ring-2 focus:ring-blue-100';

    $labelClass = 'mb-2 block text-sm
        font-semibold text-slate-800';
@endphp

<section
    aria-labelledby="biodata-title"
    class="rounded-3xl bg-white p-7 shadow-sm xl:p-8"
>
    {{-- Header Form --}}
    <div class="mb-9 flex items-start justify-between">

        <div>
            <h2
                id="biodata-title"
                class="text-xl font-bold text-slate-900"
            >
                Biodata Karyawan
            </h2>

            <p class="mt-1 text-sm text-slate-500">
                Masukkan biodata karyawan.
            </p>
        </div>

        <div
            class="flex h-10 w-10 items-center
                   justify-center rounded-xl
                   bg-blue-50 text-blue-700"
        >
            <x-ui.icon name="user" />
        </div>
    </div>

    {{-- Form Biodata --}}
    <div class="space-y-6">

        {{-- Nama Lengkap --}}
        <div>
            <label for="registration-name" class="{{ $labelClass }}">
                Nama Lengkap <span class="text-red-500">*</span>
            </label>

            <input
                id="registration-name"
                type="text"
                wire:model.live.debounce.400ms="form.name"
                placeholder="Masukkan nama lengkap"
                autocomplete="off"
                maxlength="{{ RegistrationSchema::MAX_LENGTH['name'] }}"
                required
                class="{{ $inputClass }}"
            />

            @error('form.name')
                <p class="mt-2 text-xs text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Jenis Kelamin --}}
        <div>
            <label for="registration-gender" class="{{ $labelClass }}">
                Jenis Kelamin <span class="text-red-500">*</span>
            </label>

            <select
                id="registration-gender"
                wire:model.change.live="form.gender"
                required
                class="{{ $inputClass }}"
            >
                <option value="">Pilih jenis kelamin</option>
                @foreach (RegistrationSchema::GENDERS as $code => $label)
                    <option value="{{ $code }}">{{ $label }}</option>
                @endforeach
            </select>

            @error('form.gender')
                <p class="mt-2 text-xs text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Nomor WhatsApp --}}
        <div>
            <label for="registration-phone" class="{{ $labelClass }}">
                Nomor HP (WhatsApp) <span class="text-xs font-normal text-slate-400">(opsional)</span>
            </label>

            <div class="flex overflow-hidden rounded-xl bg-[#F5F7FC]">

                <span
                    class="flex items-center border-r
                           border-slate-200 bg-blue-50
                           px-4 text-sm font-medium text-slate-600"
                >
                    +62
                </span>

                <input
                    id="registration-phone"
                    type="tel"
                    inputmode="numeric"
                    wire:model.live.debounce.400ms="form.phone"
                    placeholder="81234567890"
                    autocomplete="off"
                    maxlength="13"
                    class="min-w-0 flex-1 border border-transparent
                           bg-transparent px-4 py-3 text-sm text-slate-800
                           outline-none transition-all
                           focus:border-blue-400 focus:bg-white"
                />
            </div>

            <p class="mt-2 text-xs text-slate-400">
                Awali dengan angka 8, tanpa 0 atau +62.
            </p>

            @error('form.phone')
                <p class="mt-2 text-xs text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Jabatan: Input Bebas --}}
        <div>
            <label for="registration-position" class="{{ $labelClass }}">
                Jabatan <span class="text-red-500">*</span>
            </label>

            <input
                id="registration-position"
                type="text"
                wire:model.live.debounce.400ms="form.position"
                placeholder="Masukkan jabatan karyawan"
                autocomplete="off"
                maxlength="{{ RegistrationSchema::MAX_LENGTH['position'] }}"
                required
                class="{{ $inputClass }}"
            />

            @error('form.position')
                <p class="mt-2 text-xs text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Alamat Lengkap --}}
        <div>
            <label for="registration-address" class="{{ $labelClass }}">
                Alamat Lengkap <span class="text-xs font-normal text-slate-400">(opsional)</span>
            </label>

            <textarea
                id="registration-address"
                wire:model.live.debounce.400ms="form.address"
                rows="3"
                maxlength="{{ RegistrationSchema::MAX_LENGTH['address'] }}"
                placeholder="Masukkan alamat lengkap"
                class="{{ $inputClass }} resize-y"
            ></textarea>

            @error('form.address')
                <p class="mt-2 text-xs text-red-600">
                    {{ $message }}
                </p>
            @enderror
        </div>
    </div>

    {{-- Tombol Lanjut --}}
    <div class="mt-9 flex justify-end">

        <x-ui.button
            variant="primary"
            wire:click="continueToDocuments"
            wire:loading.attr="disabled"
            wire:target="continueToDocuments"
        >
            <span>Lanjut</span>

            {{-- Chevron Right: Menghadap Kanan --}}
            <svg
                xmlns="http://www.w3.org/2000/svg"
                class="h-5 w-5 shrink-0"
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
</section>
