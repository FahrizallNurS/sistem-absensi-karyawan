@extends('owner.layouts.app')

@section('title', 'Detail Karyawan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/detail-karyawan.css') }}">
@endpush

@section('content')
<div class="owner-employee-detail-page" data-employee-id="{{ $employee['id'] }}">

    <nav class="owner-employee-detail-back" aria-label="Navigasi kembali">
        <a href="{{ route('owner.karyawan') }}" class="owner-employee-back-button">
            <span aria-hidden="true">←</span>
            Kembali
        </a>
    </nav>

    <header class="owner-employee-detail-heading">
        <h1>Detail Karyawan</h1>
        <p>Lihat informasi dan kelola data karyawan.</p>
    </header>

    {{-- Profil karyawan --}}
    <section class="owner-employee-profile-card">
        <div class="owner-employee-profile-avatar">
            {{ $employee['initials'] }}
        </div>

        <div class="owner-employee-profile-info">
            <h2>{{ $employee['name'] }}</h2>
            <p>{{ $employee['position'] }}</p>
        </div>

        <span class="owner-directory-status {{ $employee['status_key'] === 'aktif' ? 'status-aktif' : 'status-nonaktif' }}">
            {{ $employee['status'] }}
        </span>
    </section>

    {{-- Biodata dan akun --}}
    <div class="owner-employee-info-grid">

        <section class="owner-employee-info-card">
            <h2>Biodata Karyawan</h2>

            <div class="owner-employee-info-row">
                <span>Nama Lengkap</span>
                <strong>{{ $employee['full_name'] }}</strong>
            </div>

            <div class="owner-employee-info-row">
                <span>Alamat</span>
                <strong>{{ $employee['address'] }}</strong>
            </div>

            <div class="owner-employee-info-row">
                <span>Jenis Kelamin</span>
                <strong>{{ $employee['gender'] }}</strong>
            </div>

            <div class="owner-employee-info-row">
                <span>Nomor HP</span>
                <strong>{{ $employee['phone'] }}</strong>
            </div>

            <div class="owner-employee-info-row">
                <span>Jabatan</span>
                <strong>{{ $employee['position'] }}</strong>
            </div>
        </section>

        <section class="owner-employee-info-card owner-employee-account-card">
            <h2>Informasi Akun</h2>

            <div class="owner-employee-info-row">
                <span>Email Login</span>
                <strong>{{ $employee['email'] }}</strong>
            </div>

            <div class="owner-employee-info-row">
                <span>Role</span>
                <strong>{{ $employee['role'] }}</strong>
            </div>

            <div class="owner-employee-info-row">
                <span>Status Akun</span>
                <strong>
                    <span class="owner-directory-status {{ $employee['status_key'] === 'aktif' ? 'status-aktif' : 'status-nonaktif' }}">
                        {{ $employee['status'] }}
                    </span>
                </strong>
            </div>
        </section>

    </div>

    {{-- Dokumen pendukung --}}
    <section class="owner-employee-documents-card">
        <h2>Dokumen Pendukung</h2>

        @foreach ($employee['documents'] as $index => $document)
            @php
                $employeeFileSlug = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $employee['name'] ?? 'karyawan'), '-'));
                $defaultDocumentFiles = [
                    [
                        'filename' => 'pasfoto-' . $employeeFileSlug . '-dummy.jpg',
                        'path' => 'owner/documents/dummy/pasfoto-sample.jpg',
                        'preview' => 'owner/documents/dummy/pasfoto-sample.jpg',
                        'type' => 'image',
                    ],
                    [
                        'filename' => 'foto-ktp-' . $employeeFileSlug . '-dummy.jpg',
                        'path' => 'owner/documents/dummy/foto-ktp-sample.jpg',
                        'preview' => 'owner/documents/dummy/foto-ktp-sample.jpg',
                        'type' => 'image',
                    ],
                    [
                        'filename' => 'kartu-keluarga-' . $employeeFileSlug . '-dummy.jpg',
                        'path' => 'owner/documents/dummy/kartu-keluarga-preview.jpg',
                        'preview' => 'owner/documents/dummy/kartu-keluarga-preview.jpg',
                        'type' => 'image',
                    ],
                ];
                $documentFallback = $defaultDocumentFiles[$index] ?? $defaultDocumentFiles[0];
                $documentPath = $document['path'] ?? $documentFallback['path'];
                $documentFilename = $document['filename'] ?? (isset($document['path']) ? basename($documentPath) : $documentFallback['filename']);
                $documentExtension = strtolower(pathinfo($documentFilename, PATHINFO_EXTENSION));
                $rawDocumentType = strtolower((string) ($document['type'] ?? ''));
                $isPdfDocument = $rawDocumentType === 'pdf'
                    || $rawDocumentType === 'application/pdf'
                    || $documentExtension === 'pdf';
                $documentType = $isPdfDocument ? 'pdf' : 'image';
                $documentPreviewPath = $document['preview'] ?? ($isPdfDocument ? $documentFallback['preview'] : $documentPath);
                $documentUrl = $document['url'] ?? asset($documentPath);
                $documentPreviewUrl = $document['preview_url'] ?? asset($documentPreviewPath);
                // For private Laravel Storage files, pass a protected download route in download_url.
                // Public/dummy files can use the same-origin asset URL as a fallback.
                $documentDownloadUrl = $document['download_url'] ?? $documentUrl;
                $documentCanDownload = !empty($documentDownloadUrl);
            @endphp

            <div class="owner-employee-document-row" data-employee-document-row data-document-key="{{ ['photo', 'ktp', 'kk'][$index] ?? 'document-' . $index }}">
                <div class="owner-employee-document-preview {{ $documentType === 'pdf' ? 'is-pdf' : 'is-image' }}">
                    <img
                        src="{{ $documentPreviewUrl }}"
                        alt="Pratinjau {{ $document['name'] ?? 'dokumen pendukung' }}"
                        loading="lazy"
                    >
                    @if ($documentType === 'pdf')
                        <span class="owner-employee-document-filetype" aria-hidden="true">PDF</span>
                    @endif
                </div>

                <div class="owner-employee-document-info">
                    <strong>{{ $document['name'] ?? 'Dokumen Pendukung' }}</strong>
                    <small class="owner-employee-document-filename" title="{{ $documentFilename }}">{{ $documentFilename }}</small>
                </div>

                <div class="owner-employee-document-actions">
                    <button
                        type="button"
                        class="owner-employee-document-button"
                        data-owner-document-open
                        data-document-name="{{ $document['name'] ?? 'Dokumen Pendukung' }}"
                        data-document-filename="{{ $documentFilename }}"
                        data-document-url="{{ $documentUrl }}"
                        data-document-preview="{{ $documentPreviewUrl }}"
                        data-document-type="{{ $documentType }}"
                    >
                        Lihat
                    </button>
                    @if ($documentCanDownload)
                        <a
                            class="owner-employee-document-download"
                            href="{{ $documentDownloadUrl }}"
                            download="{{ $documentFilename }}"
                            data-owner-document-download
                            aria-label="Unduh {{ $document['name'] ?? 'dokumen pendukung' }}"
                        >
                            <span aria-hidden="true">↓</span>
                            Unduh
                        </a>
                    @else
                        <span class="owner-employee-document-download is-disabled" aria-disabled="true">
                            <span aria-hidden="true">↓</span>
                            Unduh
                        </span>
                    @endif
                </div>
            </div>
        @endforeach
    </section>

</div>

{{-- Modal preview: ditutup hanya melalui tombol silang. Klik backdrop tidak menutup modal. --}}
<div class="owner-document-modal" id="owner-document-modal" hidden>
    <div class="owner-document-modal-backdrop" aria-hidden="true"></div>
    <section
        class="owner-document-modal-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="owner-document-modal-title"
        aria-describedby="owner-document-modal-filename"
    >
        <header class="owner-document-modal-header">
            <div class="owner-document-modal-heading">
                <h2 id="owner-document-modal-title">Preview Dokumen</h2>
                <p id="owner-document-modal-filename"></p>
            </div>
            <button
                type="button"
                class="owner-document-modal-close"
                id="owner-document-modal-close"
                aria-label="Tutup preview dokumen"
            >
                <span aria-hidden="true">×</span>
            </button>
        </header>

        <div class="owner-document-modal-content">
            <img id="owner-document-modal-image" class="owner-document-modal-image" alt="Preview dokumen" hidden>
            <iframe
                id="owner-document-modal-pdf"
                class="owner-document-modal-pdf"
                title="Preview PDF dokumen pendukung"
                loading="lazy"
                hidden
            ></iframe>
            <p id="owner-document-modal-error" class="owner-document-modal-error" hidden>
                Preview dokumen tidak tersedia. Periksa kembali path file pada data karyawan.
            </p>
        </div>
    </section>
</div>

<script src="{{ asset('owner/js/detail-karyawan.js') }}" defer></script>
@endsection
