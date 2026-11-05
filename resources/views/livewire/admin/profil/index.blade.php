<div class="mx-auto w-full max-w-[1440px] px-6 py-8 xl:px-8">
    <div class="w-full space-y-6">
        <header>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Profil Saya</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola informasi pribadi dan keamanan akun Anda.</p>
        </header>

        @if (session('admin_profile_notice'))
            <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-700">
                {{ session('admin_profile_notice') }}
            </div>
        @endif

        @if ($notice)
            <div role="status" wire:transition class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                {{ $notice }}
            </div>
        @endif

        {{-- Kartu identitas, dari satu sumber data mock yang sama dengan topbar. --}}
        <section class="flex items-center gap-5 rounded-2xl border border-slate-200 bg-white px-6 py-6 shadow-sm" aria-label="Identitas Admin">
            <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full border-4 border-blue-50 bg-blue-600 text-xl font-semibold text-white">
                {{ $identity['initials'] }}
            </div>
            <div class="min-w-0">
                <h2 class="truncate text-xl font-bold text-slate-900">{{ $profile['name'] }}</h2>
                <p class="mt-1 break-all text-sm text-slate-500">
                    {{ $profile['position'] }} <span class="mx-2 text-slate-300">•</span> {{ $profile['email'] }}
                </p>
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
                        <x-ui.button type="submit" form="admin-profile-form" size="sm" wire:loading.attr="disabled" wire:target="saveProfile">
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

            <form id="admin-profile-form" wire:submit="saveProfile" novalidate>
                <x-profil.field label="Nama Lengkap" field="name" :max-length="150" :value="$profile['name']" :editing="$isEditing" />
                <x-profil.field label="Jenis Kelamin" field="gender" type="gender" :value="$profile['gender']" :editing="$isEditing" />
                <x-profil.field label="Nomor HP" field="phone" type="tel" :value="$profile['phone']" :editing="$isEditing" />
                <x-profil.field label="Alamat" field="address" type="textarea" :value="$profile['address']" :editing="$isEditing" />
                <x-profil.field label="Jabatan" :value="$profile['position']" />
                <x-profil.field label="Email Login" :value="$profile['email']" />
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
                            Mode simulasi frontend. Password lama belum dapat diverifikasi sebelum autentikasi backend tersedia.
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