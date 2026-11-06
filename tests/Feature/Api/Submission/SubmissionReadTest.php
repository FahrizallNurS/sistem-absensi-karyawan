<?php

namespace Tests\Feature\Api\Submission;

use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class SubmissionReadTest extends TestCase
{
    use RefreshDatabase;

    private Karyawan $employeeA;

    private string $tokenA;

    private Karyawan $employeeB;

    private string $tokenB;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-10 10:00:00', 'Asia/Jakarta')
        );

        Storage::fake('local');

        [$this->employeeA, $this->tokenA] = $this->actor('Karyawan A');

        [$this->employeeB, $this->tokenB] = $this->actor('Karyawan B');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_options_return_mobile_submission_configuration(): void
    {
        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan/options')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath(
                'data.jenis_izin',
                config('submission.jenis_izin'),
            )
            ->assertJsonPath(
                'data.batas.attachment_max_kb',
                config('submission.attachment_max_kb'),
            )
            ->assertJsonPath(
                'data.batas.attachment_mimes',
                config('submission.attachment_mimes'),
            )
            ->assertJsonPath(
                'data.batas.izin_back_days',
                config('submission.izin_back_days'),
            )
            ->assertJsonPath(
                'data.batas.lembur_back_days',
                config('submission.lembur_back_days'),
            )
            ->assertJsonPath(
                'data.batas.lembur_max_minutes',
                config('submission.lembur_max_minutes'),
            )
            ->assertJsonPath(
                'data.batas.reimbursement_max_amount',
                config('submission.reimbursement_max_amount'),
            )
            ->assertJsonPath(
                'data.batas.text_max_length',
                config('submission.text_max_length'),
            )
            ->assertJsonPath(
                'data.batas.jenis_cuti_max_length',
                config('submission.jenis_cuti_max_length'),
            )
            ->assertJsonMissingPath('data.jenis_cuti')
            ->assertJsonCount(8, 'data.batas');
    }

    public function test_list_only_contains_submissions_owned_by_the_user(): void
    {
        $own = $this->cuti($this->employeeA);
        $this->cuti($this->employeeB);

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan?per_page=50')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $own->id)
            ->assertJsonPath('data.0.jenis', 'cuti')
            ->assertJsonPath('data.0.jenis_label', 'Cuti')
            ->assertJsonPath('data.0.status', 'menunggu')
            ->assertJsonPath('data.0.status_label', 'Menunggu')
            ->assertJsonMissingPath('data.0.name')
            ->assertJsonMissingPath('data.0.position')
            ->assertJsonMissingPath('data.0.employee_code');
    }

    public function test_list_can_filter_by_type_and_status(): void
    {
        $this->cuti($this->employeeA);
        $izin = $this->izin($this->employeeA, [
            'status' => 'Disetujui',
        ]);

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan?jenis=izin')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $izin->id)
            ->assertJsonPath('data.0.jenis', 'izin');

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan?status=disetujui')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $izin->id)
            ->assertJsonPath('data.0.status', 'disetujui')
            ->assertJsonPath('data.0.status_label', 'Disetujui');

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan?jenis=cuti&status=disetujui')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_list_is_paginated_and_caps_per_page_at_fifty(): void
    {
        $first = $this->cuti($this->employeeA);
        $second = $this->cuti($this->employeeA);
        $third = $this->cuti($this->employeeA);

        $this->setCreatedAt($first, '2026-11-07');
        $this->setCreatedAt($second, '2026-11-08');
        $this->setCreatedAt($third, '2026-11-09');

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.id', $third->id)
            ->assertJsonPath('data.1.id', $second->id);

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('data.0.id', $first->id);

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan?per_page=100')
            ->assertOk()
            ->assertJsonPath(
                'meta.per_page',
                (int) config('submission.per_page_max'),
            );
    }

    public function test_employee_cannot_view_another_employees_detail_or_attachments(): void
    {
        $otherIzin = $this->izin($this->employeeB, [
            'file_lampiran_path' => 'pengajuan/izin/private.pdf',
        ]);

        $otherReimbursement = $this->reimbursement($this->employeeB, [
            'bukti_transfer_path' => 'pengajuan/reimbursement/private-transfer.pdf',
        ]);

        Storage::disk('local')->put(
            'pengajuan/izin/private.pdf',
            'private izin',
        );
        Storage::disk('local')->put(
            'pengajuan/reimbursement/private-transfer.pdf',
            'private transfer',
        );

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan/izin/'.$otherIzin->id)
            ->assertNotFound()
            ->assertJsonPath('code', 'SUBMISSION_NOT_FOUND');

        $this->withToken($this->tokenA)
            ->getJson(
                '/api/v1/mobile/pengajuan/izin/'
                .$otherIzin->id
                .'/lampiran',
            )
            ->assertNotFound()
            ->assertJsonPath('code', 'SUBMISSION_NOT_FOUND');

        $this->withToken($this->tokenA)
            ->getJson(
                '/api/v1/mobile/pengajuan/reimbursement/'
                .$otherReimbursement->id
                .'/lampiran',
            )
            ->assertNotFound()
            ->assertJsonPath('code', 'SUBMISSION_NOT_FOUND');

        $this->withToken($this->tokenA)
            ->getJson(
                '/api/v1/mobile/pengajuan/reimbursement/'
                .$otherReimbursement->id
                .'/bukti-transfer',
            )
            ->assertNotFound()
            ->assertJsonPath('code', 'SUBMISSION_NOT_FOUND');
    }

    public function test_detail_is_available_for_every_submission_type(): void
    {
        $cuti = $this->cuti($this->employeeA);
        $izin = $this->izin($this->employeeA, [
            'file_lampiran_path' => 'pengajuan/izin/surat-sakit.pdf',
        ]);
        $lembur = $this->lembur($this->employeeA);
        $reimbursement = $this->reimbursement($this->employeeA, [
            'file_lampiran_path' => 'pengajuan/reimbursement/nota.pdf',
            'bukti_transfer_path' => 'pengajuan/reimbursement/transfer.pdf',
        ]);

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan/cuti/'.$cuti->id)
            ->assertOk()
            ->assertJsonPath('data.jenis', 'cuti')
            ->assertJsonPath('data.jenis_label', 'Cuti')
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.status_label', 'Menunggu')
            ->assertJsonPath('data.rejection_reason', null)
            ->assertJsonPath('data.detail.purpose', 'Cuti tahunan')
            ->assertJsonPath('data.detail.start_date', '2026-11-11')
            ->assertJsonPath('data.detail.end_date', '2026-11-12')
            ->assertJsonPath('data.detail.reason', 'Keperluan keluarga.');

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan/izin/'.$izin->id)
            ->assertOk()
            ->assertJsonPath('data.jenis', 'izin')
            ->assertJsonPath('data.jenis_label', 'Izin')
            ->assertJsonPath('data.detail.attachment.name', 'surat-sakit.pdf')
            ->assertJsonPath(
                'data.detail.attachment.url',
                route('api.mobile.pengajuan.lampiran', [
                    'jenis' => 'izin',
                    'id' => $izin->id,
                ]),
            )
            ->assertJsonMissingPath('data.detail.attachment.path');

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan/lembur/'.$lembur->id)
            ->assertOk()
            ->assertJsonPath('data.jenis', 'lembur')
            ->assertJsonPath('data.jenis_label', 'Lembur')
            ->assertJsonPath('data.detail.start_time', '18:00')
            ->assertJsonPath('data.detail.end_time', '20:00')
            ->assertJsonPath('data.detail.duration_minutes', 120)
            ->assertJsonPath('data.detail.reason', 'Menyelesaikan laporan.');

        $this->withToken($this->tokenA)
            ->getJson(
                '/api/v1/mobile/pengajuan/reimbursement/'.$reimbursement->id,
            )
            ->assertOk()
            ->assertJsonPath('data.jenis', 'reimbursement')
            ->assertJsonPath('data.jenis_label', 'Reimbursement')
            ->assertJsonPath('data.detail.purpose', 'Pembelian ATK.')
            ->assertJsonPath('data.detail.amount', 55000)
            ->assertJsonPath('data.detail.receipt.name', 'nota.pdf')
            ->assertJsonPath(
                'data.detail.transfer_proof.name',
                'transfer.pdf',
            )
            ->assertJsonMissingPath('data.detail.receipt.path')
            ->assertJsonMissingPath('data.detail.transfer_proof.path')
            ->assertDontSee('"path":', false);
    }

    public function test_same_id_in_two_tables_is_not_mixed(): void
    {
        $cuti = $this->cuti($this->employeeA, [], 98765);
        $izin = $this->izin($this->employeeA, [], 98765);

        $this->assertSame($cuti->id, $izin->id);

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan/cuti/'.$cuti->id)
            ->assertOk()
            ->assertJsonPath('data.jenis', 'cuti')
            ->assertJsonPath('data.detail.purpose', 'Cuti tahunan');

        $this->withToken($this->tokenA)
            ->getJson('/api/v1/mobile/pengajuan/izin/'.$izin->id)
            ->assertOk()
            ->assertJsonPath('data.jenis', 'izin')
            ->assertJsonPath('data.detail.purpose', 'Sakit');
    }

    public function test_owner_can_stream_izin_and_reimbursement_attachments(): void
    {
        $izin = $this->izin($this->employeeA, [
            'file_lampiran_path' => 'pengajuan/izin/surat.pdf',
        ]);
        $reimbursement = $this->reimbursement($this->employeeA, [
            'file_lampiran_path' => 'pengajuan/reimbursement/nota.pdf',
            'bukti_transfer_path' => 'pengajuan/reimbursement/transfer.pdf',
        ]);

        Storage::disk('local')->put('pengajuan/izin/surat.pdf', 'izin content');
        Storage::disk('local')->put(
            'pengajuan/reimbursement/nota.pdf',
            'receipt content',
        );
        Storage::disk('local')->put(
            'pengajuan/reimbursement/transfer.pdf',
            'transfer content',
        );

        $izinResponse = $this->withToken($this->tokenA)
            ->get('/api/v1/mobile/pengajuan/izin/'.$izin->id.'/lampiran');

        $izinResponse->assertOk();
        $this->assertSame('izin content', $izinResponse->streamedContent());

        $receiptResponse = $this->withToken($this->tokenA)
            ->get(
                '/api/v1/mobile/pengajuan/reimbursement/'
                .$reimbursement->id
                .'/lampiran',
            );

        $receiptResponse->assertOk();
        $this->assertSame(
            'receipt content',
            $receiptResponse->streamedContent(),
        );

        $transferResponse = $this->withToken($this->tokenA)
            ->get(
                '/api/v1/mobile/pengajuan/reimbursement/'
                .$reimbursement->id
                .'/bukti-transfer',
            );

        $transferResponse->assertOk();
        $this->assertSame(
            'transfer content',
            $transferResponse->streamedContent(),
        );
    }

    public function test_transfer_proof_is_not_available_when_empty(): void
    {
        $reimbursement = $this->reimbursement($this->employeeA, [
            'bukti_transfer_path' => null,
        ]);

        $this->withToken($this->tokenA)
            ->get(
                '/api/v1/mobile/pengajuan/reimbursement/'
                .$reimbursement->id
                .'/bukti-transfer',
            )
            ->assertNotFound()
            ->assertJsonPath('code', 'SUBMISSION_NOT_FOUND');
    }

    /**
     * @return array{Karyawan, string}
     */
    private function actor(string $name): array
    {
        $user = User::factory()->create([
            'nama' => $name,
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        $employee = Karyawan::create([
            'users_id' => $user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Staff',
            'pas_foto_path' => 'photos/'.$user->id.'.jpg',
            'ktp_path' => 'documents/ktp-'.$user->id.'.jpg',
            'kk_path' => 'documents/kk-'.$user->id.'.jpg',
        ]);

        $token = $user->createToken('Android Test', ['mobile:access'])
            ->plainTextToken;

        return [$employee, $token];
    }

    private function cuti(
        Karyawan $employee,
        array $overrides = [],
        ?int $id = null,
    ): PengajuanCuti {
        return $this->createSubmission(
            PengajuanCuti::class,
            array_merge([
                'uuid_pengajuan' => Str::uuid()->toString(),
                'karyawan_id' => $employee->id,
                'jenis_cuti' => 'Cuti tahunan',
                'tanggal_mulai' => '2026-11-11',
                'tanggal_selesai' => '2026-11-12',
                'keterangan' => 'Keperluan keluarga.',
                'status' => 'Pending',
            ], $overrides),
            $id,
        );
    }

    private function izin(
        Karyawan $employee,
        array $overrides = [],
        ?int $id = null,
    ): PengajuanIzin {
        return $this->createSubmission(
            PengajuanIzin::class,
            array_merge([
                'uuid_pengajuan' => Str::uuid()->toString(),
                'karyawan_id' => $employee->id,
                'jenis_izin' => 'Sakit',
                'tanggal_mulai' => '2026-11-10',
                'tanggal_selesai' => '2026-11-10',
                'keterangan' => 'Sakit dan memerlukan istirahat.',
                'file_lampiran_path' => null,
                'status' => 'Pending',
            ], $overrides),
            $id,
        );
    }

    private function lembur(
        Karyawan $employee,
        array $overrides = [],
    ): PengajuanLembur {
        return PengajuanLembur::create(array_merge([
            'uuid_pengajuan' => Str::uuid()->toString(),
            'karyawan_id' => $employee->id,
            'tanggal_lembur' => '2026-11-10',
            'jam_mulai' => '18:00',
            'jam_selesai' => '20:00',
            'alasan_lembur' => 'Menyelesaikan laporan.',
            'status' => 'Pending',
        ], $overrides));
    }

    private function reimbursement(
        Karyawan $employee,
        array $overrides = [],
    ): PengajuanReimbursement {
        return PengajuanReimbursement::create(array_merge([
            'uuid_pengajuan' => Str::uuid()->toString(),
            'karyawan_id' => $employee->id,
            'tanggal_transaksi' => '2026-11-09',
            'keperluan_pengeluaran' => 'Pembelian ATK.',
            'file_lampiran_path' => 'pengajuan/reimbursement/nota.pdf',
            'nominal' => 55000,
            'status' => 'Pending',
            'bukti_transfer_path' => null,
        ], $overrides));
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function createSubmission(
        string $modelClass,
        array $attributes,
        ?int $id = null,
    ): Model {
        if ($id !== null) {
            $attributes['id'] = $id;

            return $modelClass::forceCreate($attributes);
        }

        return $modelClass::create($attributes);
    }

    private function setCreatedAt(Model $model, string $date): void
    {
        $timestamp = CarbonImmutable::parse($date, config('app.timezone'));

        $model->forceFill([
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])->saveQuietly();
    }
}
