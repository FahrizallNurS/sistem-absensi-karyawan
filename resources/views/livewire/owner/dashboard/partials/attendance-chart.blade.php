{{-- Statistik presensi. Variabel: $chart (AttendanceChartBuilder + 'available'), $active (nilai ChartPeriod). --}}
@use('App\Enums\ChartPeriod')

<section class="owner-chart-card min-w-0 overflow-hidden rounded-[15px] border border-[#e4eaf3] bg-white px-[22px] pt-[21px] pb-[17px] max-[760px]:px-[15px] max-[760px]:pt-[17px] max-[760px]:pb-[14px]"
         aria-labelledby="owner-chart-title">
    <div class="owner-chart-header mb-4 flex items-center justify-between gap-4 max-[760px]:flex-col max-[760px]:items-start">
        <div>
            <h2 id="owner-chart-title" class="mt-0 mb-1 text-[17px] font-[720] leading-[1.35] text-[#17243b]">Statistik Presensi</h2>
            <p class="m-0 text-[12px] leading-[1.5] text-[#71809a]" aria-live="polite">{{ $chart['description'] }}</p>
        </div>

        <div class="owner-chart-filters inline-flex max-w-full flex-none items-center gap-[3px] rounded-[9px] border border-[#e9eef6] bg-[#f7f9fc] p-1"
             role="group"
             aria-label="Periode statistik">
            @foreach (ChartPeriod::cases() as $option)
                <button type="button"
                        wire:key="owner-chart-period-{{ $option->value }}"
                        wire:click="setChartPeriod('{{ $option->value }}')"
                        wire:loading.attr="disabled"
                        wire:target="setChartPeriod"
                        aria-pressed="{{ $option->value === $active ? 'true' : 'false' }}"
                        @class([
                            'min-h-[30px] rounded-md border-0 px-[10px] py-1.5 text-[11px] font-semibold transition-colors duration-[160ms] hover:text-[#285eea] focus-visible:outline-2 focus-visible:outline-[#285eea] focus-visible:outline-offset-2 max-[760px]:px-2 max-[760px]:text-[10px]',
                            'bg-white text-[#1749cb] shadow-[0_1px_4px_rgb(20_43_87_/_10%)]' => $option->value === $active,
                            'bg-transparent text-[#687790]' => $option->value !== $active,
                        ])>
                    {{ $option->label() }}
                </button>
            @endforeach
        </div>
    </div>

    @if (! $chart['available'])
        <div class="owner-chart-empty flex min-h-[220px] flex-col items-center justify-center gap-3 rounded-[10px] border border-dashed border-[#dce4f0] bg-[#fafbfd] p-6 text-center" role="status">
            <span class="inline-flex size-11 items-center justify-center rounded-full bg-[#eef4ff] text-[#2459df]">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="block size-5" aria-hidden="true">
                    <path d="M3 3v18h18"/>
                    <path d="m7 15 4-4 3 3 5-6"/>
                </svg>
            </span>
            <p class="m-0 max-w-[320px] text-[12px] leading-[1.6] text-[#77859a]">{{ $chart['empty_message'] }}</p>
        </div>
    @else
        @php
            $plot = $chart['plot'];
            $showDots = count($chart['columns']) <= 12;
            $tones = [
                'hadir' => 'bg-[#eef4ff] text-[#2459df]',
                'tidak' => 'bg-[#fff2e5] text-[#c66b1a]',
                'rate' => 'bg-[#e8f8ef] text-[#16864a]',
            ];
        @endphp

        <dl class="owner-chart-summary mb-4 grid grid-cols-3 gap-[10px] max-[520px]:gap-2">
            @foreach ($chart['summary'] as $item)
                <div class="min-w-0 rounded-[11px] px-3.5 py-3 max-[520px]:px-2.5 max-[520px]:py-2.5 {{ $tones[$item['key']] }}">
                    <dt class="text-[10px] font-[750] uppercase leading-[1.3] tracking-[0.04em] opacity-80 max-[520px]:text-[9px]">{{ $item['label'] }}</dt>
                    <dd class="m-0 mt-1.5 text-[24px] font-[750] leading-none tabular-nums max-[520px]:text-[20px]">{{ $item['value'] }}</dd>
                </div>
            @endforeach
        </dl>

        <div wire:key="owner-chart-{{ $active }}"
             wire:loading.class="opacity-60"
             wire:target="setChartPeriod"
             x-data="{ active: null, ready: false }"
             x-init="requestAnimationFrame(() => ready = true)"
             class="transition-opacity duration-200">
            <div class="owner-chart-scroll w-full min-w-0 overflow-x-auto [scrollbar-width:thin]">
                <div class="relative min-w-[560px]">
                    <svg viewBox="0 0 {{ $chart['width'] }} {{ $chart['height'] }}"
                         class="block h-auto w-full overflow-visible"
                         role="group"
                         aria-label="Grafik garis jumlah karyawan hadir dan tidak hadir"
                         x-on:mouseleave="active = null">
                        <defs>
                            <linearGradient id="owner-chart-fill" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#2864ed" stop-opacity="0.24"/>
                                <stop offset="100%" stop-color="#2864ed" stop-opacity="0"/>
                            </linearGradient>
                        </defs>

                        <g aria-hidden="true">
                            @foreach ($chart['grid'] as $tick)
                                <line x1="{{ $plot['left'] }}" y1="{{ $tick['y'] }}" x2="{{ $plot['right'] }}" y2="{{ $tick['y'] }}"
                                      stroke="{{ $tick['value'] === 0 ? '#dbe3f0' : '#edf1f7' }}" stroke-width="1"/>
                                <text x="{{ $plot['left'] - 10 }}" y="{{ $tick['y'] + 4 }}" text-anchor="end" class="fill-[#8a99af] text-[11px] tabular-nums">{{ $tick['value'] }}</text>
                            @endforeach
                        </g>

                        @if ($chart['area_path'] !== '')
                            <path d="{{ $chart['area_path'] }}" fill="url(#owner-chart-fill)" style="opacity: 0"
                                  class="transition-opacity duration-700 delay-300 motion-reduce:transition-none"
                                  :style="{ opacity: ready ? 1 : 0 }"/>
                        @endif

                        <path d="{{ $chart['absent_path'] }}" pathLength="1" fill="none" stroke="#e8a13b" stroke-width="2.2"
                              stroke-linecap="round" stroke-linejoin="round" style="stroke-dashoffset: 1.02"
                              class="[stroke-dasharray:1] transition-[stroke-dashoffset] duration-[900ms] ease-out motion-reduce:transition-none"
                              :style="{ strokeDashoffset: ready ? 0 : 1.02 }"/>

                        <path d="{{ $chart['present_path'] }}" pathLength="1" fill="none" stroke="#2864ed" stroke-width="2.6"
                              stroke-linecap="round" stroke-linejoin="round" style="stroke-dashoffset: 1.02"
                              class="[stroke-dasharray:1] transition-[stroke-dashoffset] duration-[900ms] ease-out motion-reduce:transition-none"
                              :style="{ strokeDashoffset: ready ? 0 : 1.02 }"/>

                        @if ($showDots)
                            <g style="opacity: 0" aria-hidden="true"
                               class="transition-opacity duration-700 delay-500 motion-reduce:transition-none"
                               :style="{ opacity: ready ? 1 : 0 }">
                                @foreach ($chart['columns'] as $column)
                                    <circle cx="{{ $column['x'] }}" cy="{{ $column['y_absent'] }}" r="3.5" fill="#e8a13b" stroke="#fff" stroke-width="2"/>
                                    <circle cx="{{ $column['x'] }}" cy="{{ $column['y_present'] }}" r="4" fill="#2864ed" stroke="#fff" stroke-width="2"/>
                                @endforeach
                            </g>
                        @endif

                        <g aria-hidden="true" class="fill-[#6f7d94] text-[11px]">
                            @foreach ($chart['columns'] as $column)
                                @if ($column['show_label'])
                                    <text x="{{ $column['x'] }}" y="{{ $plot['bottom'] + 24 }}" text-anchor="middle">{{ $column['label'] }}</text>
                                @endif
                            @endforeach
                        </g>

                        @foreach ($chart['columns'] as $column)
                            <g x-show="active === {{ $column['index'] }}" x-cloak aria-hidden="true">
                                <line x1="{{ $column['x'] }}" y1="{{ $plot['top'] }}" x2="{{ $column['x'] }}" y2="{{ $plot['bottom'] }}"
                                      stroke="#c3d2ee" stroke-width="1" stroke-dasharray="4 4"/>
                                <circle cx="{{ $column['x'] }}" cy="{{ $column['y_absent'] }}" r="5" fill="#e8a13b" stroke="#fff" stroke-width="2"/>
                                <circle cx="{{ $column['x'] }}" cy="{{ $column['y_present'] }}" r="5.5" fill="#2864ed" stroke="#fff" stroke-width="2"/>
                            </g>
                        @endforeach

                        @foreach ($chart['columns'] as $column)
                            <rect x="{{ $column['hit_x'] }}" y="{{ $plot['top'] }}" width="{{ $column['hit_width'] }}" height="{{ $plot['height'] }}"
                                  fill="transparent" tabindex="0" role="img" class="cursor-crosshair outline-none"
                                  aria-label="{{ $column['label'] }}: {{ $column['present'] }} hadir, {{ $column['absent'] }} tidak hadir"
                                  x-on:mouseenter="active = {{ $column['index'] }}"
                                  x-on:focus="active = {{ $column['index'] }}"
                                  x-on:blur="active = null"
                                  x-on:touchstart.passive="active = {{ $column['index'] }}"/>
                        @endforeach
                    </svg>

                    @foreach ($chart['columns'] as $column)
                        <div x-show="active === {{ $column['index'] }}" x-cloak x-transition.opacity.duration.120ms
                             @class([
                                 'pointer-events-none absolute top-1 z-10 min-w-[136px] rounded-[10px] border border-[#e4eaf3] bg-white px-3 py-2.5 text-[11px] shadow-[0_8px_24px_rgb(20_43_87_/_12%)]',
                                 'translate-x-3' => $column['tooltip_side'] === 'right',
                                 '-translate-x-[calc(100%+0.75rem)]' => $column['tooltip_side'] === 'left',
                             ])
                             style="left: {{ $column['x_pct'] }}%">
                            <p class="m-0 mb-1.5 font-[720] text-[#17243b]">{{ $column['label'] }}</p>
                            <p class="m-0 flex items-center justify-between gap-4 text-[#596981]">
                                <span class="inline-flex items-center gap-1.5"><i class="inline-block size-2 rounded-full bg-[#2864ed]"></i>Hadir</span>
                                <b class="tabular-nums text-[#17243b]">{{ $column['present'] }}</b>
                            </p>
                            <p class="m-0 mt-1 flex items-center justify-between gap-4 text-[#596981]">
                                <span class="inline-flex items-center gap-1.5"><i class="inline-block size-2 rounded-full bg-[#e8a13b]"></i>Tidak hadir</span>
                                <b class="tabular-nums text-[#17243b]">{{ $column['absent'] }}</b>
                            </p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="owner-chart-legend mt-2 flex items-center gap-[17px]">
            <span class="inline-flex items-center gap-[7px] text-[11px] text-[#596981]">
                <i class="legend-dot legend-hadir inline-block size-2 rounded-full bg-[#2864ed]"></i>
                Hadir
            </span>
            <span class="inline-flex items-center gap-[7px] text-[11px] text-[#596981]">
                <i class="legend-dot legend-tidak inline-block size-2 rounded-full bg-[#e8a13b]"></i>
                Tidak Hadir
            </span>
        </div>
    @endif
</section>