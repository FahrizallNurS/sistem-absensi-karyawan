<?php

namespace Database\Seeders;

use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Pengajuan berstatus Pending (menunggu) untuk akun farid@gmail.com,
 * satu set untuk setiap jenis: izin, cuti, lembur, dan reimbursement.
 *
 * Jalankan:
 *   php artisan db:seed --class=FaridPengajuanPendingSeeder
 *
 * Aman dijalankan berulang kali: pengajuan dicari berdasarkan uuid_pengajuan
 * yang tetap, jadi tidak menggandakan data. Menjalankan ulang juga
 * mengembalikan kedelapan pengajuan ini ke Pending dan menyegarkan tanggalnya
 * terhadap hari ini.
 */
class FaridPengajuanPendingSeeder extends Seeder
{
    private const EMAIL = 'farid@gmail.com';

    private const DISK = 'public';

    // UUID tetap supaya seeder idempoten.
    private const UUID_IZIN_1 = 'f0000000-0000-4000-8000-000000000001';

    private const UUID_IZIN_2 = 'f0000000-0000-4000-8000-000000000002';

    private const UUID_CUTI_1 = 'f0000000-0000-4000-8000-000000000003';

    private const UUID_CUTI_2 = 'f0000000-0000-4000-8000-000000000004';

    private const UUID_LEMBUR_1 = 'f0000000-0000-4000-8000-000000000005';

    private const UUID_LEMBUR_2 = 'f0000000-0000-4000-8000-000000000006';

    private const UUID_REIMBURSEMENT_1 = 'f0000000-0000-4000-8000-000000000007';

    private const UUID_REIMBURSEMENT_2 = 'f0000000-0000-4000-8000-000000000008';

    // PNG 1x1 piksel, cukup untuk lampiran dummy.
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException(
                'FaridPengajuanPendingSeeder hanya boleh dijalankan di environment local.'
            );
        }

        $karyawan = Karyawan::query()
            ->whereHas('user', fn ($query) => $query->where('email', self::EMAIL))
            ->first();

        if ($karyawan === null) {
            throw new RuntimeException(
                'Karyawan dengan email '.self::EMAIL.' tidak ditemukan.'
            );
        }

        $now = CarbonImmutable::now(config('attendance.mobile.timezone'));
        $today = $now->startOfDay();

        // ---------- IZIN ----------
        // 1. Izin sakit untuk besok sampai lusa, dengan lampiran surat dokter.
        $this->simpan(PengajuanIzin::class, self::UUID_IZIN_1, $karyawan, [
            'jenis_izin' => 'Sakit',
            'tanggal_mulai' => $today->addDay()->toDateString(),
            'tanggal_selesai' => $today->addDays(2)->toDateString(),
            'keterangan' => 'Demam dan dokter menyarankan istirahat selama dua hari.',
            'file_lampiran_path' => $this->simpanFile('pengajuan/izin', 'seed-farid-surat-dokter.png'),
        ], $now->subHours(5));

        // 2. Izin satu hari yang sudah lewat, tanpa lampiran.
        $this->simpan(PengajuanIzin::class, self::UUID_IZIN_2, $karyawan, [
            'jenis_izin' => 'Urusan Keluarga',
            'tanggal_mulai' => $today->subDays(4)->toDateString(),
            'tanggal_selesai' => $today->subDays(4)->toDateString(),
            'keterangan' => 'Mengantar keluarga mengurus dokumen di kantor kelurahan.',
            'file_lampiran_path' => null,
        ], $now->subDays(4)->subHours(2));

        // ---------- CUTI ----------
        // 3. Cuti dua hari yang melewati pergantian bulan (30 Nov - 1 Des),
        //    berguna untuk menguji filter periode berdasarkan tanggal kejadian.
        $this->simpan(PengajuanCuti::class, self::UUID_CUTI_1, $karyawan, [
            'jenis_cuti' => 'Cuti Tahunan',
            'tanggal_mulai' => $today->addDays(7)->toDateString(),
            'tanggal_selesai' => $today->addDays(8)->toDateString(),
            'keterangan' => 'Pulang kampung menghadiri acara keluarga.',
        ], $now->subDay());

        // 4. Cuti dua hari yang sudah lewat.
        $this->simpan(PengajuanCuti::class, self::UUID_CUTI_2, $karyawan, [
            'jenis_cuti' => 'Cuti Keperluan Pribadi',
            'tanggal_mulai' => $today->subDays(10)->toDateString(),
            'tanggal_selesai' => $today->subDays(9)->toDateString(),
            'keterangan' => 'Menyelesaikan urusan pribadi yang tidak bisa diwakilkan.',
        ], $now->subDays(11));

        // ---------- LEMBUR ----------
        // 5. Lembur biasa sore hari ini.
        $this->simpan(PengajuanLembur::class, self::UUID_LEMBUR_1, $karyawan, [
            'tanggal_lembur' => $today->toDateString(),
            'jam_mulai' => '18:00',
            'jam_selesai' => '20:30',
            'alasan_lembur' => 'Menyelesaikan laporan akhir bulan.',
        ], $now->subHour());

        // 6. Lembur yang melewati tengah malam (22:00 - 01:00 keesokan hari).
        $this->simpan(PengajuanLembur::class, self::UUID_LEMBUR_2, $karyawan, [
            'tanggal_lembur' => $today->subDays(3)->toDateString(),
            'jam_mulai' => '22:00',
            'jam_selesai' => '01:00',
            'alasan_lembur' => 'Pemeliharaan server saat lalu lintas sepi.',
        ], $now->subDays(3)->subHours(6));

        // ---------- REIMBURSEMENT ----------
        // 7. Bensin perjalanan dinas.
        $this->simpan(PengajuanReimbursement::class, self::UUID_REIMBURSEMENT_1, $karyawan, [
            'tanggal_transaksi' => $today->subDay()->toDateString(),
            'keperluan_pengeluaran' => 'Bensin perjalanan dinas ke klien',
            'nominal' => '150000.00',
            'file_lampiran_path' => $this->simpanFile('pengajuan/reimbursement', 'seed-farid-reimbursement-1.png'),
            'bukti_transfer_path' => null,
            'catatan_admin' => null,
        ], $now->subHours(20));

        // 8. Tiket kereta untuk pelatihan, nominal lebih besar.
        $this->simpan(PengajuanReimbursement::class, self::UUID_REIMBURSEMENT_2, $karyawan, [
            'tanggal_transaksi' => $today->subDays(6)->toDateString(),
            'keperluan_pengeluaran' => 'Tiket kereta untuk pelatihan',
            'nominal' => '1250000.00',
            'file_lampiran_path' => $this->simpanFile('pengajuan/reimbursement', 'seed-farid-reimbursement-2.png'),
            'bukti_transfer_path' => null,
            'catatan_admin' => null,
        ], $now->subDays(6)->subHours(3));

        $this->command?->info('Seeder pengajuan pending untuk '.self::EMAIL.' selesai.');
        $this->command?->table(
            ['Jenis', 'Pending'],
            [
                ['Izin', PengajuanIzin::query()->where('karyawan_id', $karyawan->id)->where('status', 'Pending')->count()],
                ['Cuti', PengajuanCuti::query()->where('karyawan_id', $karyawan->id)->where('status', 'Pending')->count()],
                ['Lembur', PengajuanLembur::query()->where('karyawan_id', $karyawan->id)->where('status', 'Pending')->count()],
                ['Reimbursement', PengajuanReimbursement::query()->where('karyawan_id', $karyawan->id)->where('status', 'Pending')->count()],
            ],
        );

        $this->command?->warn(
            'Jalankan "php artisan storage:link" bila belum, agar file lampiran bisa dibuka.'
        );
    }

    /**
     * Buat atau perbarui satu pengajuan Pending berdasarkan uuid_pengajuan.
     *
     * @param  class-string<Model>  $modelClass
     * @param  array<string, mixed>  $data  Kolom khusus jenis pengajuan.
     */
    private function simpan(
        string $modelClass,
        string $uuid,
        Karyawan $karyawan,
        array $data,
        CarbonImmutable $diajukan,
    ): Model {
        $pengajuan = $modelClass::query()->where('uuid_pengajuan', $uuid)->first()
            ?? new $modelClass;

        $pengajuan->fill([
            'uuid_pengajuan' => $uuid,
            'karyawan_id' => $karyawan->id,
            'status' => 'Pending',
            'diproses_pada' => null,
            'alasan_penolakan' => null,
            ...$data,
        ]);

        // Waktu diajukan dibuat bervariasi supaya urutan di riwayat terlihat wajar.
        $pengajuan->created_at = $diajukan;
        $pengajuan->updated_at = $diajukan;
        $pengajuan->save();

        return $pengajuan;
    }

    /** Simpan PNG dummy ke disk public dan kembalikan path relatifnya. */
    private function simpanFile(string $folder, string $nama): string
    {
        $path = $folder.'/'.$nama;

        Storage::disk(self::DISK)->put($path, base64_decode(self::PNG_BASE64));

        return $path;
    }
}