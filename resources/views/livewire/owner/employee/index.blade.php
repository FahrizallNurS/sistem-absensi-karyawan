<div class="mx-auto flex w-full min-w-0 max-w-[1600px] flex-col gap-4 text-[#172033]">
    <header>
        <h1 class="mt-0 mb-1.5 text-[25px] font-bold leading-tight text-[#172033] max-[700px]:text-[21px]">Data Karyawan</h1>
        <p class="m-0 text-[13px] text-[#71819b]">Informasi dan status karyawan yang terdaftar.</p>
    </header>

    @include('livewire.owner.employee.partials.tabs', ['active' => 'employees'])

    <div class="flex items-center justify-between gap-4 max-[700px]:flex-col max-[700px]:items-stretch">
        <label class="flex h-[37px] w-[min(280px,100%)] items-center gap-[9px] rounded-[11px] border border-[#dce4f0] bg-white px-3 focus-within:border-[#2864ed] focus-within:shadow-[0_0_0_3px_rgb(40_100_237_/_8%)] max-[700px]:w-full">
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-[17px] w-[17px] shrink-0 text-[#8ca0bd]"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama karyawan..." aria-label="Cari nama karyawan" class="h-full w-full min-w-0 border-0 bg-transparent p-0 font-sans text-xs text-[#334155] outline-none placeholder:text-[#8ca0bd]" />
        </label>

        <div class="flex h-[37px] w-[250px] shrink-0 items-center gap-[3px] rounded-[12px] border border-[#e2e8f0] bg-[#f1f5f9] p-[3px] max-[700px]:w-full" role="group" aria-label="Filter status">
            @foreach (['semua' => 'Semua', 'aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'] as $value => $label)
                <button type="button" wire:click="setStatusFilter('{{ $value }}')" wire:loading.attr="disabled" aria-pressed="{{ $statusFilter === $value ? 'true' : 'false' }}" @class([
                    'h-full min-w-0 flex-1 rounded-[9px] border-0 px-2 font-sans text-xs transition-colors max-[700px]:px-1',
                    'bg-transparent text-[#475569]' => $statusFilter !== $value,
                    'bg-white text-[#2864ed] shadow-[0_1px_3px_rgb(15_23_42_/_8%)]' => $statusFilter === $value,
                ])>{{ $label }}</button>
            @endforeach
        </div>
    </div>

    @php($employees = $this->paginatedEmployees)
    <section class="overflow-hidden rounded-2xl border border-[#e1e8f2] bg-white shadow-[0_2px_3px_rgb(15_23_42_/_3%)]" aria-label="Daftar karyawan">
        <div class="w-full overflow-x-auto">
            <table class="w-full min-w-[850px] border-collapse text-left">
                <thead class="bg-[#f8fafc]"><tr>
                    @foreach (['KARYAWAN', 'ID KARYAWAN', 'JABATAN', 'EMAIL', 'STATUS', 'AKSI'] as $heading)
                        <th scope="col" class="whitespace-nowrap border-b border-[#e8eef6] px-5 py-[15px] text-center text-[10px] font-semibold tracking-[0.035em] text-[#8a9bb5]">{{ $heading }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr wire:key="employee-{{ $employee['id'] }}" class="border-b border-[#edf1f7] last:border-b-0 hover:bg-[#fbfcff]">
                            <td class="whitespace-nowrap px-5 py-[15px]"><div class="flex items-center gap-3">
                                <x-owner.avatar :name="$employee['name']" :initials="$employee['initials']" :src="$employee['photo_url']" @class(['h-[38px] w-[38px] text-[11px] font-bold']) :fallback-class="$loop->iteration % 2 === 0 ? 'bg-[#ede9fe] text-[#7c3aed]' : 'bg-[#dbeafe] text-[#1d4ed8]'" />
                                <strong class="text-xs font-semibold text-[#172033]">{{ $employee['name'] }}</strong>
                            </div></td>
                            <td class="whitespace-nowrap px-5 py-[15px] text-xs text-[#40506a]">{{ $employee['employee_code'] }}</td>
                            <td class="whitespace-nowrap px-5 py-[15px] text-xs text-[#40506a]">{{ $employee['position'] }}</td>
                            <td class="whitespace-nowrap px-5 py-[15px] text-xs text-[#647b9e]">{{ $employee['email'] }}</td>
                            <td class="whitespace-nowrap px-5 py-[15px] text-xs text-[#40506a]">
                                @if ($employee['status_key'] === 'aktif')
                                    <span class="inline-flex min-w-[72px] items-center justify-center rounded-lg border border-[#a7f3d0] bg-[#ecfdf5] px-[10px] py-1 text-[11px] font-medium leading-tight text-[#059669]">Aktif</span>
                                @else
                                    <span class="inline-flex min-w-[72px] items-center justify-center rounded-lg border border-[#e2e8f0] bg-[#f1f5f9] px-[10px] py-1 text-[11px] font-medium leading-tight text-[#475569]">Nonaktif</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-[15px] text-xs"><a href="{{ route('owner.karyawan.detail', ['employeeId' => $employee['id']]) }}" class="inline-flex items-center justify-center gap-[7px] rounded-lg bg-[#eff6ff] px-[11px] py-[7px] text-[11px] text-[#1458f5] no-underline hover:bg-[#dbeafe]">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-3 w-3"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>Detail
                            </a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-8 text-center text-xs text-[#71819b]">Tidak ada karyawan yang sesuai dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @php($total = $employees->total())
        @php($first = $total > 0 ? $employees->firstItem() : 0)
        @php($last = $total > 0 ? $employees->lastItem() : 0)
        <footer class="flex items-center justify-between gap-[14px] border-t border-[#edf1f7] px-[23px] py-[14px] max-[700px]:flex-col max-[700px]:items-start max-[700px]:px-4">
            <span class="text-[11px] text-[#71819b]">Menampilkan {{ $first }}–{{ $last }} dari {{ $total }} karyawan</span>
            <nav class="flex items-center gap-[5px] max-[700px]:flex-wrap" aria-label="Navigasi halaman">
                <button type="button" wire:click="previousPage" wire:loading.attr="disabled" @disabled($employees->onFirstPage()) class="h-[33px] rounded-lg border border-transparent px-[9px] text-[11px] text-[#475569] disabled:border-[#e7ebf2] disabled:text-[#b9c4d5]">Sebelumnya</button>
                @foreach ($this->paginationPages as $page)
                    @if ($page === '…')
                        <span aria-hidden="true" class="inline-flex min-w-4 justify-center text-xs text-[#71819b]">…</span>
                    @else
                        <button type="button" wire:click="gotoPage({{ $page }})" wire:loading.attr="disabled" @if ($page === $employees->currentPage()) aria-current="page" @endif @class(['min-w-8 h-[33px] rounded-lg border border-transparent px-[9px] text-[11px] text-[#475569]', 'bg-[#2864ed] text-white' => $page === $employees->currentPage()]) aria-label="Halaman {{ $page }}">{{ $page }}</button>
                    @endif
                @endforeach
                <button type="button" wire:click="nextPage" wire:loading.attr="disabled" @disabled(! $employees->hasMorePages()) class="h-[33px] rounded-lg border border-[#dce3ed] px-[9px] text-[11px] text-[#475569] disabled:border-[#e7ebf2] disabled:text-[#b9c4d5]">Berikutnya</button>
            </nav>
        </footer>
    </section>
</div>
