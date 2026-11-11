
@extends('owner.layouts.app')

@section('title', 'Data Karyawan')

@push('styles')
<link rel="stylesheet" href="{{ asset('owner/css/karyawan.css') }}">
@endpush

@section('content')
<div class="owner-directory-page">

    <header class="owner-directory-heading">
        <h1>Data Karyawan</h1>
        <p>Informasi dan status karyawan yang terdaftar.</p>
    </header>

    {{-- Pencarian dan filter status --}}
    <div class="owner-directory-toolbar">

        <div class="owner-directory-search">
            <span aria-hidden="true">⌕</span>
            <input
                type="search"
                id="employee-search"
                placeholder="Cari nama karyawan..."
                aria-label="Cari nama karyawan"
            >
        </div>

        <div class="owner-directory-tabs" role="group" aria-label="Filter status">
            <button type="button"
                    class="is-active"
                    data-employee-status="semua"
                    aria-pressed="true">
                Semua
            </button>

            <button type="button"
                    data-employee-status="aktif"
                    aria-pressed="false">
                Aktif
            </button>

            <button type="button"
                    data-employee-status="nonaktif"
                    aria-pressed="false">
                Nonaktif
            </button>
        </div>

    </div>

    {{-- Tabel karyawan --}}
    <section class="owner-directory-table-card">

        <div class="owner-directory-table-wrap">
            <table class="owner-directory-table">
                <thead>
                    <tr>
                        <th>KARYAWAN</th>
                        <th>ID KARYAWAN</th>
                        <th>JABATAN</th>
                        <th>EMAIL</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody id="employee-table-body">
                    @foreach ($employees as $employee)
                        <tr
                            data-employee-row
                            data-office="{{ $employee['office'] }}"
                            data-status="{{ $employee['status_key'] }}"
                        >
                            <td>
                                <div class="owner-directory-employee">
                                    <span class="owner-directory-avatar">
                                        {{ $employee['initials'] }}
                                    </span>
                                    <strong>{{ $employee['name'] }}</strong>
                                </div>
                            </td>

                            <td>{{ $employee['id'] }}</td>
                            <td>{{ $employee['position'] }}</td>
                            <td class="owner-directory-email">
                                {{ $employee['email'] }}
                            </td>

                            <td>
                                @if ($employee['status_key'] === 'aktif')
                                    <span class="owner-directory-status status-aktif">
                                        Aktif
                                    </span>
                                @else
                                    <span class="owner-directory-status status-nonaktif">
                                        Nonaktif
                                    </span>
                                @endif
                            </td>

                            <td>
                                <a
                                    href="{{ route('owner.karyawan.detail', ['employeeId' => $employee['id']]) }}"
                                    class="owner-directory-detail-link"
                                >
                                    <span aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" 
                                            viewBox="0 0 24 24" fill="none" stroke="currentColor" 
                                            stroke-width="2" stroke-linecap="round" 
                                            stroke-linejoin="round" class="lucide lucide-eye preview-icon">
                                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </span>
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div id="employee-empty" class="owner-directory-empty" hidden>
            Tidak ada karyawan yang sesuai dengan filter.
        </div>

        <footer class="owner-directory-footer">
            <span id="employee-count">Menampilkan data karyawan</span>

            <div class="owner-directory-pagination" data-employee-pagination>
                <button type="button" data-employee-prev disabled>Sebelumnya</button>
                <div class="owner-directory-page-numbers" data-employee-pages aria-label="Navigasi halaman"></div>
                <button type="button" data-employee-next>Berikutnya</button>
            </div>
        </footer>

    </section>
</div>

<script src="{{ asset('owner/js/karyawan.js') }}"></script>

@endsection
