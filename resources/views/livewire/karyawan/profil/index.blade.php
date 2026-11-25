<div class="mx-auto w-full max-w-[1440px] px-6 py-8 xl:px-8">
    <div class="w-full space-y-6">
        <header>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Profil Saya</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola informasi pribadi dan keamanan akun Anda.</p>
        </header>

        @if ($notice || session('karyawan_profile_notice'))
            <x-ui.notice>
                {{ $notice ?? session('karyawan_profile_notice') }}
            </x-ui.notice>
        @endif

        {{-- Kartu identitas + Upload/Ganti Foto Profil --}}
        <section class="flex flex-wrap items-center justify-between gap-5 rounded-2xl border border-slate-200 bg-white px-6 py-6 shadow-sm" aria-label="Identitas Karyawan">
            <div class="flex min-w-0 items-center gap-5">
                <div class="relative shrink-0">
                    @if ($identity['profile_photo_url'])
                        <img
                            src="{{ $identity['profile_photo_url'] }}"
                            alt="Foto profil {{ $profile['name'] }}"
                            class="h-16 w-16 rounded-full border-4 border-blue-50 object-cover sm:h-20 sm:w-20"
                        />
                    @else
                        <div class="flex h-16 w-16 items-center justify-center rounded-full border-4 border-blue-50 bg-blue-600 text-xl font-semibold text-white sm:h-20 sm:w-20">
                            {{ $identity['initials'] }}
                        </div>
                    @endif

                    <label
                        for="karyawan-profile-photo-input"
                        title="Ubah foto profil"
                        class="absolute -bottom-1 -right-1 flex h-7 w-7 cursor-pointer items-center justify-center rounded-full border-2 border-white bg-blue-600 text-white shadow-sm transition-colors hover:bg-blue-700"
                    >
                        <x-ui.icon name="camera" class="h-3.5 w-3.5" />
                        <span class="sr-only">Ubah foto profil</span>
                    </label>

                    <input
                        id="karyawan-profile-photo-input"
                        type="file"
                        wire:model="photo"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                    />
                </div>

                <div class="min-w-0">
                    <h2 class="truncate text-xl font-bold text-slate-900">{{ $profile['name'] }}</h2>
                    <p class="mt-1 break-all text-sm text-slate-500">
                        {{ $profile['position'] }} <span class="mx-2 text-slate-300">•</span> {{ $profile['email'] }}
                    </p>

                    <div wire:loading wire:target="photo" class="mt-1.5 text-xs font-medium text-blue-600">
                        Mengunggah foto profil...
                    </div>

                    @error('photo')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label
                    for="karyawan-profile-photo-input"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                >
                    <x-ui.icon name="camera" class="h-4 w-4 text-slate-500" />
                    <span>{{ $identity['profile_photo_url'] ? 'Ganti Foto' : 'Unggah Foto' }}</span>
                </label>

                @if ($identity['profile_photo_url'])
                    <x-ui.button
                        type="button"
                        variant="outline"
                        size="sm"
                        wire:click="removePhoto"
                        wire:loading.attr="disabled"
                        wire:target="removePhoto,photo"
                    >
                        Hapus Foto
                    </x-ui.button>
                @endif
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white px-6 py-6 shadow-sm" aria-labelledby="profile-info-title">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-5">
                <div>
                    <h2 id="profile-info-title" class="text-base font-bold text-slate-900">Informasi Pribadi</h2>
                    <p class="mt-1 text-xs text-slate-500">Informasi identitas dan biodata Anda.</p>
                </div>

                @if ($isEditing)
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.button variant="outline" size="sm" wire:click="cancelEditing" wire:loading.attr="disabled" wire:target="saveProfile">
                            Batal
                        </x-ui.button>
                        <x-ui.button type="submit" form="employee-profile-form" size="sm" wire:loading.attr="disabled" wire:target="saveProfile">
                            <x-ui.icon name="save" class="h-4 w-4" />
                            <span wire:loading.remove wire:target="saveProfile">Simpan Perubahan</span>
                            <span wire:loading wire:target="saveProfile">Menyimpan...</span>
                        </x-ui.button>
                    </div>
                @else
                    <x-ui.button variant="outline" size="sm" wire:click="startEditing" :disabled="$isPasswordEditing">
                        <x-ui.icon name="square-pen" class="h-4 w-4" /> Edit Profil
                    </x-ui.button>
                @endif
            </div>

            <form id="employee-profile-form" wire:submit="saveProfile" novalidate>
                <x-profil.field label="Nama Lengkap" field="name" :max-length="150" :value="$profile['name']" :editing="$isEditing" :compact="true" />
                <x-profil.field label="Jenis Kelamin" field="gender" type="gender" :value="$profile['gender']" :editing="$isEditing" :compact="true" />
                <x-profil.field label="Nomor HP" field="phone" type="tel" :value="$profile['phone']" :editing="$isEditing" :compact="true" />
                <x-profil.field label="Alamat" field="address" type="textarea" :value="$profile['address']" :editing="$isEditing" :compact="true" />
                <x-profil.field label="Jabatan" :value="$profile['position']" :compact="true" />
                <x-profil.field label="Email Login" :value="$profile['email']" :compact="true" />
            </form>
        </section>

        <section
            x-data="{ expanded: $wire.entangle('isPasswordEditing').live }"
            class="rounded-2xl border border-slate-200 bg-white px-6 py-6 shadow-sm"
            aria-labelledby="account-credentials-title"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 id="account-credentials-title" class="text-base font-bold text-slate-900">Kredensial Akun</h2>
                    <p class="mt-1 text-xs text-slate-500">Kelola kata sandi akun Anda.</p>
                </div>

                @if ($isPasswordEditing)
                    <x-ui.button variant="outline" size="sm" wire:click="cancelPasswordEditing">
                        Batal
                    </x-ui.button>
                @else
                    <x-ui.button variant="outline" size="sm" wire:click="startPasswordEditing" :disabled="$isEditing">
                        <x-ui.icon name="square-pen" class="h-4 w-4" /> Edit Password
                    </x-ui.button>
                @endif
            </div>

            <div
                x-cloak
                class="grid transition-[grid-template-rows,opacity] duration-300 ease-in-out motion-reduce:transition-none"
                x-bind:class="expanded ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                x-bind:aria-hidden="(!expanded).toString()"
                x-bind:inert="!expanded"
            >
                <div class="min-h-0 overflow-hidden">
                    <form wire:submit="savePassword" novalidate class="mt-5 border-t border-slate-100 pt-5">
                        <p class="mb-5 text-xs leading-5 text-slate-500">
                            Masukkan password saat ini, lalu tentukan password baru untuk akun Anda.
                        </p>

                        <div class="grid gap-4">
                            @foreach ([
                                ['key' => 'current', 'label' => 'Password Lama', 'autocomplete' => 'current-password', 'placeholder' => 'Masukkan password lama'],
                                ['key' => 'new', 'label' => 'Password Baru', 'autocomplete' => 'new-password', 'placeholder' => 'Masukkan password baru'],
                                ['key' => 'confirmation', 'label' => 'Konfirmasi Password Baru', 'autocomplete' => 'new-password', 'placeholder' => 'Ulangi password baru'],
                            ] as $field)
                                <div>
                                    <label for="admin-password-{{ $field['key'] }}" class="mb-2 block text-sm font-semibold text-slate-700">
                                        {{ $field['label'] }} <span class="text-red-500">*</span>
                                    </label>
                                    <div x-data="{ visible: false }" class="relative">
                                        <input
                                            id="admin-password-{{ $field['key'] }}"
                                            x-bind:type="visible ? 'text' : 'password'"
                                            wire:model="passwordForm.{{ $field['key'] }}"
                                            autocomplete="{{ $field['autocomplete'] }}"
                                            class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 pr-12 text-sm text-slate-900 outline-none transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-100"
                                            placeholder="{{ $field['placeholder'] }}"
                                        />
                                        <x-ui.password-toggle
                                            visible="visible"
                                            toggle="visible = !visible"
                                        />
                                    </div>
                                    @error('passwordForm.'.$field['key'])
                                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-6 flex justify-end gap-2">
                            <x-ui.button type="button" variant="outline" wire:click="cancelPasswordEditing">Batal</x-ui.button>
                            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="savePassword">
                                <x-ui.icon name="save" class="h-4 w-4" />
                                <span wire:loading.remove wire:target="savePassword">Simpan Perubahan</span>
                                <span wire:loading wire:target="savePassword">Memvalidasi...</span>
                            </x-ui.button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
</div>