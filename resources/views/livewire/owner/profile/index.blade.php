<div class="owner-profile-page mx-auto flex w-full min-w-0 max-w-[1200px] flex-col gap-4 font-sans text-[#172033]">
    <header>
        <h1 class="m-0 text-[25px] font-bold max-[600px]:text-[21px]">Profil Saya</h1>
        <p class="mt-1 mb-0 text-sm text-[#71819b]">Kelola informasi pribadi dan keamanan akun Anda.</p>
    </header>

    <section class="flex items-center gap-4 rounded-[14px] border border-[#e1e8f2] bg-white p-5 shadow-[0_2px_3px_rgb(15_23_42_/_3%)]" aria-label="Identitas akun">
        <div class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-full bg-[#dbeafe] text-lg font-bold text-[#1d4ed8]">
            @if ($profile['photo_url'])
                <img src="{{ $profile['photo_url'] }}" alt="Foto profil Owner" class="h-full w-full object-cover">
            @else
                {{ $profile['initials'] }}
            @endif
        </div>
        <div class="min-w-0">
            <h2 class="m-0 text-lg font-semibold [overflow-wrap:anywhere]">{{ $profile['display_name'] }}</h2>
            <p class="m-0 mt-1 text-sm text-[#64748b]">Owner <span class="mx-1 text-[#cbd5e1]">•</span> {{ $profile['email'] }}</p>
        </div>
    </section>

    @if ($notice)
        <div wire:key="owner-profile-notice-{{ md5($notice) }}" x-data x-init="setTimeout(() => $wire.clearNotice(), 5000)"
            class="rounded-[10px] border px-4 py-3 text-sm {{ $noticeType === 'error' ? 'border-[#fecaca] bg-[#fef2f2] text-[#b42318]' : 'border-[#a7f3d0] bg-[#ecfdf5] text-[#047857]' }}"
            role="status" aria-live="polite">{{ $notice }}</div>
    @endif

    <section class="rounded-[14px] border border-[#e1e8f2] bg-white p-6 shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[600px]:p-4" aria-labelledby="owner-profile-personal-title">
        <div class="mb-4 flex items-center justify-between gap-3 border-b border-[#edf1f7] pb-4 max-[600px]:items-start">
            <div>
                <h2 id="owner-profile-personal-title" class="m-0 text-base font-bold">Informasi Pribadi</h2>
                <p class="m-0 mt-1 text-sm text-[#71819b]">Informasi identitas dan biodata Anda.</p>
            </div>
            @if ($editing)
                <div class="flex shrink-0 gap-2">
                    <button type="button" wire:click="cancelEditing" class="rounded-[9px] border border-[#d8e3f5] bg-white px-3 py-2 text-xs font-semibold text-[#24416e] hover:bg-[#f1f6ff]">Batalkan Edit</button>
                    <button type="submit" form="owner-profile-form" wire:loading.attr="disabled" class="appearance-none rounded-[9px] border-0 bg-[#2864ed] px-3 py-2 text-xs font-semibold text-white shadow-sm outline-none ring-0 hover:bg-[#1f55d5] focus:outline-none focus:ring-0 disabled:opacity-60">Simpan Perubahan</button>
                </div>
            @else
                <button type="button" wire:click="beginEditing" class="rounded-[9px] border border-[#d8e3f5] bg-white px-3 py-2 text-xs font-semibold text-[#24416e] hover:bg-[#f1f6ff]">Edit Profil</button>
            @endif
        </div>

        @if ($editing)
            <section class="mb-5 rounded-xl border border-[#e1e8f2] bg-[#fbfcfe] p-4" aria-labelledby="owner-profile-photo-title">
                <h3 id="owner-profile-photo-title" class="m-0 text-sm font-semibold">Foto Profil</h3>
                <p class="mt-1 mb-3 text-xs text-[#71819b]">Unggah foto profil untuk akun Owner Anda.</p>
                <form wire:submit="savePhoto" class="flex flex-wrap items-center gap-3">
                    <label for="owner-profile-photo" class="cursor-pointer rounded-[9px] border border-[#d8e3f5] bg-white px-3 py-2 text-xs font-semibold text-[#24416e] hover:bg-[#f1f6ff]">Pilih Foto</label>
                    <input id="owner-profile-photo" type="file" accept="image/jpeg,image/png,image/webp" wire:model="photo" class="sr-only">
                    <span class="min-w-0 flex-1 text-xs text-[#71819b] [overflow-wrap:anywhere]">{{ $photo?->getClientOriginalName() ?? 'Belum ada foto baru dipilih.' }}</span>
                    <button type="submit" wire:loading.attr="disabled" wire:target="savePhoto" class="appearance-none rounded-[9px] border-0 bg-[#2864ed] px-3 py-2 text-xs font-semibold text-white shadow-sm outline-none ring-0 hover:bg-[#1f55d5] focus:outline-none focus:ring-0 disabled:cursor-wait disabled:opacity-60">Simpan Foto</button>
                    <small class="basis-full text-xs text-[#8ca0bd]">JPG, PNG, atau WebP. Ukuran maksimal 2 MB.</small>
                    <div wire:loading wire:target="photo" class="basis-full text-xs text-[#5677b4]">Mengunggah foto…</div>
                    @error('photo')<p class="m-0 basis-full rounded-lg border border-[#fecaca] bg-[#fef2f2] px-3 py-2 text-xs text-[#b42318]" role="alert">{{ $message }}</p>@enderror
                    @if ($photo && $photo->isPreviewable())
                        <img src="{{ $photo->temporaryUrl() }}" alt="Pratinjau foto profil" class="h-16 w-16 rounded-full border border-[#d8e3f5] object-cover">
                    @endif
                </form>
                @if ($photoNotice)
                    <div wire:key="owner-photo-notice-{{ md5($photoNotice) }}" x-data x-init="setTimeout(() => $wire.clearPhotoNotice(), 5000)" class="mt-3 rounded-[9px] border px-3 py-2.5 text-xs {{ $photoNoticeType === 'error' ? 'border-[#fecaca] bg-[#fef2f2] text-[#b42318]' : 'border-[#a7f3d0] bg-[#ecfdf5] text-[#047857]' }}" role="status" aria-live="polite">{{ $photoNotice }}</div>
                @endif
            </section>
        @endif

        <form id="owner-profile-form" wire:submit="saveProfile" class="divide-y divide-[#edf1f7]">
            <div class="grid grid-cols-[minmax(0,35%)_minmax(0,60%)] justify-between gap-4 py-3 first:pt-0 max-[600px]:grid-cols-1 max-[600px]:gap-1">
                <label for="owner-profile-name" class="text-sm text-[#71819b]">Nama Lengkap</label>
                @if ($editing)<div><input id="owner-profile-name" wire:model="fullName" maxlength="100" autocomplete="name" class="w-full rounded-[9px] border border-[#dce5f2] bg-[#f6f8fc] px-3 py-2 text-sm outline-none focus:border-[#8eafea] focus:bg-white focus:ring-2 focus:ring-[#2864ed]/10">@error('fullName')<small class="text-xs text-red-600">{{ $message }}</small>@enderror</div>@else<strong class="break-words text-sm font-medium">{{ $fullName ?: '—' }}</strong>@endif
            </div>
            <div class="grid grid-cols-[minmax(0,35%)_minmax(0,60%)] justify-between gap-4 py-3 max-[600px]:grid-cols-1 max-[600px]:gap-1">
                <label for="owner-profile-gender" class="text-sm text-[#71819b]">Jenis Kelamin</label>
                @if ($editing)<select id="owner-profile-gender" wire:model="gender" class="w-full rounded-[9px] border border-[#dce5f2] bg-[#f6f8fc] px-3 py-2 text-sm outline-none focus:border-[#8eafea] focus:bg-white"><option value="">Pilih jenis kelamin</option><option value="Laki-laki">Laki-laki</option><option value="Perempuan">Perempuan</option></select>@else<strong class="text-sm font-medium">{{ $gender ?: '—' }}</strong>@endif
                @error('gender')<small class="text-xs text-red-600">{{ $message }}</small>@enderror
            </div>
            <div class="grid grid-cols-[minmax(0,35%)_minmax(0,60%)] justify-between gap-4 py-3 max-[600px]:grid-cols-1 max-[600px]:gap-1">
                <label for="owner-profile-phone" class="text-sm text-[#71819b]">Nomor HP</label>
                @if ($editing)<div><div class="flex overflow-hidden rounded-[9px] border border-[#dce5f2] bg-[#f6f8fc] focus-within:border-[#8eafea]"><span class="border-r border-[#dce5f2] bg-[#eff5ff] px-3 py-2 text-sm text-[#5677b4]">+62</span><input id="owner-profile-phone" wire:model.live="phone" maxlength="13" inputmode="numeric" autocomplete="tel-national" placeholder="812345678" class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2 text-sm outline-none"></div><small class="text-xs text-[#8ca0bd]">Masukkan 8–13 digit mulai angka 8, tanpa 0 atau +62.</small>@error('phone')<small class="block text-xs text-red-600">{{ $message }}</small>@enderror</div>@else<strong class="text-sm font-medium">{{ $phone ? '+62'.$phone : '—' }}</strong>@endif
            </div>
            <div class="grid grid-cols-[minmax(0,35%)_minmax(0,60%)] justify-between gap-4 py-3 max-[600px]:grid-cols-1 max-[600px]:gap-1">
                <label for="owner-profile-address" class="text-sm text-[#71819b]">Alamat</label>
                @if ($editing)<div><textarea id="owner-profile-address" wire:model="address" rows="1" maxlength="255" autocomplete="street-address" class="[field-sizing:content] min-h-10 w-full resize-none overflow-hidden rounded-[9px] border border-[#dce5f2] bg-[#f6f8fc] px-3 py-2 text-sm outline-none [overflow-wrap:anywhere] focus:border-[#8eafea] focus:bg-white"></textarea>@error('address')<small class="text-xs text-red-600">{{ $message }}</small>@enderror</div>@else<strong class="break-words text-sm font-medium">{{ $address ?: '—' }}</strong>@endif
            </div>
            <div class="grid grid-cols-[minmax(0,35%)_minmax(0,60%)] justify-between gap-4 py-3 max-[600px]:grid-cols-1 max-[600px]:gap-1"><span class="text-sm text-[#71819b]">Email Login</span><div><strong class="break-words text-sm font-medium">{{ $profile['email'] }}</strong><small class="block text-xs text-[#8ca0bd]">Email akun yang digunakan untuk masuk.</small></div></div>
            <div class="grid grid-cols-[minmax(0,35%)_minmax(0,60%)] justify-between gap-4 pt-3 max-[600px]:grid-cols-1 max-[600px]:gap-1"><span class="text-sm text-[#71819b]">Jabatan</span><div><strong class="text-sm font-medium">Owner</strong><small class="block text-xs text-[#8ca0bd]">Jabatan akun tidak dapat diubah.</small></div></div>
        </form>
    </section>

    <section class="rounded-[14px] border border-[#e1e8f2] bg-white p-6 shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[600px]:p-4" aria-labelledby="owner-profile-security-title">
        <div class="mb-4 flex items-center justify-between gap-3 border-b border-[#edf1f7] pb-4">
            <div><h2 id="owner-profile-security-title" class="m-0 text-base font-bold">Kredensial Akun</h2><p class="m-0 mt-1 text-sm text-[#71819b]">Kelola kata sandi akun Anda.</p></div>
            @if ($editingPassword)
                <div class="flex shrink-0 gap-2"><button type="button" wire:click="cancelPasswordEdit" class="appearance-none rounded-[9px] border border-[#d8e3f5] bg-white px-3 py-2 text-xs font-semibold text-[#24416e] outline-none hover:bg-[#f1f6ff] focus:outline-none">Batal</button><button type="submit" form="owner-profile-password-form" wire:loading.attr="disabled" class="appearance-none rounded-[9px] border-0 bg-[#2864ed] px-3 py-2 text-xs font-semibold text-white shadow-sm outline-none ring-0 hover:bg-[#1f55d5] focus:outline-none focus:ring-0 disabled:opacity-60">Simpan Password Baru</button></div>
            @else<button type="button" wire:click="beginPasswordEdit" class="rounded-[9px] border border-[#d8e3f5] bg-white px-3 py-2 text-xs font-semibold text-[#24416e] hover:bg-[#f1f6ff]">Edit Password</button>@endif
        </div>
        @if ($editingPassword)
            <form id="owner-profile-password-form" wire:submit="savePassword" x-data="{ showCurrent: false, showNew: false, showConfirm: false, strength(value) { if (!value) return 'Belum diisi'; let score = (value.length >= 8) + (/[A-Za-z]/.test(value)) + (/\d/.test(value)) + (/[^A-Za-z0-9]/.test(value)); return score <= 1 ? 'Lemah' : score === 2 ? 'Sedang' : score === 3 ? 'Baik' : 'Kuat'; } }">
                <div class="grid grid-cols-2 gap-4 max-[750px]:grid-cols-1">
                    @foreach ([['currentPassword', 'Password Saat Ini', 'Masukkan password saat ini', 'showCurrent', 'current-password'], ['newPassword', 'Password Baru', 'Minimal 8 karakter', 'showNew', 'new-password'], ['newPasswordConfirmation', 'Konfirmasi Password Baru', 'Ulangi password baru', 'showConfirm', 'new-password']] as [$field, $label, $placeholder, $visibility, $autocomplete])
                        <div class="flex min-w-0 flex-col gap-2">
                            <label for="owner-profile-{{ $field }}" class="flex items-center justify-between gap-2 text-sm font-semibold text-[#52627b]">
                                <span>{{ $label }}</span>
                                @if ($field === 'newPassword')<span class="text-xs font-normal text-[#778296]">Kekuatan: <strong x-text="strength($wire.newPassword)" :class="strength($wire.newPassword) === 'Lemah' ? 'text-[#d12d36]' : (strength($wire.newPassword) === 'Sedang' ? 'text-[#bd7800]' : (strength($wire.newPassword) === 'Baik' ? 'text-[#087b42]' : (strength($wire.newPassword) === 'Kuat' ? 'text-[#075e36]' : 'text-[#778296]')))" class="font-semibold"></strong></span>@endif
                                @if ($field === 'newPasswordConfirmation')<span x-show="$wire.newPasswordConfirmation && $wire.newPassword === $wire.newPasswordConfirmation" x-cloak class="rounded-full bg-[#dcfce9] px-2.5 py-1 text-xs font-semibold text-[#078344]">✓ Password cocok</span>@endif
                            </label>
                            <div class="flex min-h-11 items-center rounded-[9px] border border-[#dce5f2] bg-[#f6f8fc] pr-2 focus-within:border-[#8eafea] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#2864ed]/10">
                                <input id="owner-profile-{{ $field }}" type="password" :type="{{ $visibility }} ? 'text' : 'password'" wire:model.live="{{ $field }}" autocomplete="{{ $autocomplete }}" maxlength="72" placeholder="{{ $placeholder }}" class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2.5 text-sm outline-none">
                                <button type="button" @click="{{ $visibility }} = !{{ $visibility }}" :aria-label="{{ $visibility }} ? 'Sembunyikan password' : 'Tampilkan password'" class="appearance-none grid h-8 w-8 shrink-0 place-items-center border-0 bg-transparent p-0 text-[#687b99] outline-none ring-0 hover:text-[#2864ed] focus:outline-none focus:ring-0">
                                    <svg x-show="!{{ $visibility }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg x-show="{{ $visibility }}" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.8 15.8 0 0 1-3.1 3.9M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1 0 2-.2 2.9-.5"/></svg>
                                </button>
                            </div>
                            @error($field)<small class="text-xs text-red-600">{{ $message }}</small>@enderror
                            @if ($field === 'newPassword')<small class="text-xs text-[#8ca0bd]">Minimal 8 karakter, mengandung huruf dan angka.</small>@elseif ($field === 'newPasswordConfirmation')<small class="text-xs text-[#8ca0bd]">Masukkan ulang password yang sama persis.</small>@endif
                        </div>
                    @endforeach
                </div>
                <p class="mb-0 mt-4 text-xs text-[#8ca0bd]">Gunakan password saat ini untuk mengonfirmasi perubahan keamanan akun.</p>
            </form>
        @endif
        @if ($passwordNotice)
            <div wire:key="owner-password-notice-{{ md5($passwordNotice) }}" x-data x-init="setTimeout(() => $wire.clearPasswordNotice(), 5000)" class="mt-4 rounded-[9px] border px-3 py-2.5 text-xs {{ $passwordNoticeType === 'error' ? 'border-[#fecaca] bg-[#fef2f2] text-[#b42318]' : 'border-[#a7f3d0] bg-[#ecfdf5] text-[#047857]' }}" role="status" aria-live="polite">{{ $passwordNotice }}</div>
        @endif
    </section>
</div>
