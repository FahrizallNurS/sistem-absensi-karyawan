@extends('owner.layouts.app')

@section('title', 'Pemantauan Presensi')

@push('styles')
<link rel="stylesheet" href="{{ asset('owner/css/presensi.css') }}">
@endpush

@section('content')
<div class="owner-presensi-page">

    <div class="owner-presensi-heading">
        <h1>Presensi Hari Ini</h1>
        <p>Pantau catatan presensi karyawan.</p>
    </div>

    {{-- Kartu ringkasan --}}
    <section class="owner-presensi-stats">

        <div class="owner-presensi-stat stat-total" role="button" tabindex="0" data-presensi-stat-filter="semua" aria-pressed="true" title="Tampilkan semua karyawan aktif">
            <div class="owner-presensi-stat-top">
                <span class="owner-presensi-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-users preview-icon">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <path d="M16 3.128a4 4 0 0 1 0 7.744"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                        <circle cx="9" cy="7" r="4"/>
                    </svg>
                </span>
                <span class="owner-presensi-tag">Karyawan Aktif</span>
            </div>
            <strong data-office-stat="total">{{ $attendanceStats['total'] ?? 0 }}</strong>
        </div>

        <div class="owner-presensi-stat stat-hadir" role="button" tabindex="0" data-presensi-stat-filter="hadir" aria-pressed="false" title="Tampilkan karyawan yang hadir">
            <div class="owner-presensi-stat-top">
                <span class="owner-presensi-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-round-check preview-icon">
                        <path d="M2 21a8 8 0 0 1 13.292-6"/>
                        <circle cx="10" cy="8" r="5"/>
                        <path d="m16 19 2 2 4-4"/></svg>
                </span>
                <span class="owner-presensi-tag">Hadir</span>
            </div>
            <strong data-office-stat="hadir">{{ $attendanceStats['hadir'] ?? 0 }}</strong>
        </div>

        <div class="owner-presensi-stat stat-tidak" role="button" tabindex="0" data-presensi-stat-filter="tidak-hadir" aria-pressed="false" title="Tampilkan karyawan yang tidak hadir">
            <div class="owner-presensi-stat-top">
                <span class="owner-presensi-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-round-x preview-icon">
                        <path d="m16.5 16.5 5 5"/>
                        <path d="M2 21a8 8 0 0 1 11.531-7.18"/>
                        <path d="m21.5 16.5-5 5"/>
                        <circle cx="10" cy="8" r="5"/>
                    </svg>
                </span>
                <span class="owner-presensi-tag">Tidak Hadir</span>
            </div>
            <strong data-office-stat="tidak">{{ $attendanceStats['tidak'] ?? 0 }}</strong>
        </div>

        <div class="owner-presensi-stat stat-terlambat" role="button" tabindex="0" data-presensi-stat-filter="terlambat" aria-pressed="false" title="Tampilkan karyawan yang terlambat">
            <div class="owner-presensi-stat-top">
                <span class="owner-presensi-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" 
                        viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" 
                        stroke-linecap="round" stroke-linejoin="round" 
                        class="lucide lucide-clock-alert preview-icon">
                        <path d="M12 6v6l4 2"/>
                        <path d="M20 12v5"/>
                        <path d="M20 21h.01"/>
                        <path d="M21.25 8.2A10 10 0 1 0 16 21.16"/>
                    </svg>
                </span>
                <span class="owner-presensi-tag">TERLAMBAT</span>
            </div>
            <strong data-office-stat="terlambat">{{ $attendanceStats['terlambat'] ?? 0 }}</strong>
        </div>

    </section>

    {{-- Daftar presensi --}}
    <section class="owner-presensi-panel">

        <div class="owner-presensi-panel-heading">
            <div>
                <h2>Daftar Presensi Hari Ini</h2>
                <p>Aktivitas catatan kehadiran karyawan secara rinci hari ini.</p>
            </div>
        </div>

        <div class="owner-presensi-filters">
            <input
                type="search"
                id="owner-presensi-search"
                placeholder="⌕  Cari nama atau ID karyawan..."
                aria-label="Cari nama atau ID karyawan"
            >

            <select id="owner-presensi-status" aria-label="Filter status presensi">
                <option value="semua" selected>Semua Status</option>
                <option value="hadir">Hadir</option>
                <option value="tidak-hadir">Tidak Hadir</option>
                <option value="terlambat">Terlambat</option>
                <option value="lembur">Lembur</option>
            </select>

            <input
                type="date"
                id="owner-presensi-date"
                value="{{ now('Asia/Jakarta')->format('Y-m-d') }}"
                aria-label="Tanggal presensi"
            >
        </div>

        <div class="owner-presensi-table-wrap">
            <table class="owner-presensi-table">
                <thead>
                    <tr>
                        <th>KARYAWAN</th>
                        <th>ID KARYAWAN</th>
                        <th>JAM MASUK</th>
                        <th>JAM PULANG</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody id="owner-presensi-body">
                    @foreach ($attendanceRecords as $record)
                        @php
                            // Fallback ini mencegah Blade gagal bila route lama belum mengirim flag hasil hitung.
                            $rawStatusKey = strtolower((string) ($record['presensi_status_key'] ?? $record['attendance_status_key'] ?? 'belum-tercatat'));
                            $checkInValue = trim((string) ($record['check_in'] ?? '—'));
                            $hasValidCheckIn = preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $checkInValue) === 1;
                            $fallbackIsPresent = !in_array($rawStatusKey, ['belum-tercatat', 'izin', 'cuti', 'tidak-hadir'], true)
                                && (in_array($rawStatusKey, ['hadir', 'terlambat', 'belum-pulang', 'lembur'], true) || $hasValidCheckIn);
                            $isPresent = array_key_exists('is_present', $record)
                                ? (bool) $record['is_present']
                                : $fallbackIsPresent;
                            $lateCutoff = '08:05';
                            $fallbackIsLate = $isPresent && (
                                $rawStatusKey === 'terlambat'
                                || ($hasValidCheckIn && strcmp($checkInValue, $lateCutoff) > 0)
                            );
                            $isLate = array_key_exists('is_late', $record)
                                ? (bool) $record['is_late']
                                : $fallbackIsLate;
                            $presensiStatusKey = $record['presensi_status_key'] ?? ($isLate ? 'terlambat' : ($isPresent ? 'hadir' : 'tidak-hadir'));
                            $presensiStatusLabel = $record['presensi_status_label'] ?? match ($presensiStatusKey) {
                                'hadir' => 'Hadir',
                                'terlambat' => 'Terlambat',
                                default => 'Tidak Hadir',
                            };
                            $presensiBadgeClass = $record['presensi_badge_class'] ?? match ($presensiStatusKey) {
                                'hadir' => 'badge-hadir',
                                'terlambat' => 'badge-terlambat',
                                default => 'badge-tidak-hadir',
                            };
                            $officeValue = $record['office'] ?? 'crog';
                            $attendanceDate = $record['attendance_date'] ?? now('Asia/Jakarta')->format('Y-m-d');
                            $checkInMuted = $record['check_in_muted'] ?? !$isPresent;
                            $checkInDisplay = $record['check_in_display'] ?? $checkInValue;
                            $checkOutDisplay = $record['check_out_display'] ?? ($record['check_out'] ?? '—');
                        @endphp
                        <tr
                            data-office="{{ $officeValue }}"
                            data-status="{{ $presensiStatusKey }}"
                            data-is-present="{{ $isPresent ? '1' : '0' }}"
                            data-is-late="{{ $isLate ? '1' : '0' }}"
                            data-date="{{ $attendanceDate }}"
                        >
                            <td>
                                <div class="owner-presensi-employee">
                                    <span class="owner-presensi-avatar {{ $record['avatar_class'] }}">{{ $record['initials'] }}</span>
                                    <div>
                                        <strong>{{ $record['name'] }}</strong>
                                        <small>{{ $record['position'] }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $record['id'] }}</td>
                            <td>
                                @if ($presensiStatusKey === 'tidak-hadir')
                                    <span class="owner-presensi-muted">—</span>
                                @elseif ($checkInMuted)
                                    <span class="owner-presensi-muted">{{ $checkInDisplay }}</span>
                                @else
                                    {{ $checkInDisplay }}
                                @endif
                            </td>
                            <td>{{ $presensiStatusKey === 'tidak-hadir' ? '—' : $checkOutDisplay }}</td>
                            <td>
                                <span class="owner-presensi-badge {{ $presensiBadgeClass }}">{{ $presensiStatusLabel }}</span>
                            </td>
                            <td>
                                <a
                                    class="owner-history-button"
                                    href="{{ route('owner.presensi.riwayat', ['employeeId' => $record['id']]) }}"
                                >
                                    Riwayat
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div id="owner-presensi-empty" class="owner-presensi-empty" hidden>
            Tidak ada data yang sesuai dengan filter.
        </div>

        <div class="owner-presensi-footer">
            <span id="owner-presensi-count">
                Menampilkan data presensi
            </span>

            <nav id="owner-presensi-pagination" class="owner-presensi-pagination" aria-label="Navigasi halaman presensi"></nav>
        </div>

    </section>
</div>

<script src="{{ asset('owner/js/presensi.js') }}" defer></script>
@endsection