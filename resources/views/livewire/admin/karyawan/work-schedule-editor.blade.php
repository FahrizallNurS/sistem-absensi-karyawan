@php
    $pageTitle = match (true) {
        $isDefault => 'Edit Jam Kerja Default',
        $isEditing => 'Edit Jam Kerja',
        default => 'Tambah Jam Kerja',
    };

    $pageDescription = match (true) {
        $isDefault => 'Ubah jam kerja yang dipakai semua akun tanpa jadwal kustom.',
        $isEditing => 'Ubah pengaturan jadwal serta karyawan yang menggunakannya.',
        default => 'Buat pengaturan jam kerja yang dapat digunakan beberapa karyawan.',
    };
@endphp

<div class="mx-auto w-full max-w-[1440px] px-6 py-8 xl:px-8">
    <x-ui.breadcrumb :items="[
        ['label' => 'Karyawan', 'url' => route('admin.karyawan.index')],
        ['label' => 'Pengaturan Jam Kerja', 'url' => route('admin.karyawan.work-schedules.index')],
        ['label' => $pageTitle],
    ]" />

    <form wire:submit="save">
        <header class="mt-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ $pageTitle }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ $pageDescription }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button variant="outline" :href="route('admin.karyawan.work-schedules.index')">Batal</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="save">
                    <x-ui.icon name="save" class="h-4 w-4" />
                    Simpan Jam Kerja
                </x-ui.button>
            </div>
        </header>

        @if ($isDefault)
            <x-ui.notice tone="warning" class="mt-6">
                Jam kerja default berlaku untuk semua akun yang tidak memakai jadwal kustom.
                Perubahan mulai berlaku {{ $effectiveDateLabel }}. Rekap hari ini dan hari-hari
                sebelumnya tidak ikut berubah.
            </x-ui.notice>
        @endif

        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
            <section aria-labelledby="info-heading">
                <h2 id="info-heading" class="border-l-4 border-blue-600 pl-3 text-lg font-semibold text-slate-900">Informasi Jam Kerja</h2>
                <div class="mt-5">
                    <label for="schedule-name" class="block text-sm font-semibold text-slate-800">Nama Jam Kerja <span class="text-red-600">*</span></label>
                    <input id="schedule-name" type="text" wire:model="form.name" maxlength="30"
                           placeholder="Contoh: Jam Kerja Kantor Pusat"
                           @class(['mt-2 w-full rounded-xl border bg-white px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-blue-100',
                                   'border-red-400' => $errors->has('form.name'), 'border-slate-200 focus:border-blue-500' => ! $errors->has('form.name')]) />
                    @error('form.name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    <p class="mt-2 text-xs text-slate-500">Gunakan nama unik untuk memudahkan penugasan jadwal.</p>
                </div>
            </section>

            <section aria-labelledby="hours-heading" class="mt-8 border-t border-slate-100 pt-8">
                <h2
                    id="hours-heading"
                    class="border-l-4 border-blue-600 pl-3 text-lg font-semibold text-slate-900"
                >
                    Pengaturan Waktu
                </h2>

                <p class="mt-1 pl-4 text-sm text-slate-500">
                    Atur waktu kerja dan batas toleransi keterlambatan karyawan.
                </p>

                <div class="mt-4 rounded-xl bg-blue-50 p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="flex items-center gap-2 text-sm font-semibold text-slate-800">
                            <x-ui.icon name="calendar" class="h-4 w-4 text-blue-600" />
                            Masukkan Jam Kerja
                        </h3>

                        <x-ui.badge tone="info">
                            Hari Kerja Reguler
                        </x-ui.badge>
                    </div>

                    {{-- Tiga field dalam satu baris pada desktop --}}
                    <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,0.9fr)]">

                        {{-- Jam Masuk --}}
                        <div class="min-w-0">
                            <label
                                for="work-start"
                                class="mb-2 block text-xs font-medium text-slate-700"
                            >
                                Jam Masuk <span class="text-red-600">*</span>
                            </label>

                            <input
                                id="work-start"
                                type="time"
                                wire:model.live="form.start"
                                class="w-full rounded-lg border border-slate-200 bg-white px-4 py-3 text-base font-semibold text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                            />

                            @error('form.start')
                                <p role="alert" class="mt-1 text-xs text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Jam Pulang --}}
                        <div class="min-w-0">
                            <label
                                for="work-end"
                                class="mb-2 block text-xs font-medium text-slate-700"
                            >
                                Jam Pulang <span class="text-red-600">*</span>
                            </label>

                            <input
                                id="work-end"
                                type="time"
                                wire:model="form.end"
                                class="w-full rounded-lg border border-slate-200 bg-white px-4 py-3 text-base font-semibold text-slate-900 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                            />

                            @error('form.end')
                                <p role="alert" class="mt-1 text-xs text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>

                        {{-- Toleransi Keterlambatan --}}
                        <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                            <label
                                for="work-grace-minutes"
                                class="mb-2 block text-xs font-medium text-slate-700"
                            >
                                Toleransi Keterlambatan
                                <span class="text-red-600">*</span>
                            </label>

                            <div @class([
                                'flex min-h-[50px] w-full overflow-hidden rounded-lg border bg-white transition-colors focus-within:ring-2 focus-within:ring-blue-100',
                                'border-red-400' => $errors->has('form.grace_minutes'),
                                'border-slate-200 focus-within:border-blue-500' => ! $errors->has('form.grace_minutes'),
                            ])>
                                <input
                                    id="work-grace-minutes"
                                    type="number"
                                    min="0"
                                    max="{{ $maxGraceMinutes }}"
                                    step="1"
                                    inputmode="numeric"
                                    wire:model.live.debounce.300ms="form.grace_minutes"
                                    aria-describedby="grace-help grace-preview"
                                    aria-invalid="{{ $errors->has('form.grace_minutes') ? 'true' : 'false' }}"
                                    class="min-w-0 flex-1 bg-transparent px-4 py-3 text-base font-semibold text-slate-900 outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                />

                                <span class="inline-flex shrink-0 items-center border-l border-slate-200 bg-slate-50 px-4 text-sm text-slate-600">
                                    menit
                                </span>
                            </div>

                            @error('form.grace_minutes')
                                <p role="alert" class="mt-1 text-xs text-red-600">
                                    {{ $message }}
                                </p>
                            @enderror
                        </div>
                    </div>

                    {{-- Hari Kerja --}}
                    <div class="mt-5">
                        <label class="block text-sm font-semibold text-slate-800">
                            Hari Kerja <span class="text-red-600">*</span>
                        </label>
                        <p class="mt-1 text-xs text-slate-500">
                            Pilih rentang hari kerja untuk jadwal ini.
                        </p>
                        <div class="mt-3 flex flex-wrap gap-3">
                            @php
                                $days = [
                                    'senin' => 'Senin',
                                    'selasa' => 'Selasa',
                                    'rabu' => 'Rabu',
                                    'kamis' => 'Kamis',
                                    'jumat' => 'Jumat',
                                    'sabtu' => 'Sabtu',
                                    'minggu' => 'Minggu',
                                ];
                            @endphp
                            @foreach ($days as $key => $label)
                                <label class="inline-flex items-center gap-2 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        wire:model.live="form.hari_kerja"
                                        value="{{ $key }}"
                                        class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                                    />
                                    <span class="text-sm text-slate-700">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('form.hari_kerja')
                            <p role="alert" class="mt-2 text-xs text-red-600">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>
                </div>
            </section>

            @unless ($isDefault)
            <section aria-labelledby="assignment-heading" class="mt-8 border-t border-slate-100 pt-8">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 id="assignment-heading" class="border-l-4 border-blue-600 pl-3 text-lg font-semibold text-slate-900">Terapkan Jam Kerja Karyawan</h2>
                        <p class="mt-1 pl-4 text-sm text-slate-500">
                            {{ $isEditing ? 'Boleh mengosongkan seluruh anggota saat edit.' : 'Wajib pilih minimal satu karyawan.' }}
                        </p>
                    </div>
                    <div class="relative w-full sm:max-w-xs">
                        <label for="employee-picker-search" class="sr-only">Cari karyawan</label>
                        <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                        <input id="employee-picker-search" type="search" wire:model.live.debounce.350ms="search"
                               placeholder="Cari nama karyawan..." autocomplete="off"
                               class="w-full rounded-lg border border-slate-200 bg-blue-50 py-2.5 pl-10 pr-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" />
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-slate-50 px-4 py-3 text-xs text-slate-600">
                    <span>{{ $selectedCount }} karyawan dipilih (lintas halaman pencarian)</span>
                    <span>Berlaku mulai {{ $effectiveDateLabel }}</span>
                </div>

                @if ($incomingCount > 0 || $outgoingCount > 0)
                    <x-ui.notice tone="info" class="mt-3">
                        Perubahan besok: {{ $incomingCount }} karyawan ditambahkan, {{ $outgoingCount }} dikeluarkan.
                        @if ($fromOtherCount > 0)
                            {{ $fromOtherCount }} di antaranya dipindahkan otomatis dari jadwal kustom lain.
                        @endif
                        Karyawan yang dikeluarkan akan mengikuti jadwal default, kecuali jika sudah dijadwalkan pindah ke jadwal lain.
                    </x-ui.notice>
                @endif

                @error('selectedEmployeeIds')
                    <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('selectedEmployeeIds.*')
                    <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
                @enderror

                <div id="employee-picker" class="mt-4 overflow-hidden rounded-xl border border-slate-200">
                    <x-ui.table>
                        <thead class="bg-blue-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th scope="col" class="w-16 px-5 py-4">
                                    <button type="button" wire:click="togglePageSelection"
                                            aria-label="Pilih atau batalkan semua karyawan pada halaman ini"
                                            aria-pressed="{{ $allPageSelected ? 'true' : 'false' }}"
                                            class="flex h-5 w-5 items-center justify-center rounded border border-blue-400 {{ $allPageSelected ? 'bg-blue-600 text-white' : 'bg-white text-blue-600' }}">
                                        @if ($allPageSelected) <x-ui.icon name="check" class="h-4 w-4" /> @endif
                                    </button>
                                </th>
                                <th scope="col" class="px-5 py-4">Nama Karyawan</th>
                                <th scope="col" class="px-5 py-4">Jabatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($employees as $employee)
                                <tr wire:key="pick-employee-{{ $employee['id'] }}" class="hover:bg-slate-50">
                                    <td class="px-5 py-4">
                                        <input type="checkbox" wire:model.live="selectedEmployeeIds"
                                               value="{{ $employee['id'] }}" aria-label="Pilih {{ $employee['name'] }}"
                                               class="h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">
                                                {{ mb_strtoupper(mb_substr($employee['name'], 0, 1)) }}
                                            </div>
                                            <div>
                                                <p class="text-sm font-semibold text-slate-900">{{ $employee['name'] }}</p>
                                                <p class="text-xs text-slate-400">{{ $employee['employee_code'] }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-700">{{ $employee['position'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-5 py-10 text-center text-sm text-slate-500">Karyawan tidak ditemukan.</td></tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>
                    {{ $employees->links('components.ui.pagination', ['scrollTo' => '#employee-picker']) }}
                </div>
            </section>
            @endunless
        </div>
    </form>
</div>