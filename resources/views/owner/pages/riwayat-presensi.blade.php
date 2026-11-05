
@extends('owner.layouts.app')

@section('title', 'Riwayat Presensi Karyawan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/riwayat-presensi.css') }}">
@endpush

@section('content')
<div class="owner-history-page">

    {{-- Tombol kembali ke pemantauan presensi --}}
    <div class="owner-history-close-wrapper">
        <a
            href="{{ route('owner.presensi') }}"
            class="owner-history-close"
        >
            <span aria-hidden="true">←</span>
            Kembali
        </a>
    </div>

    {{-- Judul halaman --}}
    <div class="owner-history-heading">
        <h1>Riwayat Presensi Karyawan</h1>
        <p>
            Lihat catatan jam masuk dan keluar karyawan berdasarkan periode.
        </p>
    </div>

    {{-- Profil karyawan --}}
    <section class="owner-history-profile">

        <div class="owner-history-avatar">
            {{ $employee['initials'] }}
        </div>

        <div class="owner-history-identity">
            <h2>{{ $employee['name'] }}</h2>
            <p>ID Karyawan: {{ $employee['id'] }}</p>
            <small>{{ $employee['division'] }}</small>
        </div>

        <span class="owner-history-active">
            Aktif
        </span>

    </section>

    {{-- Panel riwayat presensi --}}
    <section class="owner-history-panel">

        <div class="owner-history-panel-heading">
            <h2>Catatan Absensi</h2>
            <p>
                Riwayat waktu masuk dan keluar karyawan melalui Fingerprint dan Mobile.
            </p>
        </div>

        {{-- Filter riwayat --}}
        <div class="owner-history-filters">

            <div class="owner-history-date-filter">
                <label for="history-start">Periode Presensi:</label>

                <input
                    type="date"
                    id="history-start"
                    value="2026-10-01"
                >

                <span>–</span>

                <input
                    type="date"
                    id="history-end"
                    value="2026-10-31"
                >
            </div>

            <div class="owner-history-status-filter">
                <label for="history-status">Status:</label>

                <select id="history-status">
                    <option value="semua">Semua Status</option>
                    <option value="hadir">Hadir</option>
                    <option value="tidak-hadir">Tidak Hadir</option>
                    <option value="terlambat">Terlambat</option>
                    <option value="lembur">Lembur</option>
                </select>
            </div>

            <button
                type="button"
                id="history-reset"
                class="owner-history-reset"
            >
                &#8635; Reset Filter
            </button>

        </div>

        {{-- Tabel riwayat --}}
        <div class="owner-history-table-wrap">

            <table class="owner-history-table">

                <thead>
                    <tr>
                        <th>TANGGAL</th>
                        <th>JAM MASUK</th>
                        <th>JAM KELUAR</th>
                        <th>STATUS PENCATATAN</th>
                    </tr>
                </thead>

                <tbody id="owner-history-body">

                    @forelse ($history as $record)

                        @php
                            $historyStatusMap = [
                                'lengkap' => 'hadir',
                                'belum-tercatat' => 'tidak-hadir',
                                'belum-keluar' => 'hadir',
                            ];
                            $historyStatusKey = $historyStatusMap[$record['status_key']] ?? $record['status_key'];

                            $historyStatusLabels = [
                                'hadir' => 'Hadir',
                                'tidak-hadir' => 'Tidak Hadir',
                                'terlambat' => 'Terlambat',
                                'lembur' => 'Lembur',
                            ];
                            $historyStatusLabel = $historyStatusLabels[$historyStatusKey] ?? 'Tidak Hadir';
                        @endphp

                        <tr
                            data-history-date="{{ $record['date'] }}"
                            data-history-status="{{ $historyStatusKey }}"
                        >
                            <td>
                                {{ $record['date_label'] }}
                            </td>

                            <td class="owner-history-time">
                                {{ $record['check_in'] }}
                            </td>

                            <td class="owner-history-time">
                                {{ $record['check_out'] }}
                            </td>

                            <td>
                                <span class="owner-history-badge history-{{ $historyStatusKey }}">
                                    {{ $historyStatusLabel }}
                                </span>
                            </td>
                        </tr>

                    @empty

                        <tr id="owner-history-no-data-row">
                            <td colspan="4">
                                Belum ada riwayat presensi.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Pesan jika filter tidak menemukan data --}}
        <div
            id="owner-history-empty"
            class="owner-history-empty"
            hidden
        >
            Tidak ada riwayat yang sesuai dengan filter.
        </div>

        {{-- Footer tabel --}}
        <div class="owner-history-footer">

            <span id="owner-history-count">
                Menampilkan {{ count($history) }} entri
            </span>

            <div
                class="owner-history-pagination"
                id="owner-history-pagination"
                aria-label="Navigasi halaman riwayat presensi"
            ></div>

        </div>

    </section>


</div>

{{-- JavaScript filter dan pagination dipisahkan ke file eksternal --}}
<script src="{{ asset('owner/js/riwayat-presensi.js') }}" defer></script>
@endsection
