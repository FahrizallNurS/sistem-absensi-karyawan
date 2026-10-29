
@props([
    'employee',
    'editing' => false,
    'form' => [],
])

@php
    $fields = [
        [
            'key' => 'name',
            'label' => 'Nama Lengkap',
            'type' => 'text',
        ],
        [
            'key' => 'address',
            'label' => 'Alamat',
            'type' => 'textarea',
        ],
        [
            'key' => 'gender',
            'label' => 'Jenis Kelamin',
            'type' => 'select',
        ],
        [
            'key' => 'phone',
            'label' => 'Nomor HP',
            'type' => 'tel',
        ],
        [
            'key' => 'position',
            'label' => 'Jabatan',
            'type' => 'text',
        ],
    ];

    $isActive = $employee['status'] === 'aktif';

    $inputClass = 'w-full rounded-lg border border-slate-200
        bg-white px-3 py-2.5 text-sm text-slate-800
        outline-none transition-colors duration-200
        focus:border-blue-500 focus:ring-2 focus:ring-blue-100';
@endphp

<div
    x-data="{ resetConfirmed: false }"
    class="mb-6 grid grid-cols-1 items-stretch gap-6 lg:grid-cols-5"
>
    {{-- Biodata Karyawan --}}
    <section
        aria-labelledby="biodata-title"
        class="rounded-2xl border border-slate-200
               bg-white p-6 shadow-sm lg:col-span-3"
    >
        <h2
            id="biodata-title"
            class="border-b border-slate-100 pb-4
                   text-base font-bold text-slate-900"
        >
            Biodata Karyawan
        </h2>

        <dl class="mt-3 divide-y divide-slate-100">

            @foreach ($fields as $field)
                <div
                    wire:key="biodata-{{ $field['key'] }}"
                    class="grid grid-cols-5 gap-4 py-4 text-sm"
                >
                    <dt class="col-span-2 pt-2 text-slate-500">
                        <label for="employee-{{ $field['key'] }}">
                            {{ $field['label'] }}
                        </label>
                    </dt>

                    <dd class="col-span-3 min-w-0">

                        @if ($editing)
                            <div
                                wire:key="edit-{{ $field['key'] }}"
                                wire:transition
                            >
                                @switch($field['type'])

                                    @case('textarea')
                                        <textarea
                                            id="employee-{{ $field['key'] }}"
                                            wire:model="form.{{ $field['key'] }}"
                                            rows="3"
                                            class="{{ $inputClass }} resize-y"
                                        ></textarea>
                                        @break

                                    @case('select')
                                        <select
                                            id="employee-{{ $field['key'] }}"
                                            wire:model="form.{{ $field['key'] }}"
                                            class="{{ $inputClass }}"
                                        >
                                            <option value="Laki-laki">
                                                Laki-laki
                                            </option>

                                            <option value="Perempuan">
                                                Perempuan
                                            </option>
                                        </select>
                                        @break

                                    @default
                                        <input
                                            id="employee-{{ $field['key'] }}"
                                            type="{{ $field['type'] }}"
                                            wire:model="form.{{ $field['key'] }}"
                                            class="{{ $inputClass }}"
                                        />

                                @endswitch

                                @error('form.' . $field['key'])
                                    <p class="mt-1 text-xs text-red-600">
                                        {{ $message }}
                                    </p>
                                @enderror
                            </div>

                        @else
                            <div
                                wire:key="view-{{ $field['key'] }}"
                                wire:transition
                                class="py-0.5 font-medium
                                       leading-6 text-slate-800"
                            >
                                {{ $employee[$field['key']] }}
                            </div>
                        @endif

                    </dd>
                </div>
            @endforeach

        </dl>
    </section>

    {{-- Informasi Akun --}}
    <section
        aria-labelledby="account-title"
        class="flex flex-col rounded-2xl border
               border-slate-200 bg-white p-6
               shadow-sm lg:col-span-2"
    >
        <h2
            id="account-title"
            class="border-b border-slate-100 pb-4
                   text-base font-bold text-slate-900"
        >
            Informasi Akun
        </h2>

        <dl class="mt-3 divide-y divide-slate-100">

            {{-- Email Login --}}
            <div class="grid grid-cols-5 gap-3 py-4 text-sm">

                <dt class="col-span-2 pt-2 text-slate-500">
                    <label for="employee-email">
                        Email Login
                    </label>
                </dt>

                <dd class="col-span-3 min-w-0">

                    @if ($editing)
                        <div wire:key="edit-email" wire:transition>
                            <input
                                id="employee-email"
                                type="email"
                                wire:model="form.email"
                                autocomplete="off"
                                class="{{ $inputClass }}"
                            />

                            @error('form.email')
                                <p class="mt-1 text-xs text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                    @else
                        <div
                            wire:key="view-email"
                            wire:transition
                            class="break-all pt-2 text-right
                                   font-medium text-slate-800"
                        >
                            {{ $employee['email'] }}
                        </div>
                    @endif

                </dd>
            </div>

            {{-- Role --}}
            <div class="flex justify-between gap-4 py-4 text-sm">
                <dt class="text-slate-500">
                    Role
                </dt>

                <dd class="font-medium text-slate-800">
                    {{ $employee['role'] }}
                </dd>
            </div>

            {{-- Status Akun --}}
            <div class="flex items-center justify-between gap-4 py-4 text-sm">
                <dt class="text-slate-500">
                    Status Akun
                </dt>

                <dd>
                    <x-ui.badge
                        :tone="$isActive ? 'success' : 'neutral'"
                    >
                        {{ $isActive ? 'Aktif' : 'Nonaktif' }}
                    </x-ui.badge>
                </dd>
            </div>

        </dl>

        {{-- Reset Password --}}
        <div class="mt-auto pt-8">

            <x-ui.button
                variant="outline"
                :disabled="! $isActive || $editing"
                x-on:click="
                    resetConfirmed = false;
                    $refs.resetPasswordDialog.showModal();
                "
                class="w-full"
                title="{{ ! $isActive
                    ? 'Akun nonaktif tidak dapat direset'
                    : ($editing
                        ? 'Selesaikan pengeditan terlebih dahulu'
                        : 'Reset password karyawan') }}"
            >
                <svg
                    xmlns="http://www.w3.org/2000/svg"
                    class="h-4 w-4"
                    width="24"
                    height="24"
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

                Reset Password
            </x-ui.button>

            {{-- Feedback simulasi --}}
            <p
                x-show="resetConfirmed"
                x-cloak
                role="status"
                class="mt-3 rounded-lg border border-blue-200
                       bg-blue-50 px-3 py-2 text-xs
                       leading-5 text-blue-700"
            >
                Simulasi reset dikonfirmasi.
                Password akun belum diubah karena
                autentikasi belum diimplementasikan.
            </p>

        </div>
    </section>

    {{-- Modal Reset Password --}}
    <x-karyawan.reset-password-modal :employee="$employee" />

</div>
