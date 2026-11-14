<?php

namespace Tests\Feature\Api\Submission;

use App\Models\Karyawan;
use App\Models\PengajuanLembur;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class StoreLemburSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/mobile/pengajuan/lembur';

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

    public function test_employee_can_submit_lembur(): void
    {
        $payload = $this->payload();

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $payload)
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Pengajuan lembur berhasil dikirim.')
            ->assertJsonPath('data.jenis', 'lembur')
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.status_label', 'Menunggu')
            ->assertJsonPath('data.uuid_pengajuan', $payload['uuid_pengajuan']);

        $submission = PengajuanLembur::query()->firstOrFail();

        $this->assertSame($this->employee->id, $submission->karyawan_id);
        $this->assertSame('2026-11-11', $submission->tanggal_lembur->toDateString());
        $this->assertSame('18:00', $this->time($submission->jam_mulai));
        $this->assertSame('20:00', $this->time($submission->jam_selesai));
        $this->assertSame('Menyelesaikan laporan.', $submission->alasan_lembur);
        $this->assertSame('Pending', $submission->status);
    }

    public function test_overnight_lembur_is_accepted(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'tanggal_lembur' => '2026-11-11',
                'jam_mulai' => '22:00',
                'jam_selesai' => '02:00',
            ]))
            ->assertCreated();

        $submission = PengajuanLembur::query()->firstOrFail();

        $this->assertSame('22:00', $this->time($submission->jam_mulai));
        $this->assertSame('02:00', $this->time($submission->jam_selesai));
    }

    public function test_lembur_longer_than_twelve_hours_is_rejected(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'jam_mulai' => '08:00',
                'jam_selesai' => '21:00',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('jam_selesai');

        $this->assertDatabaseCount('pengajuan_lembur', 0);
    }

    public function test_same_start_and_end_time_is_rejected(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'jam_mulai' => '18:00',
                'jam_selesai' => '18:00',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('jam_selesai');

        $this->assertDatabaseCount('pengajuan_lembur', 0);
    }

    public function test_date_older_than_allowed_back_days_is_rejected(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'tanggal_lembur' => '2026-11-02',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal_lembur');

        $this->assertDatabaseCount('pengajuan_lembur', 0);
    }

    public function test_overlapping_lembur_is_rejected(): void
    {
        $this->existingLembur('2026-11-11', '19:00', '21:00');

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload())
            ->assertStatus(409)
            ->assertJsonPath('code', 'SUBMISSION_OVERLAP')
            ->assertJsonPath('data.jenis_pengajuan', 'lembur')
            ->assertJsonPath('data.tanggal_lembur', '2026-11-11')
            ->assertJsonPath('data.jam_mulai', '19:00')
            ->assertJsonPath('data.jam_selesai', '21:00');

        $this->assertDatabaseCount('pengajuan_lembur', 1);
    }

    public function test_overnight_lembur_overlaps_next_day_lembur(): void
    {
        $this->existingLembur('2026-11-11', '01:00', '03:00');

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'tanggal_lembur' => '2026-11-10',
                'jam_mulai' => '23:00',
                'jam_selesai' => '02:00',
            ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'SUBMISSION_OVERLAP')
            ->assertJsonPath('data.jenis_pengajuan', 'lembur')
            ->assertJsonPath('data.tanggal_lembur', '2026-11-11')
            ->assertJsonPath('data.jam_mulai', '01:00')
            ->assertJsonPath('data.jam_selesai', '03:00');

        $this->assertDatabaseCount('pengajuan_lembur', 1);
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
                'Pengajuan lembur sudah tercatat sebelumnya.',
            )
            ->assertJsonPath('data.uuid_pengajuan', $payload['uuid_pengajuan']);

        $this->assertDatabaseCount('pengajuan_lembur', 1);
    }

    public function test_uuid_owned_by_another_employee_is_rejected(): void
    {
        $otherUser = User::factory()->create([
            'nama' => 'Siti Aminah',
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $otherEmployee = $this->employeeFor($otherUser);

        $this->existingLembur(
            '2026-12-01',
            '18:00',
            '19:00',
            $otherEmployee,
            '1f1e7e6a-3b5a-4f8c-9a4d-1c2b3a4d5e6f',
        );

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload([
                'uuid_pengajuan' => '1f1e7e6a-3b5a-4f8c-9a4d-1c2b3a4d5e6f',
            ]))
            ->assertStatus(409)
            ->assertJsonPath('code', 'UUID_CONFLICT');

        $this->assertDatabaseCount('pengajuan_lembur', 1);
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

        $this->assertDatabaseCount('pengajuan_lembur', 0);
    }

    public function test_guest_cannot_submit_lembur(): void
    {
        $this->postJson(self::ENDPOINT, $this->payload())
            ->assertUnauthorized();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'uuid_pengajuan' => Str::uuid()->toString(),
            'tanggal_lembur' => '2026-11-11',
            'jam_mulai' => '18:00',
            'jam_selesai' => '20:00',
            'alasan_lembur' => 'Menyelesaikan laporan.',
        ], $overrides);
    }

    private function time(string $value): string
    {
        return CarbonImmutable::parse($value)->format('H:i');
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

    private function existingLembur(
        string $date,
        string $startTime,
        string $endTime,
        ?Karyawan $employee = null,
        ?string $uuid = null,
    ): PengajuanLembur {
        return PengajuanLembur::create([
            'uuid_pengajuan' => $uuid ?? Str::uuid()->toString(),
            'karyawan_id' => ($employee ?? $this->employee)->id,
            'tanggal_lembur' => $date,
            'jam_mulai' => $startTime,
            'jam_selesai' => $endTime,
            'alasan_lembur' => 'Lembur yang sudah ada.',
            'status' => 'Pending',
        ]);
    }
}
