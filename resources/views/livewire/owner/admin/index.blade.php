<div class="mx-auto flex w-full min-w-0 max-w-[1600px] flex-col gap-[15px] text-[#172033]" wire:keydown.escape.window="cancelDelete">
    <header class="mb-[19px] flex items-start justify-between gap-[18px] max-[700px]:mb-2 max-[700px]:flex-col">
        <div>
            <h1 class="mt-0 mb-1.5 text-[25px] font-bold text-[#172033] max-[700px]:text-[21px]">Kelola Admin</h1>
            <p class="m-0 text-[13px] text-[#71819b]">Kelola informasi dan status admin yang terdaftar.</p>
        </div>
        <a href="{{ route('owner.admin.tambah') }}" class="inline-flex min-h-10 shrink-0 items-center justify-center gap-[9px] rounded-[9px] bg-[#2864ed] px-[17px] text-xs font-semibold text-white no-underline shadow-[0_2px_4px_rgb(37_99_235_/_12%)] hover:bg-[#1d4ed8]">
            <span class="text-[22px] font-normal leading-none">+</span>Tambah Admin
        </a>
    </header>

    @if (session('success'))
        <div class="rounded-[10px] border border-[#a7f3d0] bg-[#ecfdf5] px-[15px] py-3 text-[13px] text-[#047857]" x-data="{ visible: true }" x-init="setTimeout(() => visible = false, 5000)" x-show="visible" x-transition.opacity.duration.300ms role="status" aria-live="polite">{{ session('success') }}</div>
    @endif

    <div class="flex items-center justify-between gap-4 max-[700px]:flex-col max-[700px]:items-stretch">
        <label class="flex h-[39px] w-[min(320px,100%)] items-center gap-[9px] rounded-[11px] border border-[#dce4f0] bg-white px-3 focus-within:border-[#2864ed] focus-within:shadow-[0_0_0_3px_rgb(40_100_237_/_8%)] max-[700px]:w-full">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-[17px] w-[17px] shrink-0 text-[#8ca0bd]"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama admin..." aria-label="Cari nama admin" class="h-full w-full min-w-0 border-0 bg-transparent p-0 font-sans text-xs text-[#334155] outline-none placeholder:text-[#8ca0bd]" />
        </label>

        <div class="flex items-center gap-[3px] rounded-xl border border-[#e2e8f0] bg-[#f1f5f9] p-1 max-[700px]:w-full" role="group" aria-label="Filter status akun">
            @foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $value => $label)
                <button type="button" wire:click="setStatusFilter('{{ $value }}')" wire:loading.attr="disabled" aria-pressed="{{ $statusFilter === $value ? 'true' : 'false' }}" @class([
                    'min-w-[68px] rounded-lg border-0 px-3 py-2 font-sans text-[11px] transition-colors max-[700px]:flex-1',
                    'bg-transparent text-[#475569]' => $statusFilter !== $value,
                    'bg-white text-[#1d4ed8] shadow-[0_1px_3px_rgb(15_23_42_/_7%)]' => $statusFilter === $value,
                ])>{{ $label }}</button>
            @endforeach
        </div>
    </div>

    @php($admins = $this->admins)
    <section class="min-w-0 overflow-hidden rounded-2xl border border-[#e0e8f4] bg-white shadow-[0_2px_3px_rgb(15_23_42_/_3%)]" aria-label="Daftar admin">
        <div class="w-full overflow-x-auto">
            <table class="w-full min-w-[850px] border-collapse text-left">
                <thead class="bg-[#f8fafc]"><tr>
                    @foreach (['ADMIN', 'ID-SLOT FINGERPRINT', 'JABATAN', 'EMAIL', 'STATUS', 'AKSI'] as $heading)
                        <th scope="col" class="whitespace-nowrap border-b border-[#e1e8f2] px-5 py-[15px] text-center text-[10px] font-semibold tracking-[0.04em] text-[#8a9bb5]">{{ $heading }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @forelse ($admins as $admin)
                        <tr wire:key="admin-{{ $admin['id'] }}" class="border-b border-[#edf1f7] last:border-b-0 hover:bg-[#fbfcff]">
                            <td class="whitespace-nowrap px-5 py-[15px]"><div class="flex items-center gap-3">
                                <span @class(['flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-full text-[11px] font-bold', 'bg-[#ede9fe] text-[#7c3aed]' => $loop->iteration % 2 === 0, 'bg-[#dbeafe] text-[#1d4ed8]' => $loop->iteration % 2 !== 0])>{{ $admin['initials'] }}</span>
                                <strong class="text-xs font-semibold text-[#172033]">{{ $admin['name'] }}</strong>
                            </div></td>
                            <td class="whitespace-nowrap px-5 py-[15px] text-xs text-[#40506a]">{{ $admin['fingerprint_slot'] ?? 'Belum dialokasikan' }}</td>
                            <td class="whitespace-nowrap px-5 py-[15px] text-xs text-[#40506a]">{{ $admin['position'] }}</td>
                            <td class="whitespace-nowrap px-5 py-[15px] text-xs text-[#647b9e]">{{ $admin['email'] }}</td>
                            <td class="whitespace-nowrap px-5 py-[15px] text-xs">
                                @if ($admin['status_key'] === 'aktif')
                                    <span class="inline-flex min-w-[74px] items-center justify-center rounded-[6px] border border-[#a7f3d0] bg-[#ecfdf5] px-[10px] py-1 text-[11px] font-medium leading-tight text-[#059669]">Aktif</span>
                                @else
                                    <span class="inline-flex min-w-[74px] items-center justify-center rounded-[6px] border border-[#e2e8f0] bg-[#f1f5f9] px-[10px] py-1 text-[11px] font-medium leading-tight text-[#475569]">Nonaktif</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-[15px] text-center"><div class="flex items-center justify-center gap-2">
                                <a href="{{ route('owner.admin.detail', ['adminId' => $admin['id']]) }}" class="inline-flex items-center justify-center gap-[7px] rounded-lg bg-[#eff6ff] px-[11px] py-[7px] text-[11px] font-semibold text-[#1458f5] no-underline hover:bg-[#dbeafe]">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-[17px] w-[17px]"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>Detail
                                </a>
                                <button type="button" wire:click="confirmDelete({{ $admin['id'] }})" aria-label="Hapus akun admin {{ $admin['name'] }}" title="Hapus Admin" class="inline-grid h-8 w-[34px] place-items-center rounded-lg border border-[#fee2e2] bg-[#fff5f5] p-0 text-[#dc2626] transition hover:-translate-y-px hover:border-[#fecaca] hover:bg-[#fee2e2] hover:text-[#b91c1c]">
                                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-[17px] w-[17px]"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg>
                                </button>
                            </div></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-[26px] text-center text-xs text-[#71819b]">Tidak ada akun admin yang sesuai dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @php($total = $admins->total())
        @php($first = $total > 0 ? $admins->firstItem() : 0)
        @php($last = $total > 0 ? $admins->lastItem() : 0)
        <footer class="flex items-center justify-between gap-[14px] border-t border-[#edf1f7] px-[23px] py-[14px] max-[700px]:flex-col max-[700px]:items-start max-[700px]:px-4">
            <span class="text-[11px] text-[#71819b]">Menampilkan {{ $first }}–{{ $last }} dari {{ $total }} akun admin</span>
            <nav class="flex items-center gap-[5px] max-[700px]:flex-wrap" aria-label="Navigasi halaman admin">
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($admins->onFirstPage() || $total === 0) aria-label="Halaman sebelumnya" class="h-[33px] rounded-lg border border-transparent px-[9px] text-[11px] text-[#475569] disabled:border-[#e7ebf2] disabled:text-[#b9c4d5]">Sebelumnya</button>
                @foreach ($this->paginationPages as $page)
                    @if ($page === '…')
                        <span aria-hidden="true" class="px-[3px] text-xs text-[#71819b]">…</span>
                    @else
                        <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled" @if ($page === $admins->currentPage()) aria-current="page" @endif @class(['h-[33px] min-w-8 rounded-lg border border-transparent px-[9px] text-[11px] focus-visible:outline-2 focus-visible:outline-[#2864ed] focus-visible:outline-offset-2', 'bg-[#2864ed] text-white' => $page === $admins->currentPage(), 'text-[#475569]' => $page !== $admins->currentPage()]) aria-label="Halaman {{ $page }}">{{ $page }}</button>
                    @endif
                @endforeach
                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled(! $admins->hasMorePages() || $total === 0) aria-label="Halaman berikutnya" class="h-[33px] rounded-lg border border-[#dce3ed] px-[9px] text-[11px] text-[#475569] disabled:border-[#e7ebf2] disabled:text-[#b9c4d5]">Berikutnya</button>
            </nav>
        </footer>
    </section>

    @if ($deleteAdminId !== null)
        <div class="owner-admin-delete-modal fixed inset-0 z-[99990] grid place-items-center p-5">
            <button type="button" wire:click="cancelDelete" aria-label="Tutup dialog hapus" class="absolute inset-0 border-0 bg-[rgb(15_23_42_/_58%)] p-0 backdrop-blur-[3px]"></button>
            <section class="relative w-full max-w-[430px] rounded-[18px] border border-[#e5eaf2] bg-white p-7 shadow-[0_24px_70px_rgb(15_23_42_/_24%)]" role="dialog" aria-modal="true" aria-labelledby="owner-admin-delete-title" aria-describedby="owner-admin-delete-description">
                <div class="mb-[17px] grid h-[50px] w-[50px] place-items-center rounded-[15px] bg-[#fff1f2] text-[#dc2626]" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg></div>
                <h2 id="owner-admin-delete-title" class="mt-0 mb-[10px] text-[21px] font-bold text-[#172033]">Hapus akun Admin?</h2>
                <p id="owner-admin-delete-description" class="mt-0 mb-[25px] text-sm leading-[1.65] text-[#52627b]">Akun <strong class="text-[#26364f]">{{ $deleteAdminName }}</strong> akan dihapus permanen. Profil karyawan dan riwayat presensinya tetap disimpan sebagai arsip. Tindakan ini tidak dapat dibatalkan.</p>
                <form method="POST" action="{{ route('owner.admin.destroy', ['adminId' => $deleteAdminId]) }}">
                    @csrf
                    @method('DELETE')
                    <div class="flex justify-end gap-[10px]">
                        <button type="button" wire:click="cancelDelete" class="inline-flex min-h-[42px] items-center justify-center rounded-[9px] border border-[#dbe4f1] bg-white px-4 text-[13px] font-semibold text-[#334155] hover:bg-[#f8fafc]">Batal</button>
                        <button type="submit" class="inline-flex min-h-[42px] items-center justify-center gap-2 rounded-[9px] border border-[#dc2626] bg-[#dc2626] px-4 text-[13px] font-semibold text-white hover:border-[#b91c1c] hover:bg-[#b91c1c]">
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-[17px] w-[17px]"><path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"/></svg>Ya, Hapus
                        </button>
                    </div>
                </form>
            </section>
        </div>
    @endif
</div>
