@extends('owner.layouts.app')

@section('title', 'Beranda Owner')

@push('styles')
<link rel="stylesheet" href="{{ asset('owner/css/dashboard.css') }}">
@endpush

@push('scripts')
<script src="{{ asset('owner/js/dashboard.js') }}"></script>
@endpush

@section('content')
<div class="owner-dashboard">

    {{-- Banner sambutan --}}
    <section class="owner-dashboard-welcome">
        <h1 data-owner-greeting>Hi, Owner!</h1>
        <p>
            Pantau operasional, aktivitas administrator,
            dan kestabilan sistem Anda secara real-time.
        </p>
    </section>

    {{-- Kartu statistik --}}
    <section class="owner-stat-grid">

        {{-- Karyawan Aktif --}}
        <a href="{{ route('owner.karyawan') }}"
           class="owner-stat-card owner-stat-employees"
           aria-label="Buka halaman Data Karyawan">
            <div class="owner-stat-top">
                <span class="owner-stat-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <path d="M20 21v-2a4 4 0 0 0-3-3.87"/>
                        <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </span>
                <span class="owner-stat-tag">KARYAWAN AKTIF</span>
            </div>

            <div class="owner-stat-value">{{ number_format($dashboardStats['employees'] ?? 0, 0, ',', '.') }}</div>

            <span class="owner-stat-arrow">→</span>
        </a>

        {{-- Izin --}}
        <a href="{{ route('owner.pengajuan', ['type' => 'izin']) }}"
           class="owner-stat-card owner-stat-izin"
           aria-label="Buka halaman Pengajuan Izin">
            <div class="owner-stat-top">
                <span class="owner-stat-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="5" width="16" height="16" rx="2"/>
                        <path d="M8 3v4M16 3v4M4 10h16"/>
                        <path d="m9 14 6 4M15 14l-6 4"/>
                    </svg>
                </span>
                <span class="owner-stat-tag">IZIN</span>
            </div>

            <div class="owner-stat-value">{{ number_format($dashboardStats['izin'] ?? 0, 0, ',', '.') }}</div>

            <span class="owner-stat-arrow">→</span>
        </a>

        {{-- Cuti --}}
        <a href="{{ route('owner.pengajuan', ['type' => 'cuti']) }}"
           class="owner-stat-card owner-stat-cuti"
           aria-label="Buka halaman Pengajuan Cuti">
            <div class="owner-stat-top">
                <span class="owner-stat-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" 
                        width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round" 
                        class="lucide lucide-parasol preview-icon">
                        <path d="M12.5 11.134 18.196 21"/>
                        <path d="M20.425 5.299a10 10 0 0 0-16.941 9.78c.183.563.843.774 1.355.478L20.16 6.711c.512-.296.66-.973.264-1.413"/>
                        <path d="M21 21H3"/>
                    </svg>
                </span>
                <span class="owner-stat-tag">CUTI</span>
            </div>

            <div class="owner-stat-value">{{ number_format($dashboardStats['cuti'] ?? 0, 0, ',', '.') }}</div>

            <span class="owner-stat-arrow">→</span>
        </a>

        {{-- Lembur --}}
        <a href="{{ route('owner.pengajuan', ['type' => 'lembur']) }}"
           class="owner-stat-card owner-stat-lembur"
           aria-label="Buka halaman Pengajuan Lembur">
            <div class="owner-stat-top">
                <span class="owner-stat-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="13" r="8"/>
                        <path d="M12 9v4l2.5 1.5M9 2h6M12 2v3"/>
                    </svg>
                </span>
                <span class="owner-stat-tag">LEMBUR</span>
            </div>

            <div class="owner-stat-value">{{ number_format($dashboardStats['lembur'] ?? 0, 0, ',', '.') }}</div>

            <span class="owner-stat-arrow">→</span>
        </a>

        {{-- Reimbursement --}}
        <a href="{{ route('owner.pengajuan', ['type' => 'reimbursement']) }}"
           class="owner-stat-card owner-stat-reimbursement"
           aria-label="Buka halaman Pengajuan Reimbursement">
            <div class="owner-stat-top">
                <span class="owner-stat-icon">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         stroke-linecap="round" stroke-linejoin="round">
                        <rect x="5" y="3" width="14" height="18" rx="2"/>
                        <path d="M9 7h6M9 11h6M9 15h2M9 18h6"/>
                    </svg>
                </span>
                <span class="owner-stat-tag">REIMBURSEMENT</span>
            </div>

            <div class="owner-stat-value">{{ number_format($dashboardStats['reimbursement'] ?? 0, 0, ',', '.') }}</div>

            <span class="owner-stat-arrow">→</span>
        </a>

    </section>

        {{-- Statistik presensi --}}
    <section class="owner-chart-card" data-owner-chart>
        <div class="owner-chart-header">
            <div>
                <h2>Statistik Presensi</h2>
                <p data-chart-description>
                    Akumulasi kehadiran berdasarkan jam masuk hari ini.
                </p>
            </div>

            <div class="owner-chart-filters"
                 role="group"
                 aria-label="Periode statistik">
                <button type="button"
                        data-owner-chart-period="today"
                        class="is-active"
                        aria-pressed="true">
                    Hari Ini
                </button>

                <button type="button"
                        data-owner-chart-period="week"
                        aria-pressed="false">
                    7 Hari Terakhir
                </button>

                <button type="button"
                        data-owner-chart-period="month"
                        aria-pressed="false">
                    30 Hari
                </button>
            </div>
        </div>

        <div class="owner-chart-empty" data-chart-empty hidden>
            Data historis presensi untuk periode ini belum tersedia.
        </div>

        <div class="owner-chart-scroll" data-chart-visual>
            <svg class="owner-chart-svg"
                 viewBox="0 0 720 250"
                 role="img"
                 aria-label="Grafik garis jumlah karyawan hadir dan tidak hadir">

                <g class="owner-chart-grid" data-chart-grid></g>
                <g class="owner-chart-y-labels" data-chart-y-labels></g>

                <polygon data-chart-area
                         class="owner-chart-area"
                         points=""/>

                <polyline data-chart-line="hadir"
                          class="owner-chart-line owner-chart-line-hadir"
                          points=""/>

                <polyline data-chart-line="tidak-hadir"
                          class="owner-chart-line owner-chart-line-tidak"
                          points=""/>

                <g data-chart-points="hadir"></g>
                <g data-chart-points="tidak-hadir"></g>
                <g data-chart-x-labels></g>
            </svg>
        </div>

        <div class="owner-chart-legend">
            <span>
                <i class="legend-dot legend-hadir"></i>
                Hadir
            </span>
            <span>
                <i class="legend-dot legend-tidak"></i>
                Tidak Hadir
            </span>
        </div>
    </section>

    {{-- Aktivitas presensi terbaru --}}
    <section class="owner-activity-card">

        <div class="owner-activity-header">
            <div>
                <h2>Aktivitas Presensi Terbaru</h2>
                <p>Kehadiran karyawan terbaru hari ini.</p>
            </div>

            <a href="{{ route('owner.presensi') }}"
               class="owner-view-all owner-view-all-presensi"
               aria-label="Lihat semua aktivitas dan buka halaman Pemantauan Presensi">
                <span class="owner-view-all-label">Lihat semua</span>
                <span class="owner-view-all-arrow" aria-hidden="true">→</span>
            </a>
        </div>

        <div class="owner-table-wrapper">
            <table class="owner-attendance-table">
                <thead>
                    <tr>
                        <th>KARYAWAN</th>
                        <th>DIVISI</th>
                        <th>WAKTU</th>
                        <th>STATUS</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($dashboardAttendance ?? [] as $record)
                        <tr data-dashboard-attendance-row>
                            <td>
                                <div class="owner-employee">
                                    <span class="owner-employee-avatar {{ $record['avatar_class'] }}">{{ $record['initials'] }}</span>
                                    <div>
                                        <strong>{{ $record['name'] }}</strong>
                                        <small>{{ $record['id'] }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $record['position'] }}</td>
                            <td>{{ $record['last_activity_label'] }}</td>
                            <td>
                                <span class="owner-status {{ $record['status_class'] }}">
                                    <i></i> {{ $record['attendance_status_label'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr class="owner-dashboard-empty-row" data-dashboard-empty-row>
                            <td colspan="4">Belum ada aktivitas presensi CROG hari ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination dikendalikan oleh dashboard.js --}}
        <div class="owner-table-footer">
            <p data-dashboard-summary>Menyiapkan ringkasan data...</p>
            <nav class="owner-pagination" aria-label="Navigasi halaman"></nav>
        </div>

    </section>

    <script type="application/json" id="owner-dashboard-chart-data">@json($dashboardChartData ?? [])</script>
</div>

@endsection
