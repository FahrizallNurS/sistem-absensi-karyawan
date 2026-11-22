<div class="space-y-6 sm:space-y-8">

    {{-- 1. Header Sapaan & Tanggal --}}
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-[0.08em] text-blue-600">
                Dashboard Karyawan
            </p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                {{ $greeting }}, {{ $firstName }}.
            </h1>
            <p class="mt-1 text-xs leading-relaxed text-slate-500 sm:text-sm">
                Semangat beraktivitas! Kelola kehadiranmu dengan mudah di sini.
            </p>
        </div>

        <div class="inline-flex w-fit items-center gap-2.5 rounded-xl border border-slate-200/90 bg-white px-3.5 py-2 text-xs font-medium text-slate-600 shadow-2xs sm:px-4 sm:py-2.5 sm:text-sm">
            <x-ui.icon name="calendar" class="h-4 w-4 text-blue-600" />
            <span>{{ $formattedDate }}</span>
        </div>
    </header>

    {{-- 2. Ringkasan Presensi Bulan Ini (Masuk, Terlambat, Tanpa Absen) --}}
    <section aria-labelledby="ringkasan-presensi-title" class="space-y-3 sm:space-y-4">
        <div class="flex items-center justify-between gap-2">
            <h2 id="ringkasan-presensi-title" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                Ringkasan presensi
            </h2>
            <div class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 sm:text-sm">
                <x-ui.icon name="calendar" class="h-3.5 w-3.5 text-slate-400 sm:h-4 sm:w-4" />
                <span>{{ $monthLabel }}</span>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3 sm:gap-4">
            {{-- Masuk --}}
            <div class="flex flex-col items-center justify-center rounded-2xl bg-[#eafaf3] px-3 py-4 text-center transition-transform hover:-translate-y-0.5 sm:px-6 sm:py-6">
                <span class="text-2xl font-bold leading-none tracking-tight text-[#0d8a5c] tabular-nums sm:text-3xl">
                    {{ $summary['masuk'] }}
                </span>
                <p class="mt-2 text-xs font-medium text-slate-600 sm:text-sm">
                    Masuk
                </p>
            </div>

            {{-- Terlambat --}}
            <div class="flex flex-col items-center justify-center rounded-2xl bg-[#fdf8e8] px-3 py-4 text-center transition-transform hover:-translate-y-0.5 sm:px-6 sm:py-6">
                <span class="text-2xl font-bold leading-none tracking-tight text-[#d97706] tabular-nums sm:text-3xl">
                    {{ $summary['terlambat'] }}
                </span>
                <p class="mt-2 text-xs font-medium text-slate-600 sm:text-sm">
                    Terlambat
                </p>
            </div>

            {{-- Tanpa Absen --}}
            <div class="flex flex-col items-center justify-center rounded-2xl bg-[#fdf0f0] px-3 py-4 text-center transition-transform hover:-translate-y-0.5 sm:px-6 sm:py-6">
                <span class="text-2xl font-bold leading-none tracking-tight text-[#dc2626] tabular-nums sm:text-3xl">
                    {{ $summary['tanpa_absen'] }}
                </span>
                <p class="mt-2 text-xs font-medium text-slate-600 sm:text-sm">
                    Tanpa Absen
                </p>
            </div>
        </div>
    </section>

    {{-- 3. Grid Utama: Presensi Hari Ini & Menu Utama --}}
    <div class="grid grid-cols-1 gap-5 sm:gap-6 lg:grid-cols-12">

        {{-- Kartu Kiri: Presensi Hari Ini --}}
        <section
            aria-labelledby="presensi-hari-ini-title"
            class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-6 lg:col-span-6"
        >
            <div>
                {{-- Header Kartu --}}
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 id="presensi-hari-ini-title" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                            Presensi hari ini
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                            Setiap kehadiranmu berarti.
                        </p>
                    </div>

                    <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 sm:px-3 sm:text-xs">
                        <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                        Perangkat aktif
                    </span>
                </div>

                {{-- Kotak Gradasi Biru Jadwal & Jam Masuk/Pulang --}}
                <div class="mt-4 rounded-2xl bg-gradient-to-br from-blue-600 via-blue-700 to-blue-800 p-4 text-white shadow-sm sm:mt-5 sm:p-6">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-blue-100 sm:text-[11px]">
                                Jadwal Kerja
                            </p>
                            <p class="mt-1 text-base font-bold tracking-tight tabular-nums sm:text-xl">
                                {{ $today['schedule_start'] }} — {{ $today['schedule_end'] }}
                                <span class="text-[11px] font-medium text-blue-100 sm:text-xs">WIB</span>
                            </p>
                        </div>

                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-white/20 bg-white/10 px-2.5 py-1.5 text-[11px] font-medium text-white backdrop-blur-xs sm:px-3 sm:text-xs">
                            <svg class="h-3.5 w-3.5 text-blue-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10Z" />
                                <circle cx="12" cy="11" r="2.5" />
                            </svg>
                            {{ $today['location'] }}
                        </span>
                    </div>

                    {{-- Jam Masuk & Jam Pulang --}}
                    <div class="mt-5 grid grid-cols-2 divide-x divide-white/20 sm:mt-6">
                        {{-- Masuk --}}
                        <div class="pr-3 sm:pr-4">
                            <div class="flex items-center gap-1.5 text-xs font-medium text-blue-100">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" />
                                </svg>
                                <span>Masuk</span>
                            </div>

                            <div class="mt-2 flex items-baseline gap-1">
                                <span class="text-[28px] font-bold leading-none tracking-tight tabular-nums sm:text-4xl">
                                    {{ $today['clock_in'] ?? '— : —' }}
                                </span>
                                @if ($today['clock_in'])
                                    <span class="text-[11px] font-medium text-blue-100 sm:text-xs">WIB</span>
                                @endif
                            </div>

                            <p class="mt-2.5 inline-flex items-center gap-1.5 text-[11px] font-medium text-blue-50 sm:text-xs">
                                <span class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full bg-white text-blue-700">
                                    <svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                {{ $today['clock_in_status'] }}
                            </p>
                        </div>

                        {{-- Pulang --}}
                        <div class="pl-4 sm:pl-6">
                            <div class="flex items-center gap-1.5 text-xs font-medium text-blue-100">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" />
                                </svg>
                                <span>Pulang</span>
                            </div>

                            <div class="mt-2 flex items-baseline gap-1">
                                <span class="text-[28px] font-bold leading-none tracking-tight tabular-nums sm:text-4xl">
                                    {{ $today['clock_out'] ?? '— : —' }}
                                </span>
                                @if ($today['clock_out'])
                                    <span class="text-[11px] font-medium text-blue-100 sm:text-xs">WIB</span>
                                @endif
                            </div>

                            <p class="mt-2.5 text-[11px] font-medium text-blue-100 sm:text-xs">
                                {{ $today['clock_out_status'] }}
                            </p>
                        </div>
                    </div>

                    {{-- Footer Kotak Biru --}}
                    <div class="mt-5 flex items-center justify-between border-t border-white/15 pt-3 text-[11px] text-blue-100 sm:mt-6 sm:pt-3.5 sm:text-xs">
                        <span class="inline-flex items-center gap-1.5">
                            <x-ui.icon name="calendar" class="h-3.5 w-3.5" />
                            {{ $today['schedule_type'] }}
                        </span>
                        <span class="font-medium text-white">{{ $today['work_days'] }}</span>
                    </div>
                </div>
            </div>

            {{-- Tombol Aksi Utama Presensi --}}
            <div class="mt-4 sm:mt-5">
                <button
                    type="button"
                    wire:click="openAttendanceModal"
                    class="group flex w-full cursor-pointer items-center justify-between rounded-xl bg-blue-600 px-4 py-3.5 text-sm font-semibold text-white shadow-xs transition-all hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 active:scale-[0.99] sm:px-5"
                >
                    <span class="flex items-center gap-2.5">
                        <svg class="h-5 w-5 text-blue-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V6a2 2 0 0 1 2-2h2M4 16v2a2 2 0 0 0 2 2h2m8-16h2a2 2 0 0 1 2 2v2m-4 12h2a2 2 0 0 0 2-2v-2M9 12h6" />
                        </svg>
                        <span>{{ $isClockOut ? 'Presensi Pulang' : 'Presensi Masuk' }}</span>
                    </span>

                    <x-ui.icon name="arrow-right" class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                </button>

                <p class="mt-2.5 flex items-center justify-center gap-1.5 text-center text-[11px] text-slate-400 sm:text-xs">
                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10Z" />
                        <circle cx="12" cy="11" r="2.5" />
                    </svg>
                    <span>Presensi hanya dapat dilakukan di area kantor</span>
                </p>
            </div>
        </section>

        {{-- Kartu Kanan: Menu Utama --}}
        <section
            aria-labelledby="menu-utama-title"
            class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-6 lg:col-span-6"
        >
            <div>
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="menu-utama-title" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                            Menu utama
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                            Keperluanmu, lebih mudah.
                        </p>
                    </div>
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-50 text-slate-400">
                        <x-ui.icon name="file-text" class="h-4 w-4" />
                    </span>
                </div>

                @php
                    $quickMenus = [
                        [
                            'title' => 'Riwayat Presensi',
                            'subtitle' => 'Lihat catatan kehadiranmu',
                            'route' => 'karyawan.riwayat.index',
                            'icon' => 'clock',
                            'tone' => 'bg-blue-50 text-blue-600',
                        ],
                        [
                            'title' => 'Pengajuan Izin',
                            'subtitle' => 'Ajukan izin tidak masuk kerja',
                            'event' => 'open-izin-modal',
                            'icon' => 'file-text',
                            'tone' => 'bg-purple-50 text-purple-600',
                        ],
                        [
                            'title' => 'Pengajuan Cuti',
                            'subtitle' => 'Rencanakan waktu cutimu',
                            'event' => 'open-cuti-modal',
                            'icon' => 'calendar-check',
                            'tone' => 'bg-emerald-50 text-emerald-600',
                        ],
                        [
                            'title' => 'Pengajuan Lembur',
                            'subtitle' => 'Ajukan waktu kerja tambahan',
                            'event' => 'open-lembur-modal',
                            'icon' => 'clock',
                            'tone' => 'bg-amber-50 text-amber-600',
                        ],
                        [
                            'title' => 'Reimbursement',
                            'subtitle' => 'Ajukan penggantian biaya',
                            'event' => 'open-reimbursement-modal',
                            'icon' => 'receipt',
                            'tone' => 'bg-rose-50 text-rose-600',
                        ],
                    ];
                @endphp

                <div class="mt-4 divide-y divide-slate-100 sm:mt-5">
                    @foreach ($quickMenus as $menu)
                        <a
                            href="{{ isset($menu['event']) ? '#' : (\Illuminate\Support\Facades\Route::has($menu['route']) ? route($menu['route']) : url('/karyawan/riwayat')) }}"
                            @if (isset($menu['event']))
                                @click.prevent="Livewire.dispatch('{{ $menu['event'] }}')"
                            @else
                                wire:navigate
                            @endif
                            class="group flex items-center justify-between gap-3 rounded-xl px-1.5 py-3.5 transition-colors hover:bg-slate-50 sm:gap-4 sm:px-2"
                        >
                            <div class="flex min-w-0 items-center gap-3 sm:gap-3.5">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl sm:h-11 sm:w-11 {{ $menu['tone'] }}">
                                    <x-ui.icon :name="$menu['icon']" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-slate-900 group-hover:text-blue-700">
                                        {{ $menu['title'] }}
                                    </p>
                                    <p class="mt-0.5 truncate text-xs text-slate-500">
                                        {{ $menu['subtitle'] }}
                                    </p>
                                </div>
                            </div>

                            <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform group-hover:translate-x-1 group-hover:text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6" />
                            </svg>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    {{-- 4. Presensi Terakhir --}}
    <section
        aria-labelledby="presensi-terakhir-title"
        class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white p-4 shadow-2xs sm:p-0"
    >
        <div class="flex items-center justify-between gap-3 pb-4 sm:px-6 sm:py-5">
            <div>
                <h2 id="presensi-terakhir-title" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                    Presensi terakhir
                </h2>
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">
                    Catatan kehadiran terbarumu.
                </p>
            </div>

            <a
                href="{{ \Illuminate\Support\Facades\Route::has('karyawan.rekap.index') ? route('karyawan.rekap.index') : '#' }}"
                wire:navigate
                class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2 py-1.5 text-xs font-semibold text-blue-600 transition-colors hover:bg-blue-50 sm:px-2.5 sm:text-sm"
            >
                <span>Lihat semua</span>
                <x-ui.icon name="arrow-right" class="h-3.5 w-3.5 sm:h-4 sm:w-4" />
            </a>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-100 sm:rounded-none sm:border-x-0 sm:border-b-0">
            <table class="w-full min-w-[600px] border-collapse text-left">
                <thead class="bg-slate-50/90">
                    <tr class="text-xs font-semibold text-slate-500">
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-3.5">Tanggal</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-3.5">Presensi masuk</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-3.5">Presensi pulang</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-3.5">Status</th>
                        <th scope="col" class="px-4 py-3 sm:px-6 sm:py-3.5">Lokasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                    @foreach ($recentAttendances as $row)
                        <tr class="transition-colors hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-4 py-3.5 sm:px-6 sm:py-4">
                                <div class="flex items-center gap-2 font-medium text-slate-800 sm:gap-2.5">
                                    <x-ui.icon name="calendar" class="h-4 w-4 text-slate-400" />
                                    <span>{{ $row['date_label'] }}</span>
                                    @if ($row['is_today'])
                                        <span class="rounded-md bg-blue-50 px-2 py-0.5 text-[10px] font-semibold text-blue-600 sm:text-[11px]">
                                            Hari ini
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-800 tabular-nums sm:px-6 sm:py-4">
                                {{ $row['clock_in'] }}
                                <span class="text-[11px] font-normal text-slate-400 sm:text-xs">WIB</span>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-slate-800 tabular-nums sm:px-6 sm:py-4">
                                @if ($row['clock_out'])
                                    {{ $row['clock_out'] }}
                                    <span class="text-[11px] font-normal text-slate-400 sm:text-xs">WIB</span>
                                @else
                                    <span class="font-normal text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5 sm:px-6 sm:py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-lg bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 sm:text-xs">
                                    <span class="h-1.5 w-1.5 rounded-full bg-blue-600"></span>
                                    {{ $row['status'] }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-4 py-3.5 text-slate-600 sm:px-6 sm:py-4">
                                <div class="inline-flex items-center gap-1.5 text-xs sm:text-sm">
                                    <svg class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10Z" />
                                        <circle cx="12" cy="11" r="2.5" />
                                    </svg>
                                    <span>{{ $row['location'] }}</span>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Catatan Motivasi Bawah --}}
    <p class="pt-1 text-left text-[11px] text-slate-400 sm:text-center sm:text-xs">
        Hadir tepat waktu, mulai hari dengan lebih baik.
    </p>

    {{-- =======================================================================
         5. POPUP / BOTTOM SHEET PRESENSI
       ======================================================================= --}}
    @if ($showAttendanceModal)
        <div
            x-data="{
                startY: 0,
                dragY: 0,
                dragging: false,
                savedScrollY: 0,
                liveTime: '',
                liveDate: '{{ $shortDate }}',
                officeLat: {{ (float) $today['latitude'] }},
                officeLng: {{ (float) $today['longitude'] }},
                radiusMeters: {{ (int) $today['radius_meters'] }},
                officeName: @js($today['location']),
                distanceMeters: null,
                withinRadius: false,
                locating: true,
                mapInstance: null,
                userLatLng: null,
                clockTimer: null,
                resizeTimers: [],
                satelliteMode: false,
                roadLayer: null,
                satelliteLayer: null,

                updateClock() {
                    const now = new Date();
                    const wib = new Date(now.toLocaleString('en-US', { timeZone: 'Asia/Jakarta' }));
                    const hh = String(wib.getHours()).padStart(2, '0');
                    const mm = String(wib.getMinutes()).padStart(2, '0');
                    this.liveTime = `${hh}:${mm} WIB`;
                },

                calcDistance(lat1, lon1, lat2, lon2) {
                    const R = 6371000;
                    const toRad = (v) => (v * Math.PI) / 180;
                    const dLat = toRad(lat2 - lat1);
                    const dLon = toRad(lon2 - lon1);
                    const a =
                        Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
                        Math.sin(dLon / 2) * Math.sin(dLon / 2);
                    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                    return Math.round(R * c);
                },

                lockScroll() {
                    this.savedScrollY = window.scrollY;
                    document.body.style.position = 'fixed';
                    document.body.style.top = `-${this.savedScrollY}px`;
                    document.body.style.left = '0';
                    document.body.style.right = '0';
                    document.body.style.width = '100%';
                    document.body.style.overflow = 'hidden';
                },

                unlockScroll() {
                    if (this.clockTimer) clearInterval(this.clockTimer);
                    this.resizeTimers.forEach((t) => clearTimeout(t));
                    this.resizeTimers = [];
                    if (this.mapInstance) {
                        this.mapInstance.remove();
                        this.mapInstance = null;
                    }
                    document.body.style.position = '';
                    document.body.style.top = '';
                    document.body.style.left = '';
                    document.body.style.right = '';
                    document.body.style.width = '';
                    document.body.style.overflow = '';
                    window.scrollTo(0, this.savedScrollY);
                },

                closePopup() {
                    this.dragging = false;
                    this.dragY = 0;
                    this.unlockScroll();
                    $wire.closeAttendanceModal();
                },

                beginDrag(clientY) {
                    this.startY = clientY;
                    this.dragging = true;
                },

                moveDrag(clientY) {
                    if (!this.dragging) return;
                    const delta = clientY - this.startY;
                    this.dragY = delta > 0 ? delta : 0;
                },

                endDrag() {
                    if (!this.dragging) return;
                    this.dragging = false;
                    if (this.dragY > 75) {
                        this.closePopup();
                        return;
                    }
                    this.dragY = 0;
                },

                recenterMap() {
                    if (!this.mapInstance) return;
                    this.mapInstance.invalidateSize();
                    if (this.userLatLng) {
                        const bounds = window.L.latLngBounds([
                            [this.officeLat, this.officeLng],
                            this.userLatLng,
                        ]);
                        this.mapInstance.fitBounds(bounds, { padding: [36, 36], maxZoom: 17 });
                    } else {
                        this.mapInstance.setView([this.officeLat, this.officeLng], 17);
                    }
                },

                toggleMapLayer() {
                    if (!this.mapInstance || !this.roadLayer || !this.satelliteLayer) return;
                    this.satelliteMode = !this.satelliteMode;
                    if (this.satelliteMode) {
                        this.mapInstance.removeLayer(this.roadLayer);
                        this.mapInstance.addLayer(this.satelliteLayer);
                    } else {
                        this.mapInstance.removeLayer(this.satelliteLayer);
                        this.mapInstance.addLayer(this.roadLayer);
                    }
                    this.mapInstance.invalidateSize();
                },

                ensureLeafletLoaded(callback) {
                    if (!document.getElementById('leaflet-css-cdn')) {
                        const link = document.createElement('link');
                        link.id = 'leaflet-css-cdn';
                        link.rel = 'stylesheet';
                        link.href = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';
                        document.head.appendChild(link);
                    }

                    if (typeof window.L !== 'undefined') {
                        callback();
                        return;
                    }

                    const existingScript = document.getElementById('leaflet-js-cdn');
                    if (existingScript) {
                        existingScript.addEventListener('load', callback, { once: true });
                        return;
                    }

                    const script = document.createElement('script');
                    script.id = 'leaflet-js-cdn';
                    script.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                    script.onload = callback;
                    document.head.appendChild(script);
                },

                initMapAndClock() {
                    this.updateClock();
                    this.clockTimer = setInterval(() => this.updateClock(), 1000);

                    this.ensureLeafletLoaded(() => {
                        setTimeout(() => {
                            const container = this.$refs.mapContainer;
                            if (!container || typeof window.L === 'undefined') return;

                            if (this.mapInstance) {
                                this.mapInstance.remove();
                                this.mapInstance = null;
                            }

                            const map = window.L.map(container, {
                                center: [this.officeLat, this.officeLng],
                                zoom: 17,
                                zoomControl: false,
                                attributionControl: false,
                            });
                            this.mapInstance = map;

                            this.roadLayer = window.L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                                maxZoom: 20,
                            });
                            this.satelliteLayer = window.L.tileLayer('https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}', {
                                maxZoom: 20,
                            });
                            this.roadLayer.addTo(map);

                            // Radius Area Kantor (dari backend)
                            window.L.circle([this.officeLat, this.officeLng], {
                                color: '#f59e0b',
                                fillColor: '#fbbf24',
                                fillOpacity: 0.18,
                                weight: 2,
                                radius: this.radiusMeters,
                            }).addTo(map);

                            // Pin Lokasi Kantor (Kuning)
                            const officeIcon = window.L.divIcon({
                                className: '',
                                html: `<div style='width:20px;height:20px;border-radius:9999px;background:#f59e0b;border:3px solid #ffffff;box-shadow:0 2px 8px rgba(245,158,11,0.6);'></div>`,
                                iconSize: [20, 20],
                                iconAnchor: [10, 10],
                            });
                            window.L.marker([this.officeLat, this.officeLng], { icon: officeIcon }).addTo(map);

                            // Pin Lokasi Saya (Biru)
                            const userIcon = window.L.divIcon({
                                className: '',
                                html: `<div style='width:18px;height:18px;border-radius:9999px;background:#2563eb;border:3px solid #ffffff;box-shadow:0 2px 8px rgba(37,99,235,0.6);'></div>`,
                                iconSize: [18, 18],
                                iconAnchor: [9, 9],
                            });
                            let userMarker = null;

                            if (navigator.geolocation) {
                                navigator.geolocation.getCurrentPosition(
                                    (pos) => {
                                        if (!this.mapInstance) return;
                                        const uLat = pos.coords.latitude;
                                        const uLng = pos.coords.longitude;
                                        this.userLatLng = [uLat, uLng];
                                        const dist = this.calcDistance(this.officeLat, this.officeLng, uLat, uLng);
                                        this.distanceMeters = dist;
                                        this.withinRadius = dist <= this.radiusMeters;
                                        this.locating = false;

                                        if (!userMarker) {
                                            userMarker = window.L.marker(this.userLatLng, { icon: userIcon }).addTo(map);
                                        } else {
                                            userMarker.setLatLng(this.userLatLng);
                                        }

                                        const bounds = window.L.latLngBounds([
                                            [this.officeLat, this.officeLng],
                                            this.userLatLng,
                                        ]);
                                        map.fitBounds(bounds, { padding: [36, 36], maxZoom: 17 });
                                        map.invalidateSize();
                                    },
                                    () => {
                                        this.locating = false;
                                        this.distanceMeters = null;
                                        this.withinRadius = false;
                                        map.invalidateSize();
                                    },
                                    { enableHighAccuracy: true, timeout: 6000 }
                                );
                            } else {
                                this.locating = false;
                                this.withinRadius = false;
                            }

                            this.resizeTimers = [
                                setTimeout(() => map.invalidateSize(), 120),
                                setTimeout(() => map.invalidateSize(), 400),
                                setTimeout(() => map.invalidateSize(), 900),
                            ];
                        }, 80);
                    });
                }
            }"
            x-init="lockScroll(); initMapAndClock();"
            x-on:remove="unlockScroll()"
            x-on:touchmove.window="if (dragging) { $event.preventDefault(); moveDrag($event.touches[0].clientY); }"
            x-on:touchend.window="endDrag()"
            x-on:mousemove.window="if (dragging) { moveDrag($event.clientY); }"
            x-on:mouseup.window="endDrag()"
            class="fixed inset-0 z-50 flex touch-none items-end justify-center overflow-hidden bg-slate-900/50 backdrop-blur-xs sm:items-center sm:p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="attendance-modal-title"
        >
            {{-- Kontainer Bottom Sheet / Modal --}}
            <div
                x-bind:style="dragY > 0 ? `transform: translateY(${dragY}px); transition: none;` : ''"
                class="relative z-10 flex max-h-[92dvh] w-full max-w-[460px] touch-auto flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl transition-transform duration-200 sm:max-h-[90vh] sm:rounded-3xl"
            >
                {{-- Drag Handle (-) di Atas Tengah untuk Geser ke Bawah Menutup --}}
                <div
                    x-on:touchstart.passive="beginDrag($event.touches[0].clientY)"
                    x-on:mousedown.prevent="beginDrag($event.clientY)"
                    class="flex w-full cursor-grab touch-none items-center justify-center pt-2.5 pb-1 select-none active:cursor-grabbing"
                    title="Geser ke bawah untuk menutup"
                    aria-label="Geser ke bawah untuk menutup"
                >
                    <span class="h-1.5 w-11 rounded-full bg-slate-300 transition-colors hover:bg-slate-400"></span>
                </div>

                {{-- Header Sheet dengan Tombol X Kembali ke Beranda --}}
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3 sm:px-6 sm:py-4">
                    <h3 id="attendance-modal-title" class="text-base font-bold tracking-tight text-slate-900 sm:text-lg">
                        {{ $isClockOut ? 'Presensi Pulang' : 'Presensi Masuk' }}
                    </h3>

                    <button
                        type="button"
                        x-on:click="closePopup()"
                        title="Kembali ke beranda"
                        aria-label="Kembali ke beranda"
                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-full bg-slate-100 text-slate-600 transition-colors hover:bg-slate-200 hover:text-slate-900"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                @if ($attendanceStep === 'confirm')
                    <div class="flex-1 overflow-y-auto px-5 pt-3.5 pb-6 sm:px-6 sm:pb-7">

                        {{-- MAPS DI ATAS KOTAK RADIUS (TINGGI EKSPLISIT AGAR SELALU MUNCUL) --}}
                        <div
                            style="height: 190px; min-height: 190px; width: 100%;"
                            class="relative overflow-hidden rounded-2xl border border-slate-200/90 bg-slate-100 shadow-2xs"
                        >
                            <div
                                wire:ignore
                                x-ref="mapContainer"
                                style="height: 190px; min-height: 190px; width: 100%;"
                                class="z-0"
                            ></div>

                            {{-- Kontrol Kanan Atas (Recenter Lokasi & Ganti Layer Peta/Satelit) --}}
                            <div class="absolute top-2.5 right-2.5 z-[400] flex flex-col gap-2">
                                <button
                                    type="button"
                                    x-on:click="recenterMap()"
                                    title="Pusatkan ke lokasi"
                                    aria-label="Pusatkan ke lokasi"
                                    class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl border border-slate-200/90 bg-white/95 text-blue-600 shadow-sm backdrop-blur-xs transition-colors hover:bg-white"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <circle cx="12" cy="12" r="3" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v3m0 14v3M2 12h3m14 0h3" />
                                    </svg>
                                </button>

                                <button
                                    type="button"
                                    x-on:click="toggleMapLayer()"
                                    title="Ganti mode peta"
                                    aria-label="Ganti mode peta"
                                    x-bind:class="satelliteMode ? 'bg-blue-600 text-white border-blue-600' : 'bg-white/95 text-slate-700 border-slate-200/90'"
                                    class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl border shadow-sm backdrop-blur-xs transition-colors"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m12 2 9 4.5-9 4.5-9-4.5L12 2Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m3 11.5 9 4.5 9-4.5" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m3 17 9 4.5 9-4.5" />
                                    </svg>
                                </button>
                            </div>

                            {{-- Legenda Pin Kuning (Kantor) & Biru (Lokasi Saya) --}}
                            <div class="pointer-events-none absolute bottom-2.5 left-2.5 z-[400] flex items-center gap-2.5 rounded-xl bg-white/95 px-2.5 py-1 text-[10px] font-semibold text-slate-700 shadow-xs backdrop-blur-xs">
                                <span class="inline-flex items-center gap-1">
                                    <span class="h-2.5 w-2.5 rounded-full bg-amber-500 ring-2 ring-amber-200"></span>
                                    Kantor
                                </span>
                                <span class="inline-flex items-center gap-1">
                                    <span class="h-2.5 w-2.5 rounded-full bg-blue-600 ring-2 ring-blue-200"></span>
                                    Lokasi saya
                                </span>
                            </div>
                        </div>

                        {{-- 1. Kotak Status Radius & Jarak --}}
                        <div
                            class="mt-3 flex items-center justify-between gap-3 rounded-2xl border px-4 py-3.5 transition-colors"
                            x-bind:class="withinRadius
                                ? 'border-emerald-200/80 bg-[#eafaf3]'
                                : 'border-amber-200/80 bg-[#fdf8e8]'"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <span
                                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl"
                                    x-bind:class="withinRadius ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-600'"
                                >
                                    <template x-if="withinRadius">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </template>
                                    <template x-if="!withinRadius">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" />
                                        </svg>
                                    </template>
                                </span>

                                <div class="min-w-0">
                                    <p
                                        class="truncate text-sm font-bold"
                                        x-bind:class="withinRadius ? 'text-emerald-800' : 'text-amber-800'"
                                        x-text="locating ? 'Memeriksa lokasi...' : (withinRadius ? 'Dalam Radius Kantor' : 'Di Luar Radius')"
                                    ></p>
                                    <p
                                        class="truncate text-xs"
                                        x-bind:class="withinRadius ? 'text-emerald-700/80' : 'text-amber-700/80'"
                                        x-text="withinRadius
                                            ? `Berada di dalam batas radius ${radiusMeters}m`
                                            : 'Lokasi Anda berada di luar area'"
                                    ></p>
                                </div>
                            </div>

                            <div class="shrink-0 text-right">
                                <p
                                    class="text-base font-bold tabular-nums"
                                    x-bind:class="withinRadius ? 'text-emerald-700' : 'text-amber-700'"
                                    x-text="distanceMeters !== null ? `${distanceMeters} m` : '— m'"
                                ></p>
                                <p class="text-[11px] text-slate-500">
                                    Jarak Anda
                                </p>
                            </div>
                        </div>

                        {{-- 2. Kotak Tanggal Presensi & Waktu Presensi Realtime --}}
                        <div class="mt-3 grid grid-cols-2 divide-x divide-slate-200/80 rounded-2xl border border-slate-200/80 bg-slate-50/70 py-3">
                            <div class="flex items-center gap-2.5 px-3.5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                    <x-ui.icon name="calendar" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-medium text-slate-400">Tanggal Presensi</p>
                                    <p class="truncate text-xs font-bold text-slate-800 sm:text-sm" x-text="liveDate"></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 px-3.5">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                    <x-ui.icon name="clock" class="h-4 w-4" />
                                </span>
                                <div class="min-w-0">
                                    <p class="text-[11px] font-medium text-slate-400">Waktu Presensi</p>
                                    <p class="truncate text-xs font-bold text-slate-800 tabular-nums sm:text-sm" x-text="liveTime"></p>
                                </div>
                            </div>
                        </div>

                        {{-- 3. Lokasi Kantor (dari Backend) --}}
                        <div class="mt-3 flex items-center gap-3 rounded-2xl border border-slate-100 bg-slate-50/60 px-4 py-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.686-6-10a6 6 0 1 1 12 0c0 4.314-6 10-6 10Z" />
                                    <circle cx="12" cy="11" r="2.5" />
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                    Lokasi Kantor
                                </p>
                                <p class="truncate text-xs font-bold text-slate-800 sm:text-sm" x-text="officeName"></p>
                            </div>
                        </div>

                        {{-- 4. Tombol Aksi Utama --}}
                        <button
                            type="button"
                            x-bind:disabled="!withinRadius"
                            x-on:click="if (withinRadius) { $wire.confirmAttendance(liveTime.replace(' WIB', '')); }"
                            x-bind:class="withinRadius
                                ? 'bg-blue-600 text-white hover:bg-blue-700 cursor-pointer shadow-xs'
                                : 'bg-slate-200/80 text-slate-400 cursor-not-allowed'"
                            class="mt-4 w-full rounded-xl py-3.5 text-center text-sm font-semibold transition-all"
                        >
                            <span x-text="withinRadius ? 'Konfirmasi presensi' : 'Di Luar Radius Kantor'"></span>
                        </button>
                    </div>
                @else
                    {{-- TAHAP 2: PRESENSI BERHASIL --}}
                    <div class="px-6 py-7 text-center">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>

                        <h4 class="mt-5 text-lg font-bold tracking-tight text-slate-900">
                            {{ $isClockOut ? 'Presensi pulang berhasil' : 'Presensi masuk berhasil' }}
                        </h4>

                        <p class="mt-2 text-xs leading-relaxed text-slate-500 sm:text-sm">
                            Waktu {{ $isClockOut ? 'pulang' : 'masuk' }} tercatat pukul <span class="font-semibold text-slate-700">{{ $recordedTime }} WIB</span>.<br>
                            Terima kasih atas kerja kerasmu hari ini.
                        </p>

                        <button
                            type="button"
                            x-on:click="closePopup()"
                            class="mt-7 w-full cursor-pointer rounded-xl bg-blue-600 py-3.5 text-center text-sm font-semibold text-white shadow-xs transition-colors hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 active:scale-[0.99]"
                        >
                            Kembali ke beranda
                        </button>
                    </div>
                @endif

            </div>
        </div>
    @endif

</div>
