<?php

namespace Tests\Feature\Owner;

use App\Enums\JenisPengajuan;
use App\Enums\Peruntukan;
use App\Livewire\Owner\Submission\Index;
use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Models\PengajuanIzin;
use App\Models\PengajuanReimbursement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

final class SubmissionApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->user('owner'));
        Notification::fake();
        Storage::fake('public');
        JadwalKerja::create([
            'induk_jadwal_id' => null,
            'nama_jadwal' => 'Jadwal Reguler',
            'jam_masuk' => '08:00',
            'jam_pulang' => '16:00',
            'toleransi_terlambat' => 0,
            'is_default' => true,
            'is_active' => true,
            'peruntukan' => Peruntukan::Karyawan,
            'berlaku_mulai' => null,
            'hari_kerja' => JadwalKerja::HARI_KERJA_DEFAULT,
        ]);
    }

    public function test_owner_can_approve_admin_reimbursement_and_store_transfer_proof(): void
    {
        $employee = $this->employee('Admin Pengaju', 'admin');
        $submission = PengajuanReimbursement::create([
            'karyawan_id' => $employee->id,
            'tanggal_transaksi' => '2026-11-20',
            'keperluan_pengeluaran' => 'Pembelian perlengkapan kerja',
            'file_lampiran_path' => 'receipts/receipt.jpg',
            'nominal' => 125000,
            'status' => 'Pending',
        ]);

        Livewire::test(Index::class, ['type' => JenisPengajuan::Reimbursement->value])
            ->call('openRequest', 'RB-'.str_pad((string) $submission->id, 3, '0', STR_PAD_LEFT))
            ->call('openApproveModal')
            ->set('transferProof', UploadedFile::fake()->image('bukti-transfer.jpg'))
            ->set('approvalNote', 'Sudah ditransfer')
            ->call('submitDecision')
            ->assertHasNoErrors()
            ->assertSet('notice', 'Pengajuan berhasil disetujui.');

        $submission->refresh();

        $this->assertSame('Disetujui', $submission->status);
        $this->assertNotNull($submission->diproses_pada);
        $this->assertSame('Sudah ditransfer', $submission->catatan_admin);
        $this->assertNotNull($submission->bukti_transfer_path);
        Storage::disk('public')->assertExists($submission->bukti_transfer_path);
    }

    public function test_owner_can_reject_admin_submission_with_a_reason(): void
    {
        $employee = $this->employee('Admin Pengaju', 'admin');
        $submission = PengajuanIzin::create([
            'karyawan_id' => $employee->id,
            'jenis_izin' => 'Keperluan keluarga',
            'tanggal_mulai' => '2026-11-26',
            'tanggal_selesai' => '2026-11-26',
            'keterangan' => 'Perlu izin satu hari.',
            'status' => 'Pending',
        ]);

        Livewire::test(Index::class, ['type' => JenisPengajuan::Izin->value])
            ->call('openRequest', 'IZ-'.str_pad((string) $submission->id, 3, '0', STR_PAD_LEFT))
            ->call('openRejectModal')
            ->set('rejectionReason', 'Jadwal kerja belum memungkinkan.')
            ->call('submitDecision')
            ->assertHasNoErrors()
            ->assertSet('notice', 'Pengajuan berhasil ditolak.');

        $this->assertDatabaseHas('pengajuan_izin', [
            'id' => $submission->id,
            'status' => 'Ditolak',
            'alasan_penolakan' => 'Jadwal kerja belum memungkinkan.',
        ]);
        $this->assertNotNull($submission->fresh()->diproses_pada);
    }

    public function test_owner_can_approve_submission_from_regular_employee(): void
    {
        $employee = $this->employee('Karyawan Pengaju', 'karyawan');
        $submission = PengajuanIzin::create([
            'karyawan_id' => $employee->id,
            'jenis_izin' => 'Keperluan keluarga',
            'tanggal_mulai' => '2026-11-26',
            'tanggal_selesai' => '2026-11-26',
            'keterangan' => 'Perlu izin satu hari.',
            'status' => 'Pending',
        ]);

        Livewire::test(Index::class, ['type' => JenisPengajuan::Izin->value])
            ->call('openRequest', 'IZ-'.str_pad((string) $submission->id, 3, '0', STR_PAD_LEFT))
            ->call('openApproveModal')
            ->call('submitDecision')
            ->assertHasNoErrors()
            ->assertSet('notice', 'Pengajuan berhasil disetujui.');

        $this->assertDatabaseHas('pengajuan_izin', [
            'id' => $submission->id,
            'status' => 'Disetujui',
        ]);
        $this->assertNotNull($submission->fresh()->diproses_pada);
    }

    private function employee(string $name, string $role): Karyawan
    {
        $user = $this->user($role, ['nama' => $name]);

        return Karyawan::create([
            'users_id' => $user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Administrator',
            'pas_foto_path' => 'photos/pasfoto.jpg',
            'ktp_path' => 'photos/ktp.jpg',
            'kk_path' => 'photos/kk.jpg',
        ]);
    }

    private function user(string $role, array $attributes = []): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_active' => true,
            ...$attributes,
        ]);
    }
}
