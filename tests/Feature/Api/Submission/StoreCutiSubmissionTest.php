<?php

namespace Tests\Feature\Api\Submission;

use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class StoreCutiSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/mobile/pengajuan/cuti';

    private User $user;

    private Karyawan $employee;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-10 10:00:00', 'Asia/Jakarta')
        );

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

    public function test_employee_can_submit_cuti(): void
    {
        $payload = $this->payload();

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $payload)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Pengajuan cuti berhasil dikirim.')
            ->assertJsonPath('data.jenis', 'cuti')
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.status_label', 'Menunggu')
            ->assertJsonPath('data.uuid_pengajuan', $payload['uuid_pengajuan']);

        $this->assertDatabaseHas('pengajuan_cuti', [
            'uuid_pengajuan' => $payload['uuid_pengajuan'],
            'karyawan_id' => $this->employee->id,
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-11-11',
            'tanggal_selesai' => '2026-11-12',
            'keterangan' => 'Keperluan keluarga.',
            'status' => 'Pending',
        ]);
    }

    public function test_free_text_jenis_cuti_is_accepted(): void
    {
        $jenisCuti = 'Cuti pernikahan saudara kandung';

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'jenis_cuti' => $jenisCuti,
            ]))
            ->assertCreated();

        $this->assertDatabaseHas('pengajuan_cuti', [
            'karyawan_id' => $this->employee->id,
            'jenis_cuti' => $jenisCuti,
        ]);
    }

    public function test_yesterday_start_date_is_rejected(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'tanggal_mulai' => '2026-11-09',
                'tanggal_selesai' => '2026-11-10',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal_mulai');

        $this->assertDatabaseCount('pengajuan_cuti', 0);
    }

    public function test_end_date_before_start_date_is_rejected(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'tanggal_mulai' => '2026-11-12',
                'tanggal_selesai' => '2026-11-11',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal_selesai');

        $this->assertDatabaseCount('pengajuan_cuti', 0);
    }

    public function test_overlap_with_existing_izin_is_rejected(): void
    {
        $this->existingIzin('Pending', '2026-11-11', '2026-11-12');

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('code', 'SUBMISSION_OVERLAP')
            ->assertJsonPath('data.jenis_pengajuan', 'izin');

        $this->assertDatabaseCount('pengajuan_cuti', 0);
    }

    public function test_overlap_with_existing_cuti_is_rejected(): void
    {
        $this->existingCuti('Disetujui', '2026-11-12', '2026-11-13');

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('code', 'SUBMISSION_OVERLAP')
            ->assertJsonPath('data.jenis_pengajuan', 'cuti');

        $this->assertDatabaseCount('pengajuan_cuti', 1);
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
                'Pengajuan cuti sudah tercatat sebelumnya.',
            )
            ->assertJsonPath('data.uuid_pengajuan', $payload['uuid_pengajuan']);

        $this->assertDatabaseCount('pengajuan_cuti', 1);
    }

    public function test_uuid_owned_by_another_employee_is_rejected(): void
    {
        $otherUser = User::factory()->create([
            'nama' => 'Siti Aminah',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $otherEmployee = $this->employeeFor($otherUser);

        $this->existingCuti(
            'Pending',
            '2026-12-01',
            '2026-12-02',
            $otherEmployee,
            '0f1e7e6a-3b5a-4f8c-9a4d-1c2b3a4d5e6f',
        );

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'uuid_pengajuan' => '0f1e7e6a-3b5a-4f8c-9a4d-1c2b3a4d5e6f',
            ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'UUID_CONFLICT');

        $this->assertDatabaseCount('pengajuan_cuti', 1);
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

        $this->assertDatabaseCount('pengajuan_cuti', 0);
    }

    public function test_guest_cannot_submit_cuti(): void
    {
        $this->postJson(self::ENDPOINT, $this->payload())
            ->assertUnauthorized();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'uuid_pengajuan' => Str::uuid()->toString(),
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-11-11',
            'tanggal_selesai' => '2026-11-12',
            'keterangan' => 'Keperluan keluarga.',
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
    ): PengajuanIzin {
        return PengajuanIzin::create([
            'uuid_pengajuan' => Str::uuid()->toString(),
            'karyawan_id' => $this->employee->id,
            'jenis_izin' => 'Lainnya',
            'tanggal_mulai' => $startDate,
            'tanggal_selesai' => $endDate,
            'keterangan' => 'Izin yang sudah ada.',
            'status' => $status,
        ]);
    }

    private function existingCuti(
        string $status,
        string $startDate,
        string $endDate,
        ?Karyawan $employee = null,
        ?string $uuid = null,
    ): PengajuanCuti {
        return PengajuanCuti::create([
            'uuid_pengajuan' => $uuid ?? Str::uuid()->toString(),
            'karyawan_id' => ($employee ?? $this->employee)->id,
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => $startDate,
            'tanggal_selesai' => $endDate,
            'keterangan' => 'Cuti yang sudah ada.',
            'status' => $status,
        ]);
    }
}
