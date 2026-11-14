<?php

namespace Tests\Feature\Api\Submission;

use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class StoreIzinSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/mobile/pengajuan/izin';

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

        $this->employee = $this->employeeFor($this->user);

        $this->token = $this->user->createToken('Android Test', ['mobile:access'])
            ->plainTextToken;
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_employee_can_submit_izin_without_attachment(): void
    {
        $payload = $this->payload();

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $payload)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Pengajuan izin berhasil dikirim.')
            ->assertJsonPath('data.jenis', 'izin')
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.status_label', 'Menunggu')
            ->assertJsonPath('data.uuid_pengajuan', $payload['uuid_pengajuan'])
            ->assertJsonMissingPath('data.file_lampiran_path');

        $this->assertDatabaseHas('pengajuan_izin', [
            'uuid_pengajuan' => $payload['uuid_pengajuan'],
            'karyawan_id' => $this->employee->id,
            'jenis_izin' => 'Lainnya',
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-11-11',
            'keterangan' => 'Mengurus dokumen keluarga.',
            'file_lampiran_path' => null,
            'status' => 'Pending',
        ]);
    }

    public function test_sakit_requires_attachment(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'jenis_izin' => 'Sakit',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lampiran');

        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_sakit_with_attachment_is_stored_with_random_name(): void
    {
        $attachment = UploadedFile::fake()->create(
            'surat-sakit.pdf',
            100,
            'application/pdf',
        );

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'jenis_izin' => 'Sakit',
                'lampiran' => $attachment,
            ]))
            ->assertCreated();

        $submission = PengajuanIzin::query()->firstOrFail();

        $this->assertNotNull($submission->file_lampiran_path);
        $this->assertStringStartsWith(
            'pengajuan/izin/',
            $submission->file_lampiran_path,
        );
        $this->assertStringNotContainsString(
            'surat-sakit.pdf',
            $submission->file_lampiran_path,
        );
        Storage::disk('local')->assertExists($submission->file_lampiran_path);
    }

    public function test_attachment_with_invalid_mime_is_rejected(): void
    {
        $attachment = UploadedFile::fake()->create(
            'lampiran.txt',
            10,
            'text/plain',
        );

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'jenis_izin' => 'Sakit',
                'lampiran' => $attachment,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lampiran');

        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_attachment_larger_than_limit_is_rejected(): void
    {
        $attachment = UploadedFile::fake()->create(
            'lampiran.pdf',
            5121,
            'application/pdf',
        );

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'jenis_izin' => 'Sakit',
                'lampiran' => $attachment,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lampiran');

        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_start_date_older_than_allowed_back_days_is_rejected(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'tanggal_mulai' => '2026-11-02',
                'tanggal_selesai' => '2026-11-02',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal_mulai');

        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_overlap_with_existing_izin_is_rejected(): void
    {
        $this->existingIzin('Pending', '2026-11-09', '2026-11-10');

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('code', 'SUBMISSION_OVERLAP')
            ->assertJsonPath('data.jenis_pengajuan', 'izin')
            ->assertJsonPath('data.tanggal_mulai', '2026-11-09')
            ->assertJsonPath('data.tanggal_selesai', '2026-11-10');

        $this->assertDatabaseCount('pengajuan_izin', 1);
    }

    public function test_overlap_with_existing_cuti_is_rejected(): void
    {
        $this->existingCuti('Disetujui', '2026-11-09', '2026-11-10');

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('code', 'SUBMISSION_OVERLAP')
            ->assertJsonPath('data.jenis_pengajuan', 'cuti');

        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_duplicate_uuid_returns_existing_submission(): void
    {
        $payload = $this->payload();

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $payload)
            ->assertCreated();

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $payload)
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Pengajuan izin sudah tercatat sebelumnya.',
            )
            ->assertJsonPath('data.uuid_pengajuan', $payload['uuid_pengajuan']);

        $this->assertDatabaseCount('pengajuan_izin', 1);
    }

    public function test_uuid_owned_by_another_employee_is_rejected(): void
    {
        $otherUser = User::factory()->create([
            'nama' => 'Siti Aminah',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $otherEmployee = $this->employeeFor($otherUser);

        $this->existingIzin(
            'Pending',
            '2026-12-01',
            '2026-12-02',
            $otherEmployee,
            '2f1e7e6a-3b5a-4f8c-9a4d-1c2b3a4d5e6f',
        );

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'uuid_pengajuan' => '2f1e7e6a-3b5a-4f8c-9a4d-1c2b3a4d5e6f',
            ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'UUID_CONFLICT');

        $this->assertDatabaseCount('pengajuan_izin', 1);
    }

    public function test_user_without_employee_profile_cannot_submit(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $token = $admin->createToken('Android Admin', ['mobile:access'])
            ->plainTextToken;

        $this->withToken($token)
            ->postJson(self::ENDPOINT, $this->payload())
            ->assertUnprocessable()
            ->assertJsonPath('code', 'EMPLOYEE_NOT_FOUND');

        $this->assertDatabaseCount('pengajuan_izin', 0);
    }

    public function test_guest_cannot_submit_izin(): void
    {
        $this->postJson(self::ENDPOINT, $this->payload())
            ->assertUnauthorized();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'uuid_pengajuan' => Str::uuid()->toString(),
            'jenis_izin' => 'Lainnya',
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-11-11',
            'keterangan' => 'Mengurus dokumen keluarga.',
        ], $overrides);
    }

    private function employeeFor(User $user): Karyawan
    {
        return Karyawan::create([
            'users_id' => $user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Staff',
            'pas_foto_path' => 'photos/'.$user->id.'.jpg',
            'ktp_path' => 'documents/ktp-'.$user->id.'.jpg',
            'kk_path' => 'documents/kk-'.$user->id.'.jpg',
        ]);
    }

    private function existingIzin(
        string $status,
        string $startDate,
        string $endDate,
        ?Karyawan $employee = null,
        ?string $uuid = null,
    ): PengajuanIzin {
        return PengajuanIzin::create([
            'uuid_pengajuan' => $uuid ?? Str::uuid()->toString(),
            'karyawan_id' => ($employee ?? $this->employee)->id,
            'jenis_izin' => 'Lainnya',
            'tanggal_mulai' => $startDate,
            'tanggal_selesai' => $endDate,
            'keterangan' => 'Pengajuan yang sudah ada.',
            'status' => $status,
        ]);
    }

    private function existingCuti(
        string $status,
        string $startDate,
        string $endDate,
    ): PengajuanCuti {
        return PengajuanCuti::create([
            'uuid_pengajuan' => Str::uuid()->toString(),
            'karyawan_id' => $this->employee->id,
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => $startDate,
            'tanggal_selesai' => $endDate,
            'keterangan' => 'Cuti yang sudah ada.',
            'status' => $status,
        ]);
    }
}
