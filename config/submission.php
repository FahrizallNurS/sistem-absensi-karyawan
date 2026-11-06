<?php

return [
    // Batas ukuran lampiran pengajuan dalam kilobyte.
    'attachment_max_kb' => 5120,

    // Ekstensi lampiran yang diizinkan.
    'attachment_mimes' => ['jpg', 'jpeg', 'png', 'pdf'],

    // Pengajuan izin boleh diajukan mundur maksimal 7 hari.
    'izin_back_days' => 7,

    // Pengajuan lembur boleh diajukan mundur maksimal 7 hari.
    'lembur_back_days' => 7,

    // Durasi lembur maksimal 720 menit (12 jam).
    'lembur_max_minutes' => 720,

    // Nominal reimbursement maksimal Rp50.000.000.
    'reimbursement_max_amount' => 50000000,

    // Pilihan jenis izin yang boleh dipakai aplikasi mobile.
    'jenis_izin' => ['Sakit', 'Keperluan Keluarga', 'Lainnya'],

    // Panjang maksimal teks jenis cuti.
    'jenis_cuti_max_length' => 100,

    // Panjang maksimal keterangan atau alasan pengajuan.
    'text_max_length' => 1000,

    // Status pengajuan yang dianggap masih aktif saat pengecekan overlap.
    'overlap_statuses' => ['Pending', 'Disetujui'],

    // Jumlah item per halaman pada daftar pengajuan.
    'per_page_default' => 10,
    'per_page_max' => 50,
];
