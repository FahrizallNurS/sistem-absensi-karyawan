<div class="mx-auto w-full max-w-[1440px] px-6 py-8 xl:px-8">
    <x-karyawan.page-header active="schedules" />

    @if (session('schedule_notice'))
        <div role="status" aria-live="polite"
             class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('schedule_notice') }}
        </div>
    @endif

    <section class="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
             aria-labelledby="schedule-list-heading">
        <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-6">
            <div>
                <h2 id="schedule-list-heading" class="text-lg font-bold text-slate-900">Daftar Jam Kerja</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Jadwal default berlaku bagi karyawan tanpa penugasan kustom.
                </p>
            </div>
            <x-ui.button :href="route('admin.karyawan.work-schedules.create')">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Tambah Jam Kerja
            </x-ui.button>
        </div>

        <x-ui.table>
            <thead class="bg-blue-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-6 py-4">Nama Jam Kerja</th>
                    <th scope="col" class="px-6 py-4">Jam Masuk</th>
                    <th scope="col" class="px-6 py-4">Jam Pulang</th>
                    <th scope="col" class="px-6 py-4">Karyawan (Besok)</th>
                    <th scope="col" class="px-6 py-4 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($schedules as $schedule)
                    <tr wire:key="schedule-{{ $schedule['id'] }}" class="hover:bg-slate-50">
                        <td class="px-6 py-5">
                            <div class="flex items-center gap-2">
                                <span class="h-2 w-2 shrink-0 rounded-full {{ $schedule['is_default'] ? 'bg-blue-600' : 'bg-emerald-600' }}"></span>
                                <span class="text-sm font-semibold text-slate-800">{{ $schedule['name'] }}</span>
                                @if ($schedule['is_default'])
                                    <x-ui.badge tone="info">Default</x-ui.badge>
                                @endif
                            </div>
                            @if ($schedule['pending_hours'] && $schedule['pending_hours']['name'] !== $schedule['name'])
                                <p class="mt-1 text-xs text-blue-600">Besok: {{ $schedule['pending_hours']['name'] }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-5 text-sm text-slate-700">
                            {{ str_replace(':', '.', $schedule['start']) }}
                            @if ($schedule['pending_hours'])
                                <p class="mt-1 text-xs text-blue-600">Besok: {{ str_replace(':', '.', $schedule['pending_hours']['start']) }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-5 text-sm text-slate-700">
                            {{ str_replace(':', '.', $schedule['end']) }}
                            @if ($schedule['pending_hours'])
                                <p class="mt-1 text-xs text-blue-600">Besok: {{ str_replace(':', '.', $schedule['pending_hours']['end']) }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-5">
                            <x-ui.badge tone="neutral">{{ $schedule['member_count'] }} Karyawan</x-ui.badge>
                        </td>
                        <td class="px-6 py-5 text-right">
                            @if ($schedule['is_default'])
                                <span class="inline-flex items-center gap-1 text-xs text-slate-400" title="Jadwal default tidak dapat diubah">
                                    <x-ui.icon name="clock" class="h-4 w-4" /> Terkunci
                                </span>
                            @else
                                <a href="{{ route('admin.karyawan.work-schedules.edit', $schedule['id']) }}"
                                   class="inline-flex items-center gap-1 text-sm font-semibold text-blue-600 hover:text-blue-800">
                                    <x-ui.icon name="square-pen" class="h-4 w-4" /> Edit
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-ui.table>
        <p class="border-t border-slate-100 px-6 py-3 text-xs text-slate-500">
            Jumlah karyawan memperhitungkan penugasan yang akan berlaku pada {{ $effectiveDateLabel }}.
        </p>
    </section>

    <section id="schedule-employees" aria-labelledby="employee-schedule-heading"
             class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-6">
            <div>
                <h2 id="employee-schedule-heading" class="text-lg font-bold text-slate-900">Jam Kerja Karyawan</h2>
                <p class="mt-1 text-sm text-slate-500">Lihat jadwal yang berlaku hari ini dan perubahan mulai besok.</p>
            </div>
            <div class="relative w-full sm:max-w-xs">
                <label for="schedule-search" class="sr-only">Cari nama karyawan</label>
                <x-ui.icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input id="schedule-search" type="search" wire:model.live.debounce.350ms="search"
                       placeholder="Cari nama karyawan..." autocomplete="off"
                       class="w-full rounded-lg border border-slate-200 bg-blue-50 py-2.5 pl-10 pr-3 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100" />
            </div>
        </div>

        <div wire:loading.delay wire:target="search,setPage,nextPage,previousPage"
             class="px-6 pb-2 text-right text-xs text-blue-600">Memuat data...</div>

        <x-ui.table>
            <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th scope="col" class="px-6 py-4">Karyawan</th>
                    <th scope="col" class="px-6 py-4">Jabatan</th>
                    <th scope="col" class="px-6 py-4">Pengaturan</th>
                    <th scope="col" class="px-6 py-4">Jam Kerja</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($employees as $employee)
                    <tr wire:key="work-employee-{{ $employee['id'] }}" class="hover:bg-slate-50">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-sm font-bold text-blue-700">
                                    {{ mb_strtoupper(mb_substr($employee['name'], 0, 1)) }}
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">{{ $employee['name'] }}</p>
                                    <p class="mt-0.5 text-xs text-slate-400">{{ $employee['employee_code'] }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">{{ $employee['position'] }}</td>
                        <td class="px-6 py-4">
                            <x-ui.badge :tone="$employee['schedule_today']['is_default'] ? 'info' : 'warning'">
                                {{ $employee['schedule_today']['is_default'] ? 'Global' : 'Kustom' }}
                            </x-ui.badge>
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-700">
                            <p class="font-medium">{{ $employee['schedule_today']['name'] }}</p>
                            <p class="text-xs text-slate-500">
                                {{ str_replace(':', '.', $employee['schedule_today']['start']) }}–{{ str_replace(':', '.', $employee['schedule_today']['end']) }}
                            </p>
                            @if ($employee['changes_tomorrow'])
                                <p class="mt-1 text-xs font-medium text-blue-600">
                                    Besok: {{ $employee['schedule_tomorrow']['name'] }}
                                    ({{ str_replace(':', '.', $employee['schedule_tomorrow']['pending_hours']['start'] ?? $employee['schedule_tomorrow']['start']) }}–{{ str_replace(':', '.', $employee['schedule_tomorrow']['pending_hours']['end'] ?? $employee['schedule_tomorrow']['end']) }})
                                </p>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-6 py-12 text-center text-sm text-slate-500">Karyawan tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </x-ui.table>
        {{ $employees->links('components.ui.pagination', ['scrollTo' => '#schedule-employees']) }}
    </section>
</div>