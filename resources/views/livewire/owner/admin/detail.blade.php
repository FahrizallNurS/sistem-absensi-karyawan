<div class="mx-auto flex w-full min-w-0 max-w-[1600px] flex-col gap-[15px] text-[#172033]" wire:keydown.escape.window="closeConfirmations">
    @php($admin = $this->admin)
    <nav class="mb-[-3px]">
        <a href="{{ route('owner.admin') }}" class="inline-flex min-h-9 items-center justify-center gap-2 rounded-[9px] border border-[#d8e3f5] bg-white px-[13px] py-2 text-xs font-semibold leading-[1.2] text-[#24416e] no-underline hover:border-[#bdd1f5] hover:bg-[#f1f6ff]"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-3.5 w-3.5"><path d="m15 18-6-6 6-6"/><path d="M20 12H9"/></svg>Kembali</a>
    </nav>

    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="mt-0 mb-1.5 text-[25px] font-bold text-[#172033] max-[600px]:text-[21px]">Detail Admin</h1>
            <p class="m-0 text-[13px] text-[#71819b]">Lihat informasi dan kelola data akun administrator.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isEditing)
                <button type="button" wire:click="cancelEditing" class="inline-flex min-h-9 items-center justify-center rounded-[9px] border border-[#d8e3f5] bg-white px-[13px] py-2 text-xs font-semibold text-[#24416e] hover:bg-[#f1f6ff]">Batal</button>
                <button type="submit" form="owner-admin-details-form" wire:loading.attr="disabled" wire:target="saveChanges" class="inline-flex min-h-9 items-center justify-center rounded-[9px] border-0 bg-[#2864ed] px-[14px] py-2 text-xs font-semibold text-white hover:bg-[#1f55d5] disabled:opacity-60">
                    <span wire:loading.remove wire:target="saveChanges">Simpan Perubahan</span>
                    <span wire:loading wire:target="saveChanges">Menyimpan...</span>
                </button>
            @else
                <button type="button" wire:click="startEditing" class="inline-flex min-h-9 items-center justify-center gap-2 rounded-[9px] border border-[#d8e3f5] bg-white px-[13px] py-2 text-xs font-semibold text-[#24416e] hover:bg-[#f1f6ff]">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4L16.5 3.5z"/></svg>
                    Edit Data Admin
                </button>
            @endif
        </div>
    </header>

    @if (session('admin_details_success'))
        <div class="rounded-[9px] border border-[#a7f3d0] bg-[#ecfdf5] px-3 py-[10px] text-xs leading-[1.5] text-[#047857]" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 5000)" x-show="visible" x-transition.opacity.duration.300ms role="status" aria-live="polite">{{ session('admin_details_success') }}</div>
    @endif

    <section class="flex items-center gap-[18px] rounded-[14px] border border-[#e1e8f2] bg-white p-6 shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[600px]:flex-wrap max-[600px]:gap-[13px] max-[600px]:p-[18px]" aria-label="Profil admin">
        <div class="flex h-[62px] w-[62px] shrink-0 items-center justify-center rounded-full bg-[#dbeafe] text-lg font-bold text-[#1d4ed8] max-[600px]:h-[52px] max-[600px]:w-[52px]">{{ $admin['initials'] }}</div>
        <div class="min-w-0">
            <h2 class="m-0 mb-[5px] text-[25px] font-semibold text-[#111827] [overflow-wrap:anywhere] max-[600px]:text-[21px]">{{ $admin['name'] }}</h2>
            <p class="m-0 mb-[5px] text-sm text-[#64748b]">{{ $admin['position'] }}</p>
            <small class="text-[11px] text-[#8ca0bd]">ID-Slot Fingerprint: {{ $admin['fingerprint_slot'] ?? 'Belum dialokasikan' }}</small>
        </div>
        @if ($admin['status_key'] === 'aktif')
            <span class="ml-auto inline-flex min-w-[74px] items-center justify-center rounded-[6px] border border-[#a7f3d0] bg-[#ecfdf5] px-[10px] py-1 text-[11px] font-medium leading-tight text-[#059669] max-[600px]:ml-0">Aktif</span>
        @else
            <span class="ml-auto inline-flex min-w-[74px] items-center justify-center rounded-[6px] border border-[#e2e8f0] bg-[#f1f5f9] px-[10px] py-1 text-[11px] font-medium leading-tight text-[#475569] max-[600px]:ml-0">Nonaktif</span>
        @endif
    </section>

    <form id="owner-admin-details-form" wire:submit="saveChanges" novalidate>
        <div class="grid grid-cols-2 items-stretch gap-[14px] max-[850px]:grid-cols-1">
            <section class="min-w-0 rounded-[14px] border border-[#e1e8f2] bg-white p-6 shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[600px]:px-[15px] max-[600px]:py-[18px]">
                <h2 class="mt-0 mb-[10px] border-b border-[#edf1f7] pb-[14px] text-[15px] font-bold text-[#172033]">Informasi Admin</h2>
                <x-profil.field label="Nama Lengkap" field="name" :max-length="100" :value="$admin['name']" :editing="$isEditing" class="!py-1 items-center [&>label]:!pt-0 [&>div>p]:!py-0 md:!grid-cols-[40%_minmax(0,1fr)]" />
                <x-profil.field label="Jenis Kelamin" field="gender" type="gender" :value="$admin['gender']" :editing="$isEditing" class="!py-1 items-center [&>label]:!pt-0 [&>div>p]:!py-0 md:!grid-cols-[40%_minmax(0,1fr)]" />

                <div class="grid items-center gap-2 border-b border-slate-100 py-1 last:border-b-0 md:grid-cols-[40%_minmax(0,1fr)] md:gap-4">
                    <label @if ($isEditing) for="admin-phone" @endif class="text-sm font-medium text-slate-500">Nomor HP</label>
                    <div class="min-w-0">
                        @if ($isEditing)
                            <div class="flex overflow-hidden rounded-xl border border-slate-200 bg-white focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100">
                                <span class="flex items-center border-r border-slate-200 bg-blue-50 px-4 text-sm font-medium text-slate-600">+62</span>
                                <input id="admin-phone" type="tel" inputmode="numeric" maxlength="13" wire:model.live.debounce.300ms="form.phone" placeholder="812345678" class="min-w-0 flex-1 border-0 bg-transparent px-4 py-2.5 text-sm text-slate-900 outline-none" />
                            </div>
                            @error('form.phone')<p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                        @else
                            <p class="break-words text-sm font-semibold text-slate-900">{{ $admin['phone'] }}</p>
                        @endif
                    </div>
                </div>

                <x-profil.field label="Jabatan" :value="$admin['position']" class="!py-1 items-center [&>label]:!pt-0 [&>div>p]:!py-0 md:!grid-cols-[40%_minmax(0,1fr)]" />
                <x-profil.field label="Alamat" field="address" type="textarea" :max-length="255" :value="$admin['address']" :editing="$isEditing" class="!py-1 items-center [&>label]:!pt-0 [&>div>p]:!py-0 md:!grid-cols-[40%_minmax(0,1fr)]" />
                <x-profil.field label="ID-Slot Fingerprint" :value="$admin['fingerprint_slot'] ?? 'Belum dialokasikan'" class="!py-1 items-center [&>label]:!pt-0 [&>div>p]:!py-0 md:!grid-cols-[40%_minmax(0,1fr)]" />
                <x-profil.field label="Kantor" value="CROG International" class="!py-1 items-center [&>label]:!pt-0 [&>div>p]:!py-0 md:!grid-cols-[40%_minmax(0,1fr)]" />
            </section>

            <section class="min-w-0 rounded-[14px] border border-[#e1e8f2] bg-white p-6 shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[600px]:px-[15px] max-[600px]:py-[18px]">
                <h2 class="mt-0 mb-[10px] border-b border-[#edf1f7] pb-[14px] text-[15px] font-bold text-[#172033]">Informasi Akun</h2>
                <x-profil.field label="Email Login" field="email" type="email" :max-length="100" :value="$admin['email']" :editing="$isEditing" class="!py-1 items-center [&>label]:!pt-0 [&>div>p]:!py-0 [&>div>p]:text-right md:!grid-cols-[40%_minmax(0,1fr)]" />
                <x-profil.field label="Role" value="Admin" class="!py-1 items-center [&>label]:!pt-0 [&>div>p]:!py-0 [&>div>p]:text-right md:!grid-cols-[40%_minmax(0,1fr)]" />
                <div class="grid items-center gap-2 py-1 md:grid-cols-[40%_minmax(0,1fr)] md:gap-4">
                    <span class="text-sm font-medium text-slate-500">Status Akun</span>
                    <span class="text-right">
                        @if ($admin['status_key'] === 'aktif')<span class="inline-flex min-w-[74px] justify-center rounded-[6px] border border-[#a7f3d0] bg-[#ecfdf5] px-[10px] py-1 text-[11px] text-[#059669]">Aktif</span>
                        @else<span class="inline-flex min-w-[74px] justify-center rounded-[6px] border border-[#e2e8f0] bg-[#f1f5f9] px-[10px] py-1 text-[11px] text-[#475569]">Nonaktif</span>@endif
                    </span>
                </div>
            </section>
        </div>
    </form>

    <section class="w-full rounded-[14px] border border-[#e1e8f2] bg-white p-6 shadow-[0_2px_3px_rgb(15_23_42_/_3%)] max-[600px]:px-[15px] max-[600px]:py-[18px]" aria-labelledby="owner-admin-documents-title">
        <h2 id="owner-admin-documents-title" class="mt-0 mb-3 border-b border-[#edf1f7] pb-[14px] text-[15px] font-bold text-[#172033]">Dokumen Pendukung</h2>
        @if (session('admin_document_success'))<div class="mb-3 rounded-[9px] border border-[#a7f3d0] bg-[#ecfdf5] px-3 py-[10px] text-xs leading-[1.5] text-[#047857]" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 5000)" x-show="visible" x-transition.opacity.duration.300ms role="status">{{ session('admin_document_success') }}</div>@endif
        @error('file')<div class="mb-3 rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3 py-[10px] text-xs leading-[1.5] text-[#b42318]" role="alert">{{ $message }}</div>@enderror

        <div class="grid gap-[10px]">
            @foreach ($this->adminDocuments as $type => $document)
                <article wire:key="admin-document-{{ $type }}" class="flex min-w-0 items-center gap-[14px] rounded-xl border border-[#e8edf5] bg-[#fbfcfe] p-3 max-[600px]:flex-wrap max-[600px]:items-start">
                    <div class="grid h-[62px] w-[58px] shrink-0 place-items-center overflow-hidden rounded-lg border border-[#e0e8f5] bg-[#edf3ff] text-[#5677b4]">
                        @if ($document['available'] && $document['is_image'])
                            <img src="{{ $document['view_url'] }}" alt="" loading="lazy" class="h-full w-full object-cover" />
                        @else
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" class="h-[26px] w-[26px]"><path d="M6 3.75h8l4.25 4.5v12H6z"/><path d="M14 3.75v4.5h4.25M9 13h6M9 16.5h6"/></svg>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        <h3 class="m-0 mb-1 text-[13px] font-semibold text-[#172033]">{{ $document['label'] }}</h3>
                        <p class="m-0 break-words text-[11px] text-[#71819b]">{{ $document['available'] ? $document['filename'] : 'Belum ada dokumen' }}</p>
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center justify-end gap-2 max-[600px]:w-full max-[600px]:justify-start max-[600px]:pl-[72px]">
                        @if ($document['available'])
                            <button type="button" wire:click="openDocument('{{ $type }}')" class="inline-flex min-h-9 items-center justify-center rounded-lg border border-[#d7e1f2] bg-white px-[13px] text-[11px] font-semibold text-[#155eef] hover:border-[#a9c4f8] hover:bg-[#f5f8ff]">Lihat</button>
                            <a href="{{ $document['download_url'] }}" class="inline-flex min-h-9 items-center justify-center rounded-lg border border-[#d7e1f2] bg-white px-[13px] text-[11px] font-semibold text-[#155eef] no-underline hover:border-[#a9c4f8] hover:bg-[#f5f8ff]">Unduh</a>
                        @endif
                        <form action="{{ $document['update_url'] }}" method="POST" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input id="admin-document-{{ $type }}" class="sr-only" type="file" name="file" accept="{{ $document['accept'] }}" required onchange="this.form.requestSubmit()" />
                            <label for="admin-document-{{ $type }}" class="inline-flex min-h-9 cursor-pointer items-center justify-center rounded-lg border border-[#2563eb] bg-[#2563eb] px-[13px] text-[11px] font-semibold text-white hover:border-[#1d4ed8] hover:bg-[#1d4ed8]">{{ $document['available'] ? 'Ganti File' : 'Tambah File' }}</label>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section class="flex items-center justify-between gap-5 rounded-[14px] border border-[#e1e8f2] bg-white px-6 py-5 max-[600px]:flex-col max-[600px]:items-stretch max-[600px]:p-[18px]">
        <div>
            <h2 class="m-0 mb-[5px] text-sm font-bold text-[#172033]">Password Admin</h2>
            <p class="m-0 text-xs leading-[1.6] text-[#71819b]">Atur ulang kata sandi akun administrator.</p>
            @if (session('admin_password_reset_success'))
                <div class="mt-3 flex items-start gap-2 rounded-[9px] border border-[#a7f3d0] bg-[#ecfdf5] px-3 py-[10px] text-xs leading-[1.5] text-[#047857]" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 5000)" x-show="visible" x-transition.opacity.duration.300ms role="status" aria-live="polite">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mt-px h-4 w-4 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/></svg>
                    <span>{{ session('admin_password_reset_success') }}</span>
                </div>
            @endif
        </div>
        <button type="button" wire:click="openPasswordResetConfirmation" class="inline-flex min-h-[39px] min-w-[150px] items-center justify-center rounded-[9px] border border-[#2563eb] bg-[#2563eb] px-[14px] py-[9px] text-xs font-semibold text-white transition-colors hover:border-[#1d4ed8] hover:bg-[#1d4ed8] max-[600px]:w-full">Reset Password</button>
    </section>

    <section class="flex items-center justify-between gap-5 rounded-[14px] border border-[#e1e8f2] bg-white px-6 py-5 max-[600px]:flex-col max-[600px]:items-stretch max-[600px]:p-[18px]">
        <div>
            <h2 class="m-0 mb-[5px] text-sm font-bold text-[#172033]">Status Akun Admin</h2>
            <p class="m-0 text-xs leading-[1.6] text-[#71819b]">{{ $admin['status_key'] === 'aktif' ? 'Akun admin ini berstatus aktif.' : 'Akun admin ini berstatus nonaktif.' }}</p>
            @if (session('admin_status_success'))
                <div class="mt-3 flex items-start gap-2 rounded-[9px] border border-[#a7f3d0] bg-[#ecfdf5] px-3 py-[10px] text-xs leading-[1.5] text-[#047857]" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 5000)" x-show="visible" x-transition.opacity.duration.300ms role="status" aria-live="polite">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="mt-px h-4 w-4 shrink-0"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6"/></svg>
                    <span>{{ session('admin_status_success') }}</span>
                </div>
            @endif
            @error('is_active')<p class="mt-2 mb-0 text-xs text-[#b91c1c]" role="alert">{{ $message }}</p>@enderror
        </div>
        <button type="button" wire:click="openStatusConfirmation" @class([
            'inline-flex min-h-[39px] min-w-[150px] items-center justify-center rounded-[9px] border px-[14px] py-[9px] text-xs font-semibold transition-colors max-[600px]:w-full',
            'border-[#fecaca] bg-[#fff1f2] text-[#b91c1c] hover:bg-[#ffe4e6]' => $admin['status_key'] === 'aktif',
            'border-[#a7f3d0] bg-[#ecfdf5] text-[#047857] hover:bg-[#d1fae5]' => $admin['status_key'] === 'nonaktif',
        ])>{{ $admin['status_key'] === 'aktif' ? 'Nonaktifkan Admin' : 'Aktifkan Admin' }}</button>
    </section>

    @if ($statusConfirmationOpen)
        @php($willActivate = $admin['status_key'] !== 'aktif')
        <div class="owner-admin-status-confirm-modal fixed inset-0 z-[99990] grid place-items-center p-5 max-[480px]:p-4">
            <button type="button" wire:click="closeStatusConfirmation" aria-label="Tutup dialog konfirmasi" class="absolute inset-0 border-0 bg-[rgb(15_23_42_/_58%)] p-0 backdrop-blur-[3px]"></button>
            <section @class([
                'relative w-full max-w-[430px] rounded-[18px] border border-[#e5eaf2] bg-white p-7 shadow-[0_24px_70px_rgb(15_23_42_/_24%)] max-[480px]:rounded-2xl max-[480px]:p-[23px]',
            ]) role="dialog" aria-modal="true" aria-labelledby="admin-status-confirm-title" aria-describedby="admin-status-confirm-description">
                <div @class(['mb-[17px] grid h-[50px] w-[50px] place-items-center rounded-[15px]', 'bg-[#ecfdf5] text-[#059669]' => $willActivate, 'bg-[#fff1f2] text-[#dc2626]' => ! $willActivate]) aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-[25px] w-[25px]"><path d="M12 2v10m7.07-7.07a10 10 0 1 1-14.14 0"/></svg></div>
                <h2 id="admin-status-confirm-title" class="mt-0 mb-[10px] text-[21px] font-bold text-[#172033] max-[480px]:text-[19px]">{{ $willActivate ? 'Aktifkan akun Admin?' : 'Nonaktifkan akun Admin?' }}</h2>
                <p id="admin-status-confirm-description" class="mt-0 mb-6 text-sm leading-[1.65] text-[#52627b]">{{ $willActivate ? "Akun {$admin['name']} akan dapat digunakan kembali untuk masuk ke sistem." : "Akun {$admin['name']} tidak dapat digunakan untuk masuk sampai diaktifkan kembali." }}</p>
                <form method="POST" action="{{ route('owner.admin.status', ['adminId' => $admin['id']]) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $willActivate ? 1 : 0 }}" />
                    <div class="flex justify-end gap-[10px] max-[480px]:gap-2">
                        <button type="button" wire:click="closeStatusConfirmation" class="inline-flex min-h-[42px] items-center justify-center rounded-[9px] border border-[#dbe4f1] bg-white px-4 text-[13px] font-semibold text-[#334155] hover:bg-[#f8fafc]">Batal</button>
                        <button type="submit" @class([
                            'inline-flex min-h-[42px] items-center justify-center rounded-[9px] border px-4 text-[13px] font-semibold text-white',
                            'border-[#059669] bg-[#059669] hover:border-[#047857] hover:bg-[#047857]' => $willActivate,
                            'border-[#dc2626] bg-[#dc2626] hover:border-[#b91c1c] hover:bg-[#b91c1c]' => ! $willActivate,
                        ])>Ya, {{ $willActivate ? 'Aktifkan' : 'Nonaktifkan' }} Admin</button>
                    </div>
                </form>
            </section>
        </div>
    @endif

    @if ($passwordResetConfirmationOpen)
        <div class="fixed inset-0 z-[99991] grid place-items-center p-5 max-[480px]:p-4">
            <button type="button" wire:click="closePasswordResetConfirmation" aria-label="Tutup dialog reset password" class="absolute inset-0 border-0 bg-[rgb(15_23_42_/_58%)] p-0 backdrop-blur-[3px]"></button>
            <section class="relative w-full max-w-[460px] rounded-[18px] border border-[#e5eaf2] bg-white p-7 shadow-[0_24px_70px_rgb(15_23_42_/_24%)] max-[480px]:rounded-2xl max-[480px]:p-[23px]" role="dialog" aria-modal="true" aria-labelledby="admin-password-reset-title" aria-describedby="admin-password-reset-description">
                <div class="mb-[17px] grid h-[50px] w-[50px] place-items-center rounded-[15px] bg-[#eff6ff] text-[#2563eb]" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-[25px] w-[25px]"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><path d="M12 14v3"/></svg></div>
                <h2 id="admin-password-reset-title" class="mt-0 mb-[10px] text-[21px] font-bold text-[#172033] max-[480px]:text-[19px]">Reset password Admin?</h2>
                <p id="admin-password-reset-description" class="mt-0 mb-5 text-sm leading-[1.65] text-[#52627b]">Password akun {{ $admin['name'] }} akan diganti. Kedua kolom sudah terisi password default dan dapat diedit sebelum menyimpan.</p>
                @if (session('admin_password_reset_error'))
                    <div class="mb-4 rounded-[9px] border border-[#fecaca] bg-[#fef2f2] px-3 py-[10px] text-xs leading-[1.5] text-[#b42318]" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 5000)" x-show="visible" x-transition.opacity.duration.300ms role="alert" aria-live="assertive">{{ session('admin_password_reset_error') }}</div>
                @endif
                <label for="admin-reset-password" class="mb-2 block text-xs font-semibold text-[#334155]">Password baru</label>
                <div class="flex overflow-hidden rounded-[9px] border border-[#dbe4f1] bg-[#f8fafc] focus-within:border-[#8bb2ff] focus-within:ring-2 focus-within:ring-blue-100">
                    <input id="admin-reset-password" type="{{ $passwordResetVisible ? 'text' : 'password' }}" wire:model="resetPasswordValue" autocomplete="new-password" class="min-w-0 flex-1 border-0 bg-transparent px-3 py-3 text-sm text-[#172033] outline-none" />
                    <button type="button" wire:click="togglePasswordResetVisibility" class="grid w-11 shrink-0 place-items-center border-0 bg-transparent text-[#64748b]" aria-label="{{ $passwordResetVisible ? 'Sembunyikan password' : 'Lihat password' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/>@if($passwordResetVisible)<path d="m3 3 18 18"/>@endif</svg>
                    </button>
                </div>
                <p class="m-0 mt-2 text-[11px] text-[#71819b]">Minimal 8 karakter, mengandung huruf dan angka.</p>
                @error('resetPasswordValue')<p class="mt-2 mb-0 text-xs text-[#b91c1c]" role="alert">{{ $message }}</p>@enderror
                <label for="admin-reset-password-confirmation" class="mt-4 mb-2 block text-xs font-semibold text-[#334155]">Konfirmasi password baru</label>
                <div class="flex overflow-hidden rounded-[9px] border border-[#dbe4f1] bg-[#f8fafc] focus-within:border-[#8bb2ff] focus-within:ring-2 focus-within:ring-blue-100">
                    <input id="admin-reset-password-confirmation" type="{{ $passwordResetConfirmationVisible ? 'text' : 'password' }}" wire:model="resetPasswordConfirmation" autocomplete="new-password" class="min-w-0 flex-1 border-0 bg-transparent px-3 py-3 text-sm text-[#172033] outline-none" />
                    <button type="button" wire:click="togglePasswordResetConfirmationVisibility" class="grid w-11 shrink-0 place-items-center border-0 bg-transparent text-[#64748b]" aria-label="{{ $passwordResetConfirmationVisible ? 'Sembunyikan konfirmasi password' : 'Lihat konfirmasi password' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-5 w-5" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/>@if($passwordResetConfirmationVisible)<path d="m3 3 18 18"/>@endif</svg>
                    </button>
                </div>
                @error('resetPasswordConfirmation')<p class="mt-2 mb-0 text-xs text-[#b91c1c]" role="alert">{{ $message }}</p>@enderror
                <div class="mt-6 flex justify-end gap-[10px] max-[480px]:gap-2">
                    <button type="button" wire:click="closePasswordResetConfirmation" class="inline-flex min-h-[42px] items-center justify-center rounded-[9px] border border-[#dbe4f1] bg-white px-4 text-[13px] font-semibold text-[#334155] hover:bg-[#f8fafc]">Batal</button>
                    <button type="button" wire:click="resetAdminPassword" wire:loading.attr="disabled" wire:target="resetAdminPassword" class="inline-flex min-h-[42px] items-center justify-center rounded-[9px] border border-[#2563eb] bg-[#2563eb] px-4 text-[13px] font-semibold text-white hover:border-[#1d4ed8] hover:bg-[#1d4ed8] disabled:opacity-60"><span wire:loading.remove wire:target="resetAdminPassword">Ya, Reset Password</span><span wire:loading wire:target="resetAdminPassword">Menyimpan...</span></button>
                </div>
            </section>
        </div>
    @endif

    @if ($this->previewDocument)
        @php($documentPreview = $this->previewDocument)
        <div class="owner-admin-document-preview-modal fixed inset-0 z-[2000] flex items-center justify-center p-6 text-[#172033] max-[600px]:p-3">
            <div class="absolute inset-0 bg-[rgb(15_23_42_/_66%)]" aria-hidden="true"></div>
            <section wire:key="admin-document-preview-{{ $previewDocumentType }}" class="relative z-[1] flex max-h-[min(90vh,900px)] w-full max-w-[1100px] flex-col overflow-hidden rounded-2xl border border-[#dbe3ef] bg-white shadow-[0_24px_70px_rgb(0_0_0_/_28%)]" role="dialog" aria-modal="true" aria-labelledby="admin-document-preview-title" aria-describedby="admin-document-preview-filename">
                <header class="flex items-start justify-between gap-4 border-b border-[#e8edf5] px-5 py-[18px] max-[600px]:p-[14px]">
                    <div class="min-w-0"><h2 id="admin-document-preview-title" class="m-0 text-[17px] font-bold leading-[1.4] text-[#172033]">{{ $documentPreview['label'] }}</h2><p id="admin-document-preview-filename" class="mt-[5px] mb-0 break-all text-[13px] text-[#687994]">{{ $documentPreview['filename'] }}</p></div>
                    <button type="button" wire:click="closeDocumentPreview" aria-label="Tutup pratinjau" class="inline-flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-[9px] border border-[#dce4ef] bg-white text-2xl leading-none text-[#475569] hover:border-[#b8c8df] hover:bg-[#f3f6fb]">×</button>
                </header>
                <div class="flex min-h-[180px] items-center justify-center overflow-auto bg-[#f3f6fb] p-5 max-[600px]:p-3">
                    @if ($documentPreview['is_image'])
                        <img src="{{ $documentPreview['view_url'] }}" alt="Pratinjau {{ $documentPreview['label'] }} — {{ $documentPreview['filename'] }}" class="block max-h-[calc(90vh-145px)] max-w-full rounded bg-white object-contain max-[600px]:max-h-[calc(90vh-125px)]" />
                    @else
                        <iframe src="{{ $documentPreview['view_url'] }}" title="Pratinjau PDF {{ $documentPreview['label'] }}" class="h-[min(72vh,760px)] w-full rounded-lg border border-[#dce4ef] bg-white max-[600px]:h-[74vh]"></iframe>
                    @endif
                </div>
            </section>
        </div>
    @endif
</div>
