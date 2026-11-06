<?php

namespace Tests\Feature\Api\Submission;

use App\Models\Karyawan;
use App\Models\PengajuanReimbursement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class StoreReimbursementSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/v1/mobile/pengajuan/reimbursement';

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

    public function test_employee_can_submit_reimbursement(): void
    {
        $payload = $this->payload();
        $attachment = $this->attachment('bukti-transaksi.pdf');

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, array_merge($payload, [
                'lampiran' => $attachment,
            ]))
            ->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath(
                'message',
                'Pengajuan reimbursement berhasil dikirim.',
            )
            ->assertJsonPath('data.jenis', 'reimbursement')
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.status_label', 'Menunggu')
            ->assertJsonPath('data.uuid_pengajuan', $payload['uuid_pengajuan'])
            ->assertJsonMissingPath('data.file_lampiran_path');

        $submission = PengajuanReimbursement::query()->firstOrFail();

        $this->assertSame($this->employee->id, $submission->karyawan_id);
        $this->assertSame(
            '2026-11-09',
            $submission->tanggal_transaksi->toDateString(),
        );
        $this->assertSame(
            'Transport kunjungan client.',
            $submission->keperluan_pengeluaran,
        );
        $this->assertSame('125000.50', $submission->nominal);
        $this->assertSame('Pending', $submission->status);
        $this->assertNull($submission->bukti_transfer_path);
        $this->assertNull($submission->alasan_penolakan);
        $this->assertStringStartsWith(
            'pengajuan/reimbursement/',
            $submission->file_lampiran_path,
        );
        Storage::disk('local')->assertExists($submission->file_lampiran_path);
    }

    public function test_attachment_is_required(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('lampiran');

        $this->assertDatabaseCount('pengajuan_reimbursement', 0);
    }

    public function test_nominal_must_be_greater_than_zero(): void
    {
        foreach (['0', '-1000'] as $nominal) {
            $this->withToken($this->token)
                ->postJson(self::ENDPOINT, array_merge($this->payload([
                    'nominal' => $nominal,
                ]), [
                    'lampiran' => $this->attachment(),
                ]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('nominal');
        }

        $this->assertDatabaseCount('pengajuan_reimbursement', 0);
    }

    public function test_nominal_above_limit_is_rejected(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, array_merge($this->payload([
                'nominal' => 50000001,
            ]), [
                'lampiran' => $this->attachment(),
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nominal');

        $this->assertDatabaseCount('pengajuan_reimbursement', 0);
    }

    public function test_transaction_date_in_the_future_is_rejected(): void
    {
        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, array_merge($this->payload([
                'tanggal_transaksi' => '2026-11-11',
            ]), [
                'lampiran' => $this->attachment(),
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal_transaksi');

        $this->assertDatabaseCount('pengajuan_reimbursement', 0);
    }

    public function test_duplicate_uuid_returns_existing_submission_without_storing_retry_file(): void
    {
        $payload = $this->payload();

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, array_merge($payload, [
                'lampiran' => $this->attachment('bukti-pertama.pdf'),
            ]))
            ->assertCreated();

        $submission = PengajuanReimbursement::query()->firstOrFail();
        $storedPath = $submission->file_lampiran_path;

        $this->withToken($this->token)
            ->postJson(self::ENDPOINT, array_merge($payload, [
                'lampiran' => $this->attachment('bukti-kedua.pdf'),
            ]))
            ->assertOk()
            ->assertJsonPath(
                'message',
                'Pengajuan reimbursement sudah tercatat sebelumnya.',
            )
            ->assertJsonPath('data.uuid_pengajuan', $payload['uuid_pengajuan']);

        $files = Storage::disk('local')->allFiles('pengajuan/reimbursement');

        $this->assertDatabaseCount('pengajuan_reimbursement', 1);
        $this->assertCount(1, $files);
        $this->assertSame($storedPath, $files[0]);
    }

    public function test_database_failure_deletes_stored_attachment(): void
    {
        Event::listen(
            'eloquent.creating: '.PengajuanReimbursement::class,
            function (): void {
                throw new RuntimeException('Simulated database failure.');
            },
        );

        $this->withoutExceptionHandling();

        try {
            $this->withToken($this->token)
                ->postJson(self::ENDPOINT, array_merge($this->payload(), [
                    'lampiran' => $this->attachment(),
                ]));

            $this->fail('Simulasi kegagalan database tidak terjadi.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated database failure.',
                $exception->getMessage(),
            );
        }

        $this->assertDatabaseCount('pengajuan_reimbursement', 0);
        $this->assertSame(
            [],
            Storage::disk('local')->allFiles('pengajuan/reimbursement'),
        );
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'uuid_pengajuan' => Str::uuid()->toString(),
            'tanggal_transaksi' => '2026-11-09',
            'keperluan_pengeluaran' => 'Transport kunjungan client.',
            'nominal' => '125000.50',
        ], $overrides);
    }

    private function attachment(string $name = 'bukti-transaksi.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, 100, 'application/pdf');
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
}
