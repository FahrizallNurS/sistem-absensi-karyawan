
@extends('owner.layouts.app')

@section('title', 'Kelola Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/kelola-admin.css') }}">
@endpush

@section('content')
@php
    $ownerAdminPageConfig = [
        'employees' => $employees,
        'admins' => $admins,
    ];
@endphp
<div class="owner-admin-page" data-owner-admin-config="{{ json_encode($ownerAdminPageConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">

    {{-- Judul halaman --}}
    <header class="owner-admin-heading">
        <div>
            <h1>Kelola Admin</h1>
            <p>Kelola informasi dan status admin yang terdaftar.</p>
        </div>

        <a
            href="{{ route('owner.admin.tambah') }}"
            class="owner-admin-add-button"
        >
            <span>+</span>
            Tambah Admin
        </a>
    </header>

    {{-- Pencarian dan filter status --}}
    <div class="owner-admin-toolbar">

        <div class="owner-admin-search">
            <span aria-hidden="true">⌕</span>

            <input
                type="search"
                id="admin-search"
                placeholder="Cari nama admin..."
                aria-label="Cari nama admin"
            >
        </div>

        <div class="owner-admin-status-tabs"
             role="group"
             aria-label="Filter status akun">

            <button
                type="button"
                class="is-active"
                data-admin-status="semua"
                aria-pressed="true"
            >
                Semua
            </button>

            <button
                type="button"
                data-admin-status="aktif"
                aria-pressed="false"
            >
                Aktif
            </button>

            <button
                type="button"
                data-admin-status="nonaktif"
                aria-pressed="false"
            >
                Nonaktif
            </button>
        </div>
    </div>

    {{-- Tabel admin --}}
    <section class="owner-admin-table-card">

        <div class="owner-admin-table-wrap">
            <table class="owner-admin-table">
                <thead>
                    <tr>
                        <th>ADMIN</th>
                        <th>ID ADMIN</th>
                        <th>JABATAN</th>
                        <th>EMAIL</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody id="owner-admin-table-body">

                    @foreach ($admins as $admin)
                       <tr
                            data-admin-row
                            data-admin-id="{{ $admin['id'] }}"
                            data-employee-id="{{ $admin['employee_id'] }}"
                            data-base-role="admin"
                            data-office="{{ $admin['office'] }}"
                            data-status="{{ $admin['status_key'] }}"
                        >
                            <td>
                                <div class="owner-admin-person">
                                    <span class="owner-admin-avatar">
                                        {{ $admin['initials'] }}
                                    </span>

                                    <strong>{{ $admin['name'] }}</strong>
                                </div>
                            </td>

                            <td>{{ $admin['id'] }}</td>

                            <td>{{ $admin['position'] }}</td>

                            <td class="owner-admin-email">
                                {{ $admin['email'] }}
                            </td>

                            <td>
                                <span
                                    data-admin-status-label
                                    class="owner-admin-status {{ $admin['status_key'] === 'aktif' ? 'status-admin-active' : 'status-admin-inactive' }}"
                                >
                                    {{ $admin['status'] }}
                                </span>
                            </td>

                            <td>
                                <a
                                    href="{{ route('owner.admin.detail', ['adminId' => $admin['id']]) }}"
                                    class="owner-admin-detail-button"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-eye preview-icon"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @endforeach

                </tbody>
            </table>
        </div>

        <div id="owner-admin-empty" class="owner-admin-empty" hidden>
            Tidak ada akun admin yang sesuai dengan filter.
        </div>

        {{-- Footer tabel --}}
        <footer class="owner-admin-table-footer">
            <span id="owner-admin-count">
                Menampilkan data admin
            </span>

            <div class="owner-admin-pagination">
                <button type="button" disabled>Sebelumnya</button>
                <button type="button" class="is-active">1</button>
                <button type="button">2</button>
                <span>...</span>
                <button type="button">Berikutnya</button>
            </div>
        </footer>

    </section>
</div>

<script src="{{ asset('owner/js/admin.js') }}"></script>
@endsection
