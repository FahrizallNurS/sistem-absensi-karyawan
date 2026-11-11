
@extends('owner.layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/detail-admin.css') }}?v=4">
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
            <small>
                ID-Slot Fingerprint:
                {{ $admin['fingerprint_slot'] ?? 'Belum dialokasikan' }}
            </small>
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
                <span>ID-Slot Fingerprint</span>
                <strong>
                    {{ $admin['fingerprint_slot'] ?? 'Belum dialokasikan' }}
                </strong>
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

    <section class="owner-admin-detail-card owner-admin-documents-card" aria-labelledby="owner-admin-documents-title">
        <h2 id="owner-admin-documents-title">Dokumen Pendukung</h2>

        @if (session('admin_document_success'))
            <div class="owner-admin-document-feedback is-success" role="status">
                {{ session('admin_document_success') }}
            </div>
        @endif

        @error('file')
            <div class="owner-admin-document-feedback is-error" role="alert">{{ $message }}</div>
        @enderror

        <div class="owner-admin-document-list">
            @foreach ($adminDocuments as $type => $document)
                <article class="owner-admin-document-row">
                    <div class="owner-admin-document-preview" aria-hidden="true">
                        @if ($document['available'] && $document['is_image'])
                            <img src="{{ $document['view_url'] }}" alt="" loading="lazy">
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 3.75h8l4.25 4.5v12H6z"/><path d="M14 3.75v4.5h4.25M9 13h6M9 16.5h6"/>
                            </svg>
                        @endif
                    </div>

                    <div class="owner-admin-document-copy">
                        <h3>{{ $document['label'] }}</h3>
                        <p>{{ $document['available'] ? $document['filename'] : 'Belum ada dokumen' }}</p>
                    </div>

                    <div class="owner-admin-document-actions">
                        @if ($document['available'])
                            <button type="button" class="owner-admin-document-button"
                                data-owner-admin-document-open
                                data-document-name="{{ $document['label'] }}"
                                data-document-filename="{{ $document['filename'] }}"
                                data-document-url="{{ $document['view_url'] }}"
                                data-document-type="{{ strtolower(pathinfo($document['filename'], PATHINFO_EXTENSION)) }}">
                                Lihat
                            </button>
                            <a class="owner-admin-document-button" href="{{ $document['download_url'] }}">Unduh</a>
                        @endif

                        <form action="{{ $document['update_url'] }}" method="post" enctype="multipart/form-data">
                            @csrf
                            <input id="owner-admin-document-{{ $type }}" class="owner-admin-document-file-input"
                                type="file" name="file" accept="{{ $document['accept'] }}" required
                                onchange="this.form.requestSubmit()">
                            <label class="owner-admin-document-button is-primary" for="owner-admin-document-{{ $type }}">
                                {{ $document['available'] ? 'Ganti File' : 'Tambah' }}
                            </label>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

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
            data-status-url="{{ route('owner.admin.status', ['adminId' => $admin['id']]) }}"
        >
            {{ $admin['status_key'] === 'aktif' ? 'Nonaktifkan Admin' : 'Aktifkan Admin' }}
        </button>
    </section>

    <div class="owner-admin-status-modal" data-status-confirm-modal hidden>
        <div class="owner-admin-status-backdrop" data-status-confirm-backdrop></div>

        <section
            class="owner-admin-status-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="owner-admin-status-dialog-title"
            aria-describedby="owner-admin-status-dialog-description"
        >
            <div class="owner-admin-status-dialog-icon" data-status-confirm-icon aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2v10m7.07-7.07a10 10 0 1 1-14.14 0"></path>
                </svg>
            </div>
            <h2 id="owner-admin-status-dialog-title" data-status-confirm-title></h2>
            <p id="owner-admin-status-dialog-description" data-status-confirm-description></p>

            <div class="owner-admin-status-dialog-error" data-status-confirm-error role="alert" hidden></div>

            <div class="owner-admin-status-dialog-actions">
                <button type="button" class="owner-admin-status-cancel" data-status-confirm-cancel>
                    Batal
                </button>
                <button type="button" class="owner-admin-status-confirm" data-status-confirm-submit>
                    <span data-status-confirm-submit-label></span>
                </button>
            </div>
        </section>
    </div>

    <div class="owner-admin-document-modal" id="owner-admin-document-modal" hidden>
        <div class="owner-admin-document-modal-backdrop" aria-hidden="true"></div>
        <section class="owner-admin-document-modal-dialog" role="dialog" aria-modal="true"
            aria-labelledby="owner-admin-document-modal-title" aria-describedby="owner-admin-document-modal-filename">
            <header class="owner-admin-document-modal-header">
                <div class="owner-admin-document-modal-heading">
                    <h2 id="owner-admin-document-modal-title">Pratinjau Dokumen</h2>
                    <p id="owner-admin-document-modal-filename"></p>
                </div>
                <button type="button" class="owner-admin-document-modal-close" id="owner-admin-document-modal-close" aria-label="Tutup pratinjau">×</button>
            </header>
            <div class="owner-admin-document-modal-content">
                <img id="owner-admin-document-modal-image" class="owner-admin-document-modal-image" alt="Pratinjau dokumen" hidden>
                <iframe id="owner-admin-document-modal-pdf" class="owner-admin-document-modal-pdf" title="Pratinjau PDF dokumen" hidden></iframe>
                <p id="owner-admin-document-modal-error" class="owner-admin-document-modal-error" role="alert" hidden>Pratinjau dokumen tidak dapat ditampilkan.</p>
            </div>
        </section>
    </div>
</div>

<script src="{{ asset('owner/js/detail-admin.js') }}?v=4"></script>
@endsection
