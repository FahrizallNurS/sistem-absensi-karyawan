
@extends('owner.layouts.app')

@section('title', 'Kelola Admin')

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/kelola-admin.css') }}?v=3">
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

    @if (session('success'))
        <div class="owner-admin-feedback" role="status" aria-live="polite">
            {{ session('success') }}
        </div>
    @endif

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
                        <th>ID-SLOT FINGERPRINT</th>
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

                            <td>
                                {{ $admin['fingerprint_slot'] ?? 'Belum dialokasikan' }}
                            </td>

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
                                <div class="owner-admin-actions">
                                <a
                                    href="{{ route('owner.admin.detail', ['adminId' => $admin['id']]) }}"
                                    class="owner-admin-detail-button"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-eye preview-icon"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                                    Detail
                                </a>
                                <button
                                    type="button"
                                    class="owner-admin-delete-button"
                                    data-admin-delete-open
                                    data-delete-url="{{ route('owner.admin.destroy', ['adminId' => $admin['id']]) }}"
                                    data-admin-name="{{ $admin['name'] }}"
                                    aria-label="Hapus akun admin {{ $admin['name'] }}"
                                    title="Hapus Admin"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6" />
                                    </svg>
                                </button>
                                </div>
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

    <div class="owner-admin-delete-modal" data-owner-admin-delete-modal hidden>
        <div class="owner-admin-delete-backdrop" data-admin-delete-backdrop></div>

        <section
            class="owner-admin-delete-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="owner-admin-delete-title"
            aria-describedby="owner-admin-delete-description"
        >
            <div class="owner-admin-delete-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6" />
                </svg>
            </div>
            <h2 id="owner-admin-delete-title">Hapus akun Admin?</h2>
            <p id="owner-admin-delete-description">
                Akun <strong data-admin-delete-name></strong> akan dihapus permanen. Profil karyawan dan riwayat presensinya tetap disimpan sebagai arsip. Tindakan ini tidak dapat dibatalkan.
            </p>

            <form method="POST" data-admin-delete-form>
                @csrf
                @method('DELETE')

                <div class="owner-admin-delete-actions">
                    <button type="button" class="owner-admin-delete-cancel" data-admin-delete-cancel>
                        Batal
                    </button>
                    <button type="submit" class="owner-admin-delete-confirm">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6" />
                        </svg>
                        Ya, Hapus
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<script src="{{ asset('owner/js/admin.js') }}?v=3"></script>
@endsection
