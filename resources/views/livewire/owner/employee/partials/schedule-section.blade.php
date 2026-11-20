@php
    /** @var \App\Enums\Peruntukan $audience */
    $key = $audience->value;
    $label = $audience->label();
    $noun = mb_strtolower($label);
@endphp

<section wire:key="schedule-list-{{ $key }}" class="overflow-hidden rounded-2xl border border-[#e1e8f2] bg-white shadow-sm" aria-labelledby="schedule-list-heading-{{ $key }}">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1f7] px-5 py-4">
        <div>
            <h2 id="schedule-list-heading-{{ $key }}" class="m-0 text-base font-semibold">Daftar Jam Kerja {{ $label }}</h2>
            <p class="mt-1 mb-0 text-xs text-[#71819b]">Jadwal default berlaku bagi {{ $noun }} tanpa jadwal kustom.</p>
        </div>
        <a href="{{ route('owner.karyawan.work-schedules.create', ['audience' => $key]) }}" class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#2864ed] px-4 text-xs font-semibold text-white no-underline shadow-sm hover:bg-[#1d4ed8]">＋ Tambah Jam Kerja {{ $label }}</a>
    </div>
    <div tabindex="0" role="region" aria-label="Tabel daftar jam kerja {{ $noun }}" class="overflow-x-auto">
        <table class="w-full min-w-[700px] border-collapse text-left">
            <caption class="sr-only">Daftar jam kerja {{ $noun }} dan jumlah anggota yang menggunakannya.</caption>
            <thead class="bg-[#f8fafc] text-[10px] font-semibold tracking-wide text-[#8a9bb5]"><tr>
                <th scope="col" class="px-5 py-3">NAMA JAM KERJA</th><th scope="col" class="px-5 py-3">JAM MASUK</th><th scope="col" class="px-5 py-3">JAM PULANG</th><th scope="col" class="px-5 py-3">{{ mb_strtoupper($label) }} (BESOK)</th><th scope="col" class="px-5 py-3 text-right">AKSI</th>
            </tr></thead>
            <tbody>
                @forelse ($schedules as $schedule)
                    <tr wire:key="schedule-{{ $key }}-{{ $schedule['id'] }}" class="border-t border-[#edf1f7]">
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-2">
                                <span aria-hidden="true" class="h-2 w-2 shrink-0 rounded-full {{ $schedule['is_default'] ? 'bg-blue-600' : 'bg-emerald-600' }}"></span>
                                <span class="text-sm font-semibold text-[#172033]">{{ $schedule['name'] }}</span>
                                @if ($schedule['is_default'])
                                    <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-medium text-blue-600">Default</span>
                                @endif
                            </div>
                            @if ($schedule['pending_hours'] && $schedule['pending_hours']['name'] !== $schedule['name'])
                                <p class="mt-1 mb-0 text-xs text-blue-600">Besok: {{ $schedule['pending_hours']['name'] }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-sm text-[#465873]">
                            {{ str_replace(':', '.', $schedule['start']) }}
                            @if ($schedule['pending_hours'])
                                <p class="mt-1 mb-0 text-xs text-blue-600">Besok: {{ str_replace(':', '.', $schedule['pending_hours']['start']) }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4 text-sm text-[#465873]">
                            {{ str_replace(':', '.', $schedule['end']) }}
                            @if ($schedule['pending_hours'])
                                <p class="mt-1 mb-0 text-xs text-blue-600">Besok: {{ str_replace(':', '.', $schedule['pending_hours']['end']) }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-4">
                            <span class="rounded-full border border-[#dce4f0] bg-[#f1f5f9] px-3 py-1.5 text-xs font-medium text-[#465873]">{{ $schedule['member_count'] }} {{ $noun }}</span>
                        </td>
                        <td class="px-5 py-4 text-right">
                            @if ($schedule['is_default'])
                                <span class="inline-flex items-center gap-1 text-xs text-[#8a9bb5]" title="Jadwal default tidak dapat diubah">Terkunci</span>
                            @else
                                <a href="{{ route('owner.karyawan.work-schedules.edit', $schedule['id']) }}" class="text-sm font-semibold text-[#2864ed] no-underline hover:text-[#1d4ed8]">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-[#71819b]">Jadwal kerja belum tersedia.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="m-0 border-t border-[#edf1f7] px-5 py-3 text-[11px] text-[#71819b]">Jumlah {{ $noun }} memperhitungkan penugasan yang mulai berlaku pada {{ $effectiveDateLabel }}.</p>
</section>

<section id="schedule-employees-{{ $key }}" wire:key="schedule-employees-{{ $key }}" class="overflow-hidden rounded-2xl border border-[#e1e8f2] bg-white shadow-sm" aria-labelledby="employee-schedule-heading-{{ $key }}">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#edf1f7] px-5 py-4">
        <div><h2 id="employee-schedule-heading-{{ $key }}" class="m-0 text-base font-semibold">Jam Kerja {{ $label }}</h2><p class="mt-1 mb-0 text-xs text-[#71819b]">Lihat jadwal yang berlaku hari ini dan perubahan mulai besok.</p></div>
        <label class="flex h-9 w-[min(280px,100%)] items-center gap-2 rounded-lg border border-[#dce4f0] px-3 focus-within:border-[#2864ed]">
            <span aria-hidden="true" class="text-[#8a9bb5]">⌕</span><input type="search" wire:model.live.debounce.300ms="search.{{ $key }}" placeholder="Cari nama {{ $noun }}..." class="w-full border-0 bg-transparent p-0 text-xs outline-none" aria-label="Cari {{ $noun }}" />
        </label>
    </div>
    <div tabindex="0" role="region" aria-label="Tabel jam kerja {{ $noun }}" class="overflow-x-auto">
        <table class="w-full min-w-[700px] border-collapse text-left">
            <caption class="sr-only">Jam kerja {{ $noun }} yang berlaku hari ini dan mulai besok.</caption>
            <thead class="bg-[#f8fafc] text-[10px] font-semibold tracking-wide text-[#8a9bb5]"><tr><th scope="col" class="px-5 py-3">{{ mb_strtoupper($label) }}</th><th scope="col" class="px-5 py-3">JABATAN</th><th scope="col" class="px-5 py-3">PENGATURAN</th><th scope="col" class="px-5 py-3">JAM KERJA</th></tr></thead>
            <tbody>
                @forelse ($employees as $employee)
                    <tr wire:key="schedule-employee-{{ $key }}-{{ $employee['id'] }}" class="border-t border-[#edf1f7]">
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">{{ mb_strtoupper(mb_substr($employee['name'], 0, 1)) }}</span>
                                <span>
                                    <span class="block text-sm font-semibold text-[#172033]">{{ $employee['name'] }}</span>
                                    <span class="mt-0.5 block text-xs text-[#8a9bb5]">{{ $employee['employee_code'] }}</span>
                                </span>
                            </div>
                        </td>
                        <td class="px-5 py-3.5 text-sm text-[#465873]">{{ $employee['position'] }}</td>
                        <td class="px-5 py-3.5">
                            <span class="rounded-full border px-3 py-1.5 text-xs font-medium {{ $employee['schedule_today']['is_default'] ? 'border-blue-200 bg-blue-50 text-blue-700' : 'border-orange-200 bg-orange-50 text-orange-700' }}">{{ $employee['schedule_today']['is_default'] ? 'Global' : 'Kustom' }}</span>
                        </td>
                        <td class="px-5 py-3.5 text-sm text-[#465873]">
                            <span class="block font-medium">{{ $employee['schedule_today']['name'] }}</span>
                            <span class="block text-xs text-[#71819b]">{{ str_replace(':', '.', $employee['schedule_today']['start']) }}–{{ str_replace(':', '.', $employee['schedule_today']['end']) }}</span>
                            @if ($employee['changes_tomorrow'])
                                <span class="mt-1 block text-xs font-medium text-blue-600">Besok: {{ $employee['schedule_tomorrow']['name'] }} ({{ str_replace(':', '.', $employee['schedule_tomorrow']['start']) }}–{{ str_replace(':', '.', $employee['schedule_tomorrow']['end']) }})</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-[#71819b]">{{ $label }} tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $employees->links('components.ui.pagination', ['scrollTo' => '#schedule-employees-'.$key]) }}
</section>
