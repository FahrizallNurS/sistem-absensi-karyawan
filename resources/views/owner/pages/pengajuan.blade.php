
@extends('owner.layouts.app')

@section('title', $page['title'])

@push('styles')
    <link rel="stylesheet" href="{{ asset('owner/css/pengajuan.css') }}">
@endpush

@section('content')
@php
    // Data dummy bukti persetujuan Admin untuk pengajuan reimbursement yang disetujui.
    // File disimpan di public/owner/documents/.
    $ownerSubmissionRows = $page['rows'];

    if (($type ?? null) === 'reimbursement') {
        foreach ($ownerSubmissionRows as &$ownerSubmissionRow) {
            if (($ownerSubmissionRow['status_key'] ?? '') === 'disetujui') {
                $requestCode = strtolower($ownerSubmissionRow['request_code']);
                $ownerSubmissionRow['approval_attachment'] = 'bukti-reimbursement-' . $requestCode . '.jpg';
                $ownerSubmissionRow['approval_attachment_size'] = '198 KB';
            } else {
                $ownerSubmissionRow['approval_attachment'] = null;
                $ownerSubmissionRow['approval_attachment_size'] = null;
            }
        }
        unset($ownerSubmissionRow);
    }

    $ownerSubmissionsConfig = [
        'type' => $type,
        'rows' => $ownerSubmissionRows,
        'label' => $page['label'],
        'kind_label' => $page['kind_label'],
        'start_label' => $page['start_label'],
        'end_label' => $page['end_label'],
        'detail_value_label' => $page['detail_value_label'],
        'reason_label' => $page['reason_label'],
        'attachment_base_url' => asset('owner/documents'),
    ];
@endphp

<div
    class="owner-submissions-page"
    data-owner-submissions-config="{{ json_encode($ownerSubmissionsConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
>

    {{-- Judul halaman --}}
    <header class="owner-submissions-heading">
        <h1>{{ $page['title'] }}</h1>
        <p>{{ $page['description'] }}</p>
    </header>

    {{-- Daftar pengajuan --}}
    <section class="owner-submissions-panel">

        <div class="owner-submissions-panel-heading">
            <h2>{{ $page['list_title'] }}</h2>
        </div>

        {{-- Pencarian dan filter --}}
        <div class="owner-submissions-filters owner-submissions-filters-no-kind">

            <input
                type="search"
                id="submission-search"
                placeholder="⌕  Cari nama atau ID karyawan..."
                aria-label="Cari karyawan"
            >

            <select id="submission-status" aria-label="Filter status">
                <option value="semua">Semua Status</option>
                <option value="menunggu">Menunggu</option>
                <option value="disetujui">Disetujui</option>
                <option value="ditolak">Ditolak</option>
            </select>

            <input
                type="month"
                id="submission-month"
                value="2026-10"
                aria-label="Pilih bulan"
            >

        </div>

        {{-- Tabel --}}
        <div class="owner-submissions-table-wrap">

            <table class="owner-submissions-table">
                <thead>
                    <tr>
                        <th>KARYAWAN</th>
                        <th>ID</th>
                        <th>{{ $page['date_column'] }}</th>
                        <th>{{ $page['value_column'] }}</th>
                        <th>TANGGAL PENGAJUAN</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody id="submission-table-body">
                    @foreach ($page['rows'] as $item)
                        <tr
                            data-submission-row
                            data-request-id="{{ $item['request_code'] }}"
                            data-office="{{ $item['office'] }}"
                            data-status="{{ $item['status_key'] }}"
                            data-month="{{ substr($item['submitted'], 0, 7) }}"
                        >
                            <td>
                                <div class="owner-submission-employee">
                                    <span class="owner-submission-avatar">
                                        {{ $item['initials'] }}
                                    </span>
                                    <strong>{{ $item['employee_name'] }}</strong>
                                </div>
                            </td>

                            <td>{{ $item['employee_id'] }}</td>
                            <td>{{ $item['date_label'] }}</td>
                            <td>{{ $item['table_value'] }}</td>
                            <td>{{ $item['submitted_label'] }}</td>

                            <td>
                                <span class="owner-submission-status status-{{ $item['status_key'] }}">
                                    <i></i>{{ $item['status'] }}
                                </span>
                            </td>

                            <td>
                                <button
                                    type="button"
                                    class="owner-submission-detail-button"
                                    data-open-request="{{ $item['request_code'] }}"
                                >
                                    <span aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" 
                                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-eye preview-icon">
                                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                    </span>
                                    Detail
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>

            </table>
        </div>

        <div id="submission-empty" class="owner-submissions-empty" hidden>
            Tidak ada pengajuan yang sesuai dengan filter.
        </div>

        {{-- Footer --}}
        <footer class="owner-submissions-footer">
            <span id="submission-count">Menampilkan data pengajuan</span>

            <nav class="owner-submissions-pagination" id="submission-pagination" aria-label="Navigasi halaman pengajuan"></nav>
        </footer>

    </section>
</div>

{{-- Popup detail pengajuan --}}
<div
    class="owner-request-modal"
    id="owner-request-modal"
    hidden
    aria-hidden="true"
>
    <div class="owner-request-backdrop" aria-hidden="true"></div>

    <section
        class="owner-request-dialog"
        role="dialog"
        aria-modal="true"
        aria-labelledby="owner-request-modal-title"
    >
        <header class="owner-request-modal-header">
            <div class="owner-request-modal-title-group">
                <span class="owner-request-title-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-list-collapse preview-icon"><path d="M10 5h11"/><path d="M10 12h11"/><path d="M10 19h11"/><path d="m3 10 3-3-3-3"/><path d="m3 20 3-3-3-3"/></svg>
                </span>
                <h2 id="owner-request-modal-title">
                    Detail Pengajuan {{ $page['label'] }}
                </h2>
            </div>

            <span class="owner-submission-status" id="modal-status"></span>

        </header>

        <div class="owner-request-modal-body">

            {{-- Identitas karyawan --}}
            <div class="owner-request-person">
                <span class="owner-request-person-avatar" id="modal-avatar"></span>
                <div>
                    <strong id="modal-employee-name"></strong>
                    <small id="modal-employee-meta"></small>
                </div>
            </div>

            {{-- Informasi karyawan --}}
            <section class="owner-request-section">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-user-round preview-icon"><circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/></svg>
                    INFORMASI KARYAWAN
                </h3>

                <div class="owner-request-info-box">
                    <div class="owner-request-info-row">
                        <span>Nama Karyawan</span>
                        <strong id="modal-info-name"></strong>
                    </div>

                    <div class="owner-request-info-row">
                        <span>ID Karyawan</span>
                        <strong id="modal-info-id"></strong>
                    </div>

                    <div class="owner-request-info-row">
                        <span>Jabatan</span>
                        <strong id="modal-info-position"></strong>
                    </div>
                </div>
            </section>

            {{-- Informasi pengajuan --}}
            <section class="owner-request-section">
                <h3 id="modal-request-section-title">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-book-open-text preview-icon"><path d="M12 5v16"/><path d="M16 13h2"/><path d="M16 9h2"/><path d="M20.001 19A2 2 0 0022 17V5a2 2 0 00-1.999-2L16 3.002A5 5 0 0012 5a5 5 0 00-4-2H4a2 2 0 00-2 2v12a2 2 0 001.999 2H8a5 5 0 014 2 5 5 0 014-2z"/><path d="M6 13h2"/><path d="M6 9h2"/></svg>
                    INFORMASI {{ strtoupper($page['label']) }}
                </h3>

                <div class="owner-request-info-box">

                    <div class="owner-request-info-row">
                        <span id="modal-kind-label"></span>
                        <strong class="owner-request-highlight" id="modal-kind"></strong>
                    </div>

                    <div class="owner-request-info-row">
                        <span id="modal-start-label"></span>
                        <strong id="modal-start-value"></strong>
                    </div>

                    <div class="owner-request-info-row">
                        <span id="modal-end-label"></span>
                        <strong id="modal-end-value"></strong>
                    </div>

                    <div class="owner-request-info-row">
                        <span id="modal-detail-value-label"></span>
                        <strong id="modal-detail-value"></strong>
                    </div>

                    <div class="owner-request-info-row">
                        <span>Tanggal Pengajuan</span>
                        <strong id="modal-submitted"></strong>
                    </div>

                    <div class="owner-request-reason">
                        <span id="modal-reason-label"></span>
                        <p id="modal-reason"></p>
                    </div>

                </div>
            </section>

            {{-- Lampiran --}}
            <section class="owner-request-section" id="modal-attachment-section">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-file preview-icon"><path d="M6 22a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h8a2.4 2.4 0 0 1 1.704.706l3.588 3.588A2.4 2.4 0 0 1 20 8v12a2 2 0 0 1-2 2z"/><path d="M14 2v5a1 1 0 0 0 1 1h5"/></svg>
                    LAMPIRAN
                </h3>

                <div class="owner-request-attachment-list">
                    <div class="owner-request-attachment" id="modal-employee-attachment-row">
                        <span class="owner-request-file-icon" id="modal-attachment-type">JPG</span>
                        <div class="owner-request-file-info">
                            <strong id="modal-attachment-name"></strong>
                            <small id="modal-attachment-size"></small>
                        </div>
                        <button
                            type="button"
                            id="modal-attachment-view"
                            aria-label="Lihat lampiran pengajuan"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-eye preview-icon"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                            Lihat
                        </button>
                    </div>

                    <div class="owner-request-attachment owner-request-attachment-approval" id="modal-approval-attachment-row" hidden>
                        <span class="owner-request-file-icon" id="modal-approval-attachment-type">JPG</span>
                        <div class="owner-request-file-info">
                            <strong id="modal-approval-attachment-name"></strong>
                            <small id="modal-approval-attachment-size"></small>
                        </div>
                        <button
                            type="button"
                            id="modal-approval-attachment-view"
                            aria-label="Lihat bukti reimbursement yang disetujui Admin"
                        >
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-eye preview-icon"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                            Lihat
                        </button>
                    </div>
                </div>
            </section>

            <div
                class="owner-request-attachment-preview"
                id="modal-attachment-preview"
                hidden
            >
                <div class="owner-request-preview-header">
                    <strong id="modal-attachment-preview-title">Pratinjau Lampiran</strong>
                    <div class="owner-request-preview-actions">
                        <div class="owner-request-preview-zoom-controls" id="modal-attachment-zoom-controls" hidden aria-label="Kontrol zoom gambar">
                            <button type="button" id="modal-attachment-zoom-out" aria-label="Perkecil pratinjau">−</button>
                            <span id="modal-attachment-zoom-level" aria-live="polite">100%</span>
                            <button type="button" id="modal-attachment-zoom-in" aria-label="Perbesar pratinjau">+</button>
                            <button type="button" id="modal-attachment-zoom-fit">Sesuaikan</button>
                        </div>
                        <button
                            type="button"
                            id="modal-attachment-preview-close"
                        >
                            Tutup Pratinjau
                        </button>
                    </div>
                </div>

                <div class="owner-request-preview-stage" id="modal-attachment-preview-stage">
                    <img
                        id="modal-attachment-image"
                        class="owner-request-preview-image"
                        alt="Pratinjau lampiran pengajuan"
                        hidden
                    >
                    <iframe
                        id="modal-attachment-frame"
                        title="Pratinjau dokumen pengajuan"
                        src="about:blank"
                        hidden
                    ></iframe>
                </div>
                <p class="owner-request-preview-hint" id="modal-attachment-preview-hint" hidden>
                    Gunakan tombol − dan + untuk mengatur ukuran gambar. Gulir area pratinjau jika gambar diperbesar.
                </p>
            </div>

            {{-- Informasi pemrosesan --}}
            <section class="owner-request-section">
                <h3>
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-circle-alert preview-icon"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>
                    INFORMASI PEMROSESAN
                </h3>

                <div class="owner-request-processing" id="modal-processing">
                    Pengajuan ini masih menunggu pemrosesan oleh Admin.
                </div>
            </section>

        </div>

        <footer class="owner-request-modal-footer">
            <button type="button" data-close-request>Tutup</button>
        </footer>
    </section>
</div>





<script src="{{ asset('owner/js/pengajuan.js') }}"></script>
@endsection
