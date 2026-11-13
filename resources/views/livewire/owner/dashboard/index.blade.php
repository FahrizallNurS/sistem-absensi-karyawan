<div class="owner-dashboard mx-auto flex w-full min-w-0 max-w-[1600px] flex-col gap-5 text-[#172033] max-[760px]:gap-4">

    {{-- Banner sambutan --}}
    <section class="owner-dashboard-welcome rounded-2xl border border-[#dce7ff] bg-[linear-gradient(110deg,#eef4ff_0%,#f8faff_70%,#ffffff_100%)] px-[26px] py-6 max-[760px]:p-5">
        <h1 class="mt-0 mb-1.5 text-[clamp(21px,2vw,26px)] font-[750] leading-[1.25] tracking-[-0.035em] text-[#14223a]">
            Hi, {{ $this->ownerName }}!
        </h1>
        <p class="m-0 text-[13px] leading-[1.65] text-[#66758e]">
            Pantau operasional, aktivitas administrator,
            dan kestabilan sistem Anda secara real-time.
        </p>
    </section>

    {{-- Kartu statistik --}}
    <section class="owner-stat-grid grid min-w-0 grid-cols-5 gap-[13px] max-[1180px]:grid-cols-3 max-[760px]:grid-cols-2 max-[760px]:gap-[10px] max-[420px]:grid-cols-2">

        {{-- Karyawan Aktif --}}
        <a href="{{ route('owner.karyawan') }}"
           class="owner-stat-card owner-stat-employees group relative flex min-h-24 min-w-0 flex-col overflow-hidden rounded-[14px] border border-[#e3eaf7] bg-white px-[13px] pt-3 pb-[11px] text-[#14213a] no-underline transition-[transform,box-shadow,border-color] duration-[180ms] hover:-translate-y-0.5 hover:shadow-[0_8px_22px_rgb(22_43_82_/_8%)] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-[3px] max-[760px]:min-h-[122px] max-[760px]:p-[11px]"
           aria-label="Buka halaman Data Karyawan">
            <div class="owner-stat-top mb-2 flex items-center justify-between gap-[7px]">
                <span class="owner-stat-icon inline-flex h-8 w-8 flex-none items-center justify-center rounded-[9px] bg-white/80 text-[#2459df]">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round" class="block h-[18px] w-[18px]">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </span>
                <span class="owner-stat-tag inline-flex max-w-[calc(100%_-_39px)] items-center justify-center rounded-md bg-white/70 px-[7px] py-1 text-right text-[9px] font-[750] leading-[1.2] tracking-[0.035em] text-[#2459df] whitespace-normal max-[420px]:text-[8px]">KARYAWAN AKTIF</span>
            </div>

            <div class="owner-stat-value mt-auto flex items-center justify-center pr-[22px] text-[clamp(24px,2vw,30px)] font-[750] leading-none tabular-nums text-[#2459df] max-[420px]:text-[25px]">{{ number_format($this->dashboardStats['employees'] ?? 0, 0, ',', '.') }}</div>

            <span class="owner-stat-arrow absolute right-3 bottom-[9px] text-[19px] leading-none text-current opacity-[0.65] transition-[transform,opacity] duration-[180ms] group-hover:translate-x-[3px] group-hover:opacity-100">→</span>
        </a>

        {{-- Izin --}}
        <a href="{{ route('owner.pengajuan', ['type' => 'izin']) }}"
           class="owner-stat-card owner-stat-izin group relative flex min-h-24 min-w-0 flex-col overflow-hidden rounded-[14px] border border-transparent bg-[#f0ebff] px-[13px] pt-3 pb-[11px] text-[#14213a] no-underline transition-[transform,box-shadow,border-color] duration-[180ms] hover:-translate-y-0.5 hover:shadow-[0_8px_22px_rgb(22_43_82_/_8%)] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-[3px] max-[760px]:min-h-[122px] max-[760px]:p-[11px]"
           aria-label="Buka halaman Pengajuan Izin">
            <div class="owner-stat-top mb-2 flex items-center justify-between gap-[7px]">
                <span class="owner-stat-icon inline-flex h-8 w-8 flex-none items-center justify-center rounded-[9px] bg-white/80 text-[#7644d8]">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round" class="block h-[18px] w-[18px]">
                        <rect x="4" y="5" width="16" height="16" rx="2"/>
                        <path d="M8 3v4M16 3v4M4 10h16"/>
                        <path d="m9 14 6 4M15 14l-6 4"/>
                    </svg>
                </span>
                <span class="owner-stat-tag inline-flex max-w-[calc(100%_-_39px)] items-center justify-center rounded-md bg-white/70 px-[7px] py-1 text-right text-[9px] font-[750] leading-[1.2] tracking-[0.035em] text-[#7644d8] whitespace-normal max-[420px]:text-[8px]">IZIN</span>
            </div>

            <div class="owner-stat-value mt-auto flex items-center justify-center pr-[22px] text-[clamp(24px,2vw,30px)] font-[750] leading-none tabular-nums text-[#7644d8] max-[420px]:text-[25px]">{{ number_format($this->dashboardStats['izin'] ?? 0, 0, ',', '.') }}</div>

            <span class="owner-stat-arrow absolute right-3 bottom-[9px] text-[19px] leading-none text-current opacity-[0.65] transition-[transform,opacity] duration-[180ms] group-hover:translate-x-[3px] group-hover:opacity-100">→</span>
        </a>

        {{-- Cuti --}}
        <a href="{{ route('owner.pengajuan', ['type' => 'cuti']) }}"
           class="owner-stat-card owner-stat-cuti group relative flex min-h-24 min-w-0 flex-col overflow-hidden rounded-[14px] border border-transparent bg-[#e8f8ef] px-[13px] pt-3 pb-[11px] text-[#14213a] no-underline transition-[transform,box-shadow,border-color] duration-[180ms] hover:-translate-y-0.5 hover:shadow-[0_8px_22px_rgb(22_43_82_/_8%)] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-[3px] max-[760px]:min-h-[122px] max-[760px]:p-[11px]"
           aria-label="Buka halaman Pengajuan Cuti">
            <div class="owner-stat-top mb-2 flex items-center justify-between gap-[7px]">
                <span class="owner-stat-icon inline-flex h-8 w-8 flex-none items-center justify-center rounded-[9px] bg-white/80 text-[#16864a]">
                    <svg xmlns="http://www.w3.org/2000/svg" 
                        width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" 
                        class="lucide lucide-parasol preview-icon block h-[18px] w-[18px]">
                        <path d="M12.5 11.134 18.196 21"/>
                        <path d="M20.425 5.299a10 10 0 0 0-16.941 9.78c.183.563.843.774 1.355.478L20.16 6.711c.512-.296.66-.973.264-1.413"/>
                        <path d="M21 21H3"/>
                    </svg>
                </span>
                <span class="owner-stat-tag inline-flex max-w-[calc(100%_-_39px)] items-center justify-center rounded-md bg-white/70 px-[7px] py-1 text-right text-[9px] font-[750] leading-[1.2] tracking-[0.035em] text-[#16864a] whitespace-normal max-[420px]:text-[8px]">CUTI</span>
            </div>

            <div class="owner-stat-value mt-auto flex items-center justify-center pr-[22px] text-[clamp(24px,2vw,30px)] font-[750] leading-none tabular-nums text-[#16864a] max-[420px]:text-[25px]">{{ number_format($this->dashboardStats['cuti'] ?? 0, 0, ',', '.') }}</div>

            <span class="owner-stat-arrow absolute right-3 bottom-[9px] text-[19px] leading-none text-current opacity-[0.65] transition-[transform,opacity] duration-[180ms] group-hover:translate-x-[3px] group-hover:opacity-100">→</span>
        </a>

        {{-- Lembur --}}
        <a href="{{ route('owner.pengajuan', ['type' => 'lembur']) }}"
           class="owner-stat-card owner-stat-lembur group relative flex min-h-24 min-w-0 flex-col overflow-hidden rounded-[14px] border border-transparent bg-[#fff2e5] px-[13px] pt-3 pb-[11px] text-[#14213a] no-underline transition-[transform,box-shadow,border-color] duration-[180ms] hover:-translate-y-0.5 hover:shadow-[0_8px_22px_rgb(22_43_82_/_8%)] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-[3px] max-[760px]:min-h-[122px] max-[760px]:p-[11px]"
           aria-label="Buka halaman Pengajuan Lembur">
            <div class="owner-stat-top mb-2 flex items-center justify-between gap-[7px]">
                <span class="owner-stat-icon inline-flex h-8 w-8 flex-none items-center justify-center rounded-[9px] bg-white/80 text-[#c66b1a]">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round" class="block h-[18px] w-[18px]">
                        <circle cx="12" cy="13" r="8"/>
                        <path d="M12 9v4l2.5 1.5M9 2h6M12 2v3"/>
                    </svg>
                </span>
                <span class="owner-stat-tag inline-flex max-w-[calc(100%_-_39px)] items-center justify-center rounded-md bg-white/70 px-[7px] py-1 text-right text-[9px] font-[750] leading-[1.2] tracking-[0.035em] text-[#c66b1a] whitespace-normal max-[420px]:text-[8px]">LEMBUR</span>
            </div>

            <div class="owner-stat-value mt-auto flex items-center justify-center pr-[22px] text-[clamp(24px,2vw,30px)] font-[750] leading-none tabular-nums text-[#c66b1a] max-[420px]:text-[25px]">{{ number_format($this->dashboardStats['lembur'] ?? 0, 0, ',', '.') }}</div>

            <span class="owner-stat-arrow absolute right-3 bottom-[9px] text-[19px] leading-none text-current opacity-[0.65] transition-[transform,opacity] duration-[180ms] group-hover:translate-x-[3px] group-hover:opacity-100">→</span>
        </a>

        {{-- Reimbursement --}}
        <a href="{{ route('owner.pengajuan', ['type' => 'reimbursement']) }}"
           class="owner-stat-card owner-stat-reimbursement group relative flex min-h-24 min-w-0 flex-col overflow-hidden rounded-[14px] border border-transparent bg-[#fff0f2] px-[13px] pt-3 pb-[11px] text-[#14213a] no-underline transition-[transform,box-shadow,border-color] duration-[180ms] hover:-translate-y-0.5 hover:shadow-[0_8px_22px_rgb(22_43_82_/_8%)] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-[3px] max-[760px]:min-h-[122px] max-[760px]:p-[11px]"
           aria-label="Buka halaman Pengajuan Reimbursement">
            <div class="owner-stat-top mb-2 flex items-center justify-between gap-[7px]">
                <span class="owner-stat-icon inline-flex h-8 w-8 flex-none items-center justify-center rounded-[9px] bg-white/80 text-[#cc405c]">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round" class="block h-[18px] w-[18px]">
                        <rect x="5" y="3" width="14" height="18" rx="2"/>
                        <path d="M9 7h6M9 11h6M9 15h2M9 18h6"/>
                    </svg>
                </span>
                <span class="owner-stat-tag inline-flex max-w-[calc(100%_-_39px)] items-center justify-center rounded-md bg-white/70 px-[7px] py-1 text-right text-[9px] font-[750] leading-[1.2] tracking-[0.035em] text-[#cc405c] whitespace-normal max-[420px]:text-[8px]">REIMBURSEMENT</span>
            </div>

            <div class="owner-stat-value mt-auto flex items-center justify-center pr-[22px] text-[clamp(24px,2vw,30px)] font-[750] leading-none tabular-nums text-[#cc405c] max-[420px]:text-[25px]">{{ number_format($this->dashboardStats['reimbursement'] ?? 0, 0, ',', '.') }}</div>

            <span class="owner-stat-arrow absolute right-3 bottom-[9px] text-[19px] leading-none text-current opacity-[0.65] transition-[transform,opacity] duration-[180ms] group-hover:translate-x-[3px] group-hover:opacity-100">→</span>
        </a>

    </section>

        {{-- Statistik presensi --}}
    <section class="owner-chart-card min-w-0 overflow-hidden rounded-[15px] border border-[#e4eaf3] bg-white px-[22px] pt-[21px] pb-[17px] max-[760px]:px-[15px] max-[760px]:pt-[17px] max-[760px]:pb-[14px]">
        <div class="owner-chart-header mb-[13px] flex items-center justify-between gap-4 max-[760px]:items-start max-[760px]:flex-col">
            <div>
                <h2 class="mt-0 mb-1 text-[17px] font-[720] leading-[1.35] text-[#17243b]">Statistik Presensi</h2>
                <p class="m-0 text-[12px] leading-[1.5] text-[#71809a]" aria-live="polite">
                    {{ $this->chartViewData['description'] }}
                </p>
            </div>

            <div class="owner-chart-filters inline-flex max-w-full flex-none items-center gap-[3px] rounded-[9px] border border-[#e9eef6] bg-[#f7f9fc] p-1"
                 role="group"
                 aria-label="Periode statistik">
                <button type="button" wire:click="setChartPeriod('today')" wire:loading.attr="disabled" @class([
                    'min-h-[30px] rounded-md border-0 px-[10px] py-1.5 text-[11px] font-semibold transition-colors duration-[160ms] hover:text-[#285eea] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-2 max-[760px]:px-2 max-[760px]:text-[10px]',
                    'bg-white text-[#1749cb] shadow-[0_1px_4px_rgb(20_43_87_/_10%)]' => $chartPeriod === 'today',
                    'bg-transparent text-[#687790]' => $chartPeriod !== 'today',
                ]) aria-pressed="{{ $chartPeriod === 'today' ? 'true' : 'false' }}">
                    Hari Ini
                </button>

                <button type="button" wire:click="setChartPeriod('week')" wire:loading.attr="disabled" @class([
                    'min-h-[30px] rounded-md border-0 px-[10px] py-1.5 text-[11px] font-semibold transition-colors duration-[160ms] hover:text-[#285eea] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-2 max-[760px]:px-2 max-[760px]:text-[10px]',
                    'bg-white text-[#1749cb] shadow-[0_1px_4px_rgb(20_43_87_/_10%)]' => $chartPeriod === 'week',
                    'bg-transparent text-[#687790]' => $chartPeriod !== 'week',
                ]) aria-pressed="{{ $chartPeriod === 'week' ? 'true' : 'false' }}">
                    7 Hari Terakhir
                </button>

                <button type="button" wire:click="setChartPeriod('month')" wire:loading.attr="disabled" @class([
                    'min-h-[30px] rounded-md border-0 px-[10px] py-1.5 text-[11px] font-semibold transition-colors duration-[160ms] hover:text-[#285eea] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-2 max-[760px]:px-2 max-[760px]:text-[10px]',
                    'bg-white text-[#1749cb] shadow-[0_1px_4px_rgb(20_43_87_/_10%)]' => $chartPeriod === 'month',
                    'bg-transparent text-[#687790]' => $chartPeriod !== 'month',
                ]) aria-pressed="{{ $chartPeriod === 'month' ? 'true' : 'false' }}">
                    30 Hari
                </button>
            </div>
        </div>

        @if (! $this->chartViewData['available'])
            <div class="owner-chart-empty flex min-h-[190px] items-center justify-center rounded-[10px] border border-dashed border-[#dce4f0] bg-[#fafbfd] p-6 text-center text-[12px] leading-[1.6] text-[#77859a]" role="status">
                {{ $this->chartViewData['empty_message'] }}
            </div>
        @else
        <div class="owner-chart-scroll w-full min-w-0 overflow-x-auto [scrollbar-width:thin]">
            <svg class="owner-chart-svg block h-auto w-full min-w-[520px] overflow-visible"
                 viewBox="0 0 720 250"
                 role="img"
                 aria-label="Grafik garis jumlah karyawan hadir dan tidak hadir">

                <g class="owner-chart-grid">
                    @foreach ($this->chartViewData['grid'] as $tick)
                        <line x1="64" y1="{{ $tick['y'] }}" x2="690" y2="{{ $tick['y'] }}" class="stroke-[#edf1f7] [stroke-width:1]" />
                        <text x="56" y="{{ $tick['y'] + 4 }}" text-anchor="end" class="fill-[#8a99af] text-[12px]">{{ $tick['value'] }}</text>
                    @endforeach
                </g>

                <polygon class="owner-chart-area fill-[rgb(40_100_237_/_7%)]" points="{{ $this->chartViewData['area'] }}" />

                <polyline class="owner-chart-line owner-chart-line-hadir fill-none stroke-[#2864ed] stroke-[2.6] [stroke-linecap:round] [stroke-linejoin:round]" points="{{ $this->chartViewData['present_line'] }}" />

                <polyline class="owner-chart-line owner-chart-line-tidak fill-none stroke-[#e8a13b] stroke-[2.2] [stroke-linecap:round] [stroke-linejoin:round]" points="{{ $this->chartViewData['absent_line'] }}" />

                @foreach ($this->chartViewData['present_points'] as $index => $point)
                    <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" class="stroke-white stroke-2 fill-[#2864ed]"><title>{{ $this->chartViewData['labels'][$index] }}: {{ $this->dashboardChartData[$chartPeriod]['hadir'][$index] }}</title></circle>
                @endforeach
                @foreach ($this->chartViewData['absent_points'] as $index => $point)
                    <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4" class="stroke-white stroke-2 fill-[#e8a13b]"><title>{{ $this->chartViewData['labels'][$index] }}: {{ $this->dashboardChartData[$chartPeriod]['tidak'][$index] }}</title></circle>
                @endforeach
                <g class="fill-[#6f7d94] text-[12px] [text-anchor:middle]">
                    @foreach ($this->chartViewData['labels'] as $index => $label)
                        <text x="{{ $this->chartViewData['present_points'][$index]['x'] }}" y="218">{{ $label }}</text>
                    @endforeach
                </g>
            </svg>
        </div>

        <div class="owner-chart-legend mt-px flex items-center gap-[17px]">
            <span class="inline-flex items-center gap-[7px] text-[11px] text-[#596981]">
                <i class="legend-dot legend-hadir inline-block h-2 w-2 rounded-full bg-[#2864ed]"></i>
                Hadir
            </span>
            <span class="inline-flex items-center gap-[7px] text-[11px] text-[#596981]">
                <i class="legend-dot legend-tidak inline-block h-2 w-2 rounded-full bg-[#e8a13b]"></i>
                Tidak Hadir
            </span>
        </div>
        @endif
    </section>

    {{-- Aktivitas presensi terbaru --}}
    <section class="owner-activity-card min-w-0 overflow-hidden rounded-[15px] border border-[#e4eaf3] bg-white">

        <div class="owner-activity-header flex items-center justify-between gap-[14px] px-[21px] pt-[18px] pb-[15px] max-[760px]:px-[15px] max-[760px]:pt-4 max-[760px]:pb-[13px] max-[420px]:items-start max-[420px]:gap-2">
            <div>
                <h2 class="mt-0 mb-1 text-[17px] font-[720] leading-[1.35] text-[#17243b]">Aktivitas Presensi Terbaru</h2>
                <p class="m-0 text-[12px] leading-[1.5] text-[#71809a]">Kehadiran karyawan terbaru hari ini.</p>
            </div>

            <a href="{{ route('owner.presensi') }}"
               class="owner-view-all owner-view-all-presensi inline-flex min-h-[27px] flex-none items-center justify-center gap-1 whitespace-nowrap rounded-md border border-[#dce7fb] bg-[#f5f8ff] px-2 py-1 text-[10px] font-[650] leading-none text-[#245be8] no-underline transition-colors duration-[160ms] hover:border-[#cbdcff] hover:bg-[#eaf1ff]"
               aria-label="Lihat semua aktivitas dan buka halaman Pemantauan Presensi">
                <span class="owner-view-all-label">Lihat semua</span>
                <span class="text-[12px]" aria-hidden="true">→</span>
            </a>
        </div>

        <div class="owner-table-wrapper w-full min-w-0 overflow-x-auto">
            <table class="owner-attendance-table w-full min-w-[660px] border-collapse text-left">
                <thead class="bg-[#f8fafd]">
                    <tr>
                        <th class="border-y border-[#edf1f7] px-[21px] py-3 text-[10px] font-bold tracking-[0.045em] text-[#8796ad] whitespace-nowrap">KARYAWAN</th>
                        <th class="border-y border-[#edf1f7] px-[21px] py-3 text-[10px] font-bold tracking-[0.045em] text-[#8796ad] whitespace-nowrap">DIVISI</th>
                        <th class="border-y border-[#edf1f7] px-[21px] py-3 text-[10px] font-bold tracking-[0.045em] text-[#8796ad] whitespace-nowrap">WAKTU</th>
                        <th class="border-y border-[#edf1f7] px-[21px] py-3 text-right text-[10px] font-bold tracking-[0.045em] text-[#8796ad] whitespace-nowrap">STATUS</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($this->paginatedAttendance as $record)
                        <tr class="last:[&>td]:border-b-0 hover:bg-[#fbfcff]" wire:key="dashboard-attendance-{{ $record['id'] }}" data-dashboard-attendance-row>
                            <td class="border-b border-[#edf1f7] px-[21px] py-[11px] align-middle text-[12px] text-[#43516a] whitespace-nowrap">
                                <div class="owner-employee flex min-w-0 items-center gap-[10px]">
                                    <span @class([
                                        'owner-employee-avatar inline-flex h-[34px] w-[34px] flex-none items-center justify-center rounded-full text-[11px] font-bold',
                                        'text-[#234a9b] bg-[#e8efff]' => $record['avatar_class'] === 'avatar-blue',
                                        'text-[#99620e] bg-[#fff3d8]' => $record['avatar_class'] === 'avatar-yellow',
                                        'text-[#7442b8] bg-[#f1eaff]' => $record['avatar_class'] === 'avatar-purple',
                                        'text-[#5e6a7b] bg-[#eef1f5]' => $record['avatar_class'] === 'avatar-gray',
                                        'text-[#b44568] bg-[#ffeaf0]' => $record['avatar_class'] === 'avatar-pink',
                                    ])>{{ $record['initials'] }}</span>
                                    <div class="min-w-0">
                                        <strong class="mb-0.5 block text-[11px] font-[650] text-[#172033]">{{ $record['name'] }}</strong>
                                        <small class="block text-[10px] text-[#8998ae]">{{ $record['id'] }}</small>
                                    </div>
                                </div>
                            </td>
                            <td class="border-b border-[#edf1f7] px-[21px] py-[11px] align-middle text-[12px] text-[#43516a] whitespace-nowrap">{{ $record['position'] }}</td>
                            <td class="border-b border-[#edf1f7] px-[21px] py-[11px] align-middle text-[12px] text-[#43516a] whitespace-nowrap">{{ $record['last_activity_label'] }}</td>
                            <td class="border-b border-[#edf1f7] px-[21px] py-[11px] text-right align-middle text-[12px] text-[#43516a] whitespace-nowrap">
                                <span @class([
                                    'owner-status inline-flex items-center justify-center gap-1.5 rounded-[5px] px-2 py-[5px] text-[10px] font-[650]',
                                    'text-[#14834b] bg-[#e8f8ef]' => $record['status_class'] === 'status-hadir',
                                    'text-[#8b62c5] bg-[#f2eaff]' => $record['status_class'] === 'status-izin',
                                    'text-[#9a6a18] bg-[#fff4dc]' => $record['status_class'] === 'status-belum-pulang',
                                    'text-[#68758a] bg-[#eef1f5]' => $record['status_class'] === 'status-belum',
                                    'text-[#b56a18] bg-[#fff0df]' => $record['status_class'] === 'status-terlambat',
                                    'text-[#2459c8] bg-[#eaf1ff]' => $record['status_class'] === 'status-lembur',
                                ])>
                                    <i class="inline-block h-1.5 w-1.5 rounded-full bg-current"></i> {{ $record['attendance_status_label'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="border-b border-[#edf1f7] px-[18px] py-7 text-center text-[#8592a6]">Belum ada aktivitas presensi CROG hari ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="owner-table-footer flex items-center justify-between gap-[14px] border-t border-[#edf1f7] px-[21px] py-3 max-[760px]:items-start max-[760px]:flex-col max-[760px]:px-[15px]">
            <p class="m-0 text-[11px] text-[#75839a]">
                @if ($this->paginatedAttendance->total() > 0)
                    Menampilkan
                    <strong class="font-bold text-[#33425b]">{{ $this->paginatedAttendance->firstItem() }}–{{ $this->paginatedAttendance->lastItem() }}</strong>
                    dari <strong class="font-bold text-[#33425b]">{{ $this->paginatedAttendance->total() }}</strong> aktivitas
                @else
                    Belum ada aktivitas presensi.
                @endif
            </p>
            <nav class="owner-pagination flex items-center gap-1" aria-label="Navigasi halaman">
                <button type="button" class="h-7 rounded-md border border-[#e5eaf2] bg-white px-2 text-[11px] font-normal text-[#52617a] transition-colors duration-[150ms] hover:border-[#dce7fb] hover:bg-[#f4f7ff] hover:text-[#245be8] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:border-[#e5eaf2] disabled:text-[#b6c4dc]" wire:click="previousPage" wire:loading.attr="disabled" @disabled($this->paginatedAttendance->onFirstPage())>Sebelumnya</button>
                @for ($page = 1; $page <= $this->paginatedAttendance->lastPage(); $page++)
                    <button type="button" wire:click="setPage({{ $page }})" wire:loading.attr="disabled" class="h-7 min-w-7 rounded-md border border-transparent px-2 text-[11px] font-semibold transition-colors duration-[150ms] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-2 disabled:cursor-not-allowed {{ $page === $this->paginatedAttendance->currentPage() ? 'bg-[#285eea] text-white' : 'bg-white text-[#52617a] hover:border-[#dce7fb] hover:bg-[#f4f7ff] hover:text-[#245be8]' }}" @if ($page === $this->paginatedAttendance->currentPage()) aria-current="page" @endif>{{ $page }}</button>
                @endfor
                <button type="button" class="h-7 rounded-md border border-[#e5eaf2] bg-white px-2 text-[11px] font-normal text-[#52617a] transition-colors duration-[150ms] hover:border-[#dce7fb] hover:bg-[#f4f7ff] hover:text-[#245be8] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:border-[#e5eaf2] disabled:text-[#b6c4dc]" wire:click="nextPage" wire:loading.attr="disabled" @disabled(! $this->paginatedAttendance->hasMorePages())>Selanjutnya</button>
            </nav>
        </div>

    </section>

</div>
