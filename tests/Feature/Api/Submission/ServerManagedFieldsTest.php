<?php

namespace Tests\Feature\Api\Submission;

use App\Models\Karyawan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ServerManagedFieldsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Karyawan $employee;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-10 10:00:00', 'Asia/Jakarta')
        );

        Storage::fake('local');

        $this->user = User::factory()->create([
            'nama' => 'Budi Santoso',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $this->employee = Karyawan::create([
            'users_id' => $this->user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Staff',
            'pas_foto_path' => 'photos/'.$this->user->id.'.jpg',
            'ktp_path' => 'documents/ktp-'.$this->user->id.'.jpg',
            'kk_path' => 'documents/kk-'.$this->user->id.'.jpg',
        ]);

        $this->token = $this->user->createToken('Android Test', ['mobile:access'])
            ->plainTextToken;
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_submission_endpoints_reject_server_managed_fields(): void
    {
        $cases = [
            [
                '/api/v1/mobile/pengajuan/izin',
                [
                    'jenis_izin' => 'Lainnya',
                    'tanggal_mulai' => '2026-11-10',
                    'tanggal_selesai' => '2026-11-11',
                    'keterangan' => 'Mengurus dokumen keluarga.',
                ],
            ],
            [
                '/api/v1/mobile/pengajuan/cuti',
                [
                    'jenis_cuti' => 'Cuti tahunan',
                    'tanggal_mulai' => '2026-11-11',
                    'tanggal_selesai' => '2026-11-12',
                    'keterangan' => 'Keperluan keluarga.',
                ],
            ],
            [
                '/api/v1/mobile/pengajuan/lembur',
                [
                    'tanggal_lembur' => '2026-11-11',
                    'jam_mulai' => '18:00',
                    'jam_selesai' => '20:00',
                    'alasan_lembur' => 'Menyelesaikan laporan.',
                ],
            ],
            [
                '/api/v1/mobile/pengajuan/reimbursement',
                [
                    'tanggal_transaksi' => '2026-11-09',
                    'keperluan_pengeluaran' => 'Transport kunjungan client.',
                    'nominal' => '125000.50',
                ],
            ],
        ];

        foreach ($cases as [$endpoint, $payload]) {
            $this->withToken($this->token)
                ->postJson($endpoint, array_merge($payload, [
                    'uuid_pengajuan' => Str::uuid()->toString(),
                    'lampiran' => UploadedFile::fake()->create(
                        'lampiran.pdf',
                        100,
                        'application/pdf',
                    ),
                    'karyawan_id' => $this->employee->id,
                    'status' => 'Disetujui',
                    'diproses_pada' => '2026-11-10 10:00:00',
                    'alasan_penolakan' => 'Ditolak.',
                    'file_lampiran_path' => 'pengajuan/izin/palsu.pdf',
                    'bukti_transfer_path' => 'pengajuan/reimbursement/palsu.pdf',
                ]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors([
                    'karyawan_id',
                    'status',
                    'diproses_pada',
                    'alasan_penolakan',
                    'file_lampiran_path',
                    'bukti_transfer_path',
                ]);
        }

        $this->assertDatabaseCount('pengajuan_izin', 0);
        $this->assertDatabaseCount('pengajuan_cuti', 0);
        $this->assertDatabaseCount('pengajuan_lembur', 0);
        $this->assertDatabaseCount('pengajuan_reimbursement', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
