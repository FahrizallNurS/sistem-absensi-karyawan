# Perubahan perbaikan wizard pendaftaran karyawan

## Penyebab 500 setelah step 3
`create.blade.php` (step 4) memakai komponen `fingerprint` lama dengan variabel
`$enrollmentPhase` / `$enrollmentError` yang tidak ada di `Create.php`.
Step 4 sekarang memakai `registration-summary`, dan `success` setelah finalisasi.

## HAPUS file/folder lama ini dari project (zip tidak bisa menghapus)
- app/Actions/Employees/            (jika sudah ada versi lama; ganti isinya dengan zip ini)
- app/Support/Drafts/
- app/Support/Employees/EmployeeRegistrationDraft.php
- app/Support/Employees/FinalizeEmployeeRegistration.php
- app/Support/Mock/
- resources/views/components/karyawan/wizard/fingerprint.blade.php
- resources/views/components/karyawan/wizard/biodata.blade.php
- resources/views/components/karyawan/wizard/documents.blade.php
- resources/views/components/karyawan/wizard/account.blade.php
- resources/views/livewire/admin/Dashboard/
- resources/views/livewire/admin/pengajuan/Index.blade.php
- resources/views/pages/uji-livewire.blade.php

Setelah itu jalankan:
    composer dump-autoload
    php artisan view:clear && php artisan optimize:clear
