
@extends('owner.layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/detail-admin.css') }}">
@endpush

@section('title', 'Detail Admin')

@section('content')
<div class="owner-admin-detail-page">

    <div class="owner-admin-detail-back">
        <a href="{{ route('owner.admin') }}" class="owner-admin-back-button">
            <span aria-hidden="true">←</span>
            Kembali
        </a>
    </div>

    <header class="owner-admin-detail-heading">
        <h1>Detail Admin</h1>
        <p>Lihat informasi dan kelola status akun administrator.</p>
    </header>

    {{-- Profil admin --}}
    <section class="owner-admin-profile-card">

        <div class="owner-admin-profile-avatar">
            {{ $admin['initials'] }}
        </div>

        <div class="owner-admin-profile-info">
            <h2>{{ $admin['name'] }}</h2>
            <p>{{ $admin['position'] }}</p>
            <small>ID Admin: {{ $admin['id'] }}</small>
        </div>

        <span
            id="admin-detail-status"
            class="owner-admin-status {{ $admin['status_key'] === 'aktif' ? 'status-admin-active' : 'status-admin-inactive' }}"
        >
            {{ $admin['status'] }}
        </span>

    </section>

    {{-- Informasi --}}
    <div class="owner-admin-detail-grid">

        <section class="owner-admin-detail-card">
            <h2>Informasi Admin</h2>

            <div class="owner-admin-info-row">
                <span>Nama Lengkap</span>
                <strong>{{ $admin['name'] }}</strong>
            </div>

            <div class="owner-admin-info-row">
                <span>ID Admin</span>
                <strong>{{ $admin['id'] }}</strong>
            </div>

            <div class="owner-admin-info-row">
                <span>Jabatan</span>
                <strong>{{ $admin['position'] }}</strong>
            </div>

            <div class="owner-admin-info-row">
                <span>Kantor</span>
                <strong>
                    CROG International
                </strong>
            </div>

        </section>

        <section class="owner-admin-detail-card">
            <h2>Informasi Akun</h2>

            <div class="owner-admin-info-row">
                <span>Email Login</span>
                <strong>{{ $admin['email'] }}</strong>
            </div>

            <div class="owner-admin-info-row">
                <span>Role</span>
                <strong id="admin-account-role">Admin</strong>
            </div>
            
            <div class="owner-admin-info-row">
                <span>Status Akun</span>
                <strong
                    id="admin-account-status"
                    class="owner-admin-status {{ $admin['status_key'] === 'aktif' ? 'status-admin-active' : 'status-admin-inactive' }}"
                >
                    {{ $admin['status'] }}
                </strong>
            </div>

        </section>

    </div>

    {{-- Pengaturan status --}}
    <section class="owner-admin-status-panel">
        <div>
            <h2>Status Akun Admin</h2>

            <p id="admin-status-description">
                @if ($admin['status_key'] === 'aktif')
                    Akun admin ini berstatus aktif.
                @else
                    Akun admin ini berstatus nonaktif.
                @endif
            </p>
        </div>

        <button
            type="button"
            id="admin-status-toggle"
            data-status="{{ $admin['status_key'] }}"
            data-status-id="{{ $admin['id'] }}"
            class="{{ $admin['status_key'] === 'aktif' ? 'button-deactivate' : 'button-activate' }}"
        >
            {{ $admin['status_key'] === 'aktif' ? 'Nonaktifkan Admin' : 'Aktifkan Admin' }}
        </button>
    </section>
</div>

<script src="{{ asset('owner/js/detail-admin.js') }}"></script>
@endsection
