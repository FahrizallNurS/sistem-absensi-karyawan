<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\PengajuanReimbursement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Data uji untuk endpoint reimbursement mobile.
 *
 * Jalankan:
 *   php artisan db:seed --class=ReimbursementTestSeeder
 *
 * Aman dijalankan berulang kali: akun dicari berdasarkan email dan
 * pengajuan berdasarkan uuid_pengajuan yang tetap, jadi tidak menggandakan data.
 */
class ReimbursementTestSeeder extends Seeder
{
    public const PASSWORD = 'password123';

    public const EMAIL_UTAMA = 'reimbursement.test@example.com';

    public const EMAIL_LAIN = 'reimbursement.lain@example.com';

    // UUID tetap supaya seeder idempoten dan mudah dipakai di Postman.
    private const UUID_PENDING = '11111111-1111-4111-8111-111111111111';

    private const UUID_DISETUJUI = '22222222-2222-4222-8222-222222222222';

    private const UUID_DITOLAK = '33333333-3333-4333-8333-333333333333';

    private const UUID_PENDING_2 = '44444444-4444-4444-8444-444444444444';

    private const UUID_MILIK_LAIN = '55555555-5555-4555-8555-555555555555';

    private const DISK = 'public';

    // PNG 1x1 piksel, cukup untuk menguji unduh lampiran.
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException(
                'ReimbursementTestSeeder hanya boleh dijalankan di environment local.'
            );
        }

        $utama = $this->karyawan(
            email: self::EMAIL_UTAMA,
            nama: 'Tester Reimbursement',
            jenisKelamin: 'L',
            jabatan: 'Staf Uji',
        );

        $lain = $this->karyawan(
            email: self::EMAIL_LAIN,
            nama: 'Karyawan Lain',
            jenisKelamin: 'P',
            jabatan: 'Staf Uji 2',
        );

        $today = CarbonImmutable::now(config('attendance.mobile.timezone'));

        // 1. Menunggu (Pending)
        $this->pengajuan($utama, self::UUID_PENDING, [
            'tanggal_transaksi' => $today->subDays(1)->toDateString(),
            'keperluan_pengeluaran' => 'Bensin perjalanan dinas ke klien',
            'nominal' => '150000.00',
            'status' => 'Pending',
            'file_lampiran_path' => $this->simpanFile('seed-reimbursement-pending.png'),
        ]);

        // 2. Disetujui, lengkap dengan bukti transfer dari admin
        $this->pengajuan($utama, self::UUID_DISETUJUI, [
            'tanggal_transaksi' => $today->subDays(5)->toDateString(),
            'keperluan_pengeluaran' => 'Pembelian alat tulis kantor',
            'nominal' => '275500.00',
            'status' => 'Disetujui',
            'diproses_pada' => $today->subDays(3)->toDateTimeString(),
            'file_lampiran_path' => $this->simpanFile('seed-reimbursement-disetujui.png'),
            'bukti_transfer_path' => $this->simpanFile('seed-reimbursement-bukti-transfer.png'),
        ]);

        // 3. Ditolak, dengan alasan penolakan
        $this->pengajuan($utama, self::UUID_DITOLAK, [
            'tanggal_transaksi' => $today->subDays(9)->toDateString(),
            'keperluan_pengeluaran' => 'Makan siang tim (tanpa nota rinci)',
            'nominal' => '420000.00',
            'status' => 'Ditolak',
            'diproses_pada' => $today->subDays(7)->toDateTimeString(),
            'alasan_penolakan' => 'Nota tidak terbaca, mohon ajukan ulang dengan foto yang jelas.',
            'file_lampiran_path' => $this->simpanFile('seed-reimbursement-ditolak.png'),
        ]);

        // 4. Pending kedua, nominal besar, untuk uji daftar/pagination
        $this->pengajuan($utama, self::UUID_PENDING_2, [
            'tanggal_transaksi' => $today->toDateString(),
            'keperluan_pengeluaran' => 'Tiket kereta untuk pelatihan',
            'nominal' => '1250000.00',
            'status' => 'Pending',
            'file_lampiran_path' => $this->simpanFile('seed-reimbursement-pending-2.png'),
        ]);

        // 5. Milik karyawan lain: untuk menguji bahwa data orang lain tidak bisa dibaca
        $milikLain = $this->pengajuan($lain, self::UUID_MILIK_LAIN, [
            'tanggal_transaksi' => $today->subDays(2)->toDateString(),
            'keperluan_pengeluaran' => 'Parkir (milik karyawan lain)',
            'nominal' => '30000.00',
            'status' => 'Pending',
            'file_lampiran_path' => $this->simpanFile('seed-reimbursement-lain.png'),
        ]);

        $this->command?->info('Seeder reimbursement selesai.');
        $this->command?->table(
            ['Keterangan', 'Nilai'],
            [
                ['Email login', self::EMAIL_UTAMA],
                ['Password', self::PASSWORD],
                ['Pengajuan milik akun ini', $utama->pengajuanReimbursement()->count()],
                ['ID pengajuan karyawan lain (harus 404)', $milikLain->id],
            ],
        );

        $this->command?->warn(
            'Pastikan sudah menjalankan "php artisan storage:link" agar file lampiran bisa diakses.'
        );
    }

    private function karyawan(
        string $email,
        string $nama,
        string $jenisKelamin,
        string $jabatan,
    ): Karyawan {
        $user = User::withTrashed()->firstOrNew(['email' => $email]);

        if ($user->trashed()) {
            $user->restore();
        }

        $user->nama = $nama;
        $user->email = $email;
        $user->password = self::PASSWORD; // di-hash otomatis oleh cast "hashed"
        $user->role = 'karyawan';
        $user->is_active = true;
        $user->jenis_kelamin = $jenisKelamin;
        $user->no_hp = '081234567890';
        $user->alamat = 'Alamat uji, Surakarta';
        $user->save();

        $karyawan = Karyawan::withTrashed()->firstOrNew(['users_id' => $user->id]);

        if ($karyawan->trashed()) {
            $karyawan->restore();
        }

        $karyawan->jk_karyawan = $jenisKelamin;
        $karyawan->jabatan = $jabatan;
        // Kolom ini NOT NULL di migration, jadi diisi path dummy.
        $karyawan->pas_foto_path = $karyawan->pas_foto_path ?: 'seed/pas-foto.png';
        $karyawan->ktp_path = $karyawan->ktp_path ?: 'seed/ktp.png';
        $karyawan->kk_path = $karyawan->kk_path ?: 'seed/kk.png';
        $karyawan->save();

        return $karyawan;
    }

    private function pengajuan(Karyawan $karyawan, string $uuid, array $data): PengajuanReimbursement
    {
        $pengajuan = PengajuanReimbursement::query()
            ->where('uuid_pengajuan', $uuid)
            ->first() ?? new PengajuanReimbursement;

        $pengajuan->fill([
            'uuid_pengajuan' => $uuid,
            'karyawan_id' => $karyawan->id,
            'diproses_pada' => null,
            'alasan_penolakan' => null,
            'bukti_transfer_path' => null,
            ...$data,
        ]);

        $pengajuan->save();

        return $pengajuan;
    }

    /**
     * Simpan PNG dummy ke disk public dan kembalikan path relatifnya,
     * sama seperti SubmissionAttachmentStorage::store().
     */
    private function simpanFile(string $nama): string
    {
        $path = 'pengajuan/reimbursement/'.$nama;

        Storage::disk(self::DISK)->put($path, base64_decode(self::PNG_BASE64));

        return $path;
    }
}