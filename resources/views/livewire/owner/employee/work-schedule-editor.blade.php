<div class="mx-auto flex w-full min-w-0 max-w-[1440px] flex-col gap-4 px-6 py-8 font-sans text-[#172033] xl:px-8">
    <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-[#71819b]">
        <a href="{{ route('owner.karyawan') }}" class="text-[#71819b] no-underline hover:text-[#2864ed]">Karyawan</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('owner.karyawan.work-schedules.index') }}" class="text-[#71819b] no-underline hover:text-[#2864ed]">Pengaturan Jam Kerja</a>
        <span aria-hidden="true">/</span>
        <span class="font-medium text-[#172033]">{{ $isEditing ? 'Edit Jam Kerja' : 'Tambah Jam Kerja' }}</span>
    </nav>

    @php($noun = mb_strtolower($audienceLabel))
    
    <form wire:submit="save" class="flex flex-col gap-4">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="m-0 flex items-center gap-2 text-[20px] font-bold leading-tight">{{ $isEditing ? 'Edit Jam Kerja' : 'Tambah Jam Kerja' }}<span class="rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-[11px] font-medium text-blue-600">{{ $audienceLabel }}</span></h1>
                <p class="mt-1 mb-0 text-xs text-[#71819b]">{{ $isDefaultSchedule ? 'Perubahan jadwal default berlaku untuk Admin dan Karyawan yang tidak menggunakan jadwal kustom.' : ($isEditing ? "Ubah pengaturan jadwal serta {$noun} yang menggunakannya." : "Buat pengaturan jam kerja yang dapat digunakan beberapa {$noun}.") }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('owner.karyawan.work-schedules.index') }}" class="inline-flex h-9 items-center rounded-lg border border-[#dce4f0] bg-white px-4 text-xs text-[#40506a] no-underline hover:bg-[#f8fafc]">Batal</a>
                <button type="submit" wire:loading.attr="disabled" wire:target="save" class="inline-flex h-9 items-center gap-2 rounded-lg border-0 bg-[#2864ed] px-4 text-xs font-semibold text-white shadow-sm hover:bg-[#1d4ed8] disabled:opacity-60"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/><path d="M17 21v-8H7v8M7 3v5h8"/></svg>Simpan Jam Kerja</button>
            </div>
        </header>

        <div class="rounded-2xl border border-[#e1e8f2] bg-white p-5 shadow-sm md:p-6">
            <section aria-labelledby="schedule-info-heading">
                <h2 id="schedule-info-heading" class="m-0 border-l-4 border-[#2864ed] pl-3 text-sm font-semibold">Informasi Jam Kerja</h2>
                <div class="mt-4">
                    <label for="schedule-name" class="mb-1.5 block text-xs font-medium">Nama Jam Kerja <span class="text-red-600">*</span></label>
                    <input id="schedule-name" type="text" wire:model="form.name" maxlength="30" placeholder="Contoh: Jam Kerja Kantor Pusat" class="h-9 w-full rounded-lg border border-[#dce4f0] bg-white px-3 text-xs outline-none focus:border-[#2864ed] focus:ring-2 focus:ring-blue-100" />
                    @error('form.name') <p role="alert" class="mt-1 text-[11px] text-red-600">{{ $message }}</p> @enderror
                    <p class="mt-1.5 mb-0 text-[10px] text-[#71819b]">Gunakan nama unik untuk memudahkan penugasan jadwal.</p>
                </div>
            </section>

            <section aria-labelledby="schedule-time-heading" class="mt-5 border-t border-[#edf1f7] pt-5">
                <h2 id="schedule-time-heading" class="m-0 border-l-4 border-[#2864ed] pl-3 text-sm font-semibold">Pengaturan Waktu</h2>
                <p class="mt-1 mb-0 pl-3 text-[11px] text-[#71819b]">Atur waktu kerja dan batas toleransi keterlambatan {{ $noun }}.</p>

                <div class="mt-3 rounded-lg bg-[#eff6ff] p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="m-0 flex items-center gap-2 text-xs font-semibold"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 text-[#2864ed]"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>Masukkan Jam Kerja</h3>
                        <span class="rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-[10px] text-blue-600">Hari Kerja Reguler</span>
                    </div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div>
                            <label for="schedule-start" class="mb-1.5 block text-[10px] font-medium">Jam Masuk <span class="text-red-600">*</span></label>
                            <input id="schedule-start" type="time" wire:model="form.start" class="h-9 w-full rounded-md border border-[#dce4f0] bg-white px-3 text-xs font-medium outline-none focus:border-[#2864ed] focus:ring-2 focus:ring-blue-100" />
                            @error('form.start') <p role="alert" class="mt-1 text-[10px] text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="schedule-end" class="mb-1.5 block text-[10px] font-medium">Jam Pulang <span class="text-red-600">*</span></label>
                            <input id="schedule-end" type="time" wire:model="form.end" class="h-9 w-full rounded-md border border-[#dce4f0] bg-white px-3 text-xs font-medium outline-none focus:border-[#2864ed] focus:ring-2 focus:ring-blue-100" />
                            @error('form.end') <p role="alert" class="mt-1 text-[10px] text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="schedule-grace" class="mb-1.5 block text-[10px] font-medium">Toleransi Keterlambatan <span class="text-red-600">*</span></label>
                            <div class="flex h-9 overflow-hidden rounded-md border border-[#dce4f0] bg-white focus-within:border-[#2864ed]">
                                <input id="schedule-grace" type="number" min="0" max="{{ $maxGraceMinutes }}" step="1" wire:model="form.grace_minutes" class="min-w-0 flex-1 border-0 bg-transparent px-3 text-xs outline-none focus:ring-0" />
                                <span class="inline-flex items-center border-l border-[#dce4f0] px-3 text-[10px] text-[#53647e]">menit</span>
                            </div>
                            @error('form.grace_minutes') <p role="alert" class="mt-1 text-[10px] text-red-600">{{ $message }}</p> @enderror
                            @if ($arrivalDeadlineLabel)<p class="mt-1 mb-0 text-[10px] text-[#71819b]">Batas keterlambatan {{ $arrivalDeadlineLabel }}</p>@endif
                        </div>
                    </div>

                    <fieldset class="mt-3 min-w-0 border-0 p-0">
                        <legend class="text-[10px] font-medium">Hari Kerja <span class="text-red-600">*</span></legend>
                        <p class="mt-1 mb-2 text-[10px] text-[#71819b]">Pilih rentang hari kerja untuk jadwal ini.</p>
                        <div class="flex flex-wrap gap-x-3 gap-y-2">
                            @foreach (['senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis', 'jumat' => 'Jumat', 'sabtu' => 'Sabtu', 'minggu' => 'Minggu'] as $value => $label)
                                <label class="inline-flex cursor-pointer items-center gap-1.5 text-[10px]"><input type="checkbox" wire:model="form.hari_kerja" value="{{ $value }}" class="h-3.5 w-3.5 rounded border-[#cbd5e1] text-[#2864ed] focus:ring-[#2864ed]" />{{ $label }}</label>
                            @endforeach
                        </div>
                        @error('form.hari_kerja') <p role="alert" class="mt-1 text-[10px] text-red-600">{{ $message }}</p> @enderror
                    </fieldset>
                </div>
            </section>

            @unless ($isDefaultSchedule)
            <section aria-labelledby="schedule-assignment-heading" class="mt-5 border-t border-[#edf1f7] pt-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 id="schedule-assignment-heading" class="m-0 border-l-4 border-[#2864ed] pl-3 text-sm font-semibold">Terapkan Jam Kerja {{ $audienceLabel }}</h2>
                        <p class="mt-1 mb-0 pl-3 text-[11px] text-[#71819b]">{{ $isEditing ? 'Boleh mengosongkan seluruh anggota saat edit.' : "Wajib pilih minimal satu {$noun}." }}</p>
                    </div>
                    <label class="flex h-9 w-[min(240px,100%)] items-center gap-2 rounded-md border border-[#dce4f0] bg-[#eff6ff] px-3">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4 shrink-0 text-[#8a9bb5]"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama {{ $noun }}..." aria-label="Cari {{ $noun }}" class="w-full border-0 bg-transparent p-0 text-[10px] outline-none" />
                    </label>
                </div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-md bg-[#f8fafc] px-3 py-2 text-[10px] text-[#53647e]"><span>{{ $selectedCount }} {{ $noun }} dipilih (lintas halaman pencarian)</span><span>Berlaku mulai {{ $effectiveDateLabel }}</span></div>
                @if ($incomingCount > 0 || $outgoingCount > 0)
                    <div class="mt-2 rounded-md border border-blue-100 bg-blue-50 px-3 py-2 text-[10px] text-blue-800">Perubahan besok: {{ $incomingCount }} {{ $noun }} ditambahkan, {{ $outgoingCount }} dikeluarkan. {{ $audienceLabel }} yang dikeluarkan mengikuti jadwal default, kecuali sudah dijadwalkan pindah ke jadwal lain.</div>
                @endif
                @error('selectedEmployeeIds') <p role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                @error('selectedEmployeeIds.*') <p role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror

                <div class="mt-3 overflow-hidden rounded-lg border border-[#dce4f0]">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[600px] border-collapse text-left">
                            <thead class="bg-[#eff6ff] text-[10px] font-semibold text-[#647b9e]"><tr><th class="w-12 px-4 py-3"><input type="checkbox" wire:click="togglePageSelection" @checked($allPageSelected) aria-label="Pilih seluruh {{ $noun }} di halaman ini" class="h-3.5 w-3.5 rounded border-blue-300 text-[#2864ed]" /></th><th class="px-3 py-3">NAMA {{ mb_strtoupper($audienceLabel) }}</th><th class="px-5 py-3">JABATAN</th></tr></thead>
                            <tbody>
                                @forelse ($employees as $employee)
                                    <tr wire:key="schedule-pick-{{ $employee['id'] }}" class="border-t border-[#edf1f7]">
                                        <td class="px-4 py-3"><input type="checkbox" wire:model.live="selectedEmployeeIds" value="{{ $employee['id'] }}" aria-label="Pilih {{ $employee['name'] }}" class="h-3.5 w-3.5 rounded border-[#cbd5e1] text-[#2864ed]" /></td>
                                        <td class="px-3 py-3"><div class="flex items-center gap-3"><x-owner.avatar :name="$employee['name']" :src="$employee['photo_url']" class="h-8 w-8 text-[10px] font-bold" fallback-class="bg-blue-100 text-blue-700" /><span><span class="block text-xs font-medium">{{ $employee['name'] }}</span><span class="block text-[10px] text-[#71819b]">{{ $employee['employee_code'] }}</span></span></div></td>
                                        <td class="px-5 py-3 text-xs text-[#53647e]">{{ $employee['position'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-5 py-8 text-center text-xs text-[#71819b]">{{ $audienceLabel }} tidak ditemukan.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    {{ $employees->links('components.ui.pagination', ['scrollTo' => '#schedule-assignment-heading']) }}
                </div>
            </section>
            @endunless
        </div>
    </form>
</div>
