<?php

namespace Tests\Feature\Admin\Pengajuan;

use App\Livewire\Admin\Pengajuan\Index;
use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class SubmissionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]));
    }

    public function test_list_shows_submissions_from_all_database_tables(): void
    {
        $employee = $this->employee('Budi Santoso');

        $this->cuti($employee, '2026-11-01');
        $this->izin($employee, '2026-11-02', 'Disetujui');
        $this->lembur($employee, '2026-11-03', 'Ditolak');
        $this->reimbursement($employee, '2026-11-04');

        Livewire::test(Index::class)
            ->call('setStatus', 'semua')
            ->assertSee('Cuti')
            ->assertSee('Izin')
            ->assertSee('Lembur')
            ->assertSee('Reimbursement')
            ->assertViewHas('pendingCount', 2);
    }

    public function test_status_and_type_filters_use_database_values(): void
    {
        $cutiEmployee = $this->employee('Karyawan Cuti');
        $izinEmployee = $this->employee('Karyawan Izin');

        $this->cuti($cutiEmployee, '2026-11-01');
        $this->izin($izinEmployee, '2026-11-02', 'Disetujui');

        Livewire::test(Index::class)
            ->assertSee('Karyawan Cuti')
            ->assertDontSee('Karyawan Izin')
            ->call('setStatus', 'disetujui')
            ->assertSee('Karyawan Izin')
            ->assertDontSee('Karyawan Cuti')
            ->call('setStatus', 'semua')
            ->set('jenis', 'cuti')
            ->assertSee('Karyawan Cuti')
            ->assertDontSee('Karyawan Izin');
    }

    public function test_search_matches_employee_name_and_employee_code(): void
    {
        $budi = $this->employee('Budi Santoso');
        $siti = $this->employee('Siti Aminah');

        $this->cuti($budi, '2026-11-01');
        $this->cuti($siti, '2026-11-02');

        Livewire::test(Index::class)
            ->set('search', 'Budi')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah')
            ->set('search', $siti->employee_code)
            ->assertSee('Siti Aminah')
            ->assertDontSee('Budi Santoso');
    }

    public function test_date_range_filter_uses_submission_created_at(): void
    {
        $first = $this->employee('Pengajuan Awal');
        $middle = $this->employee('Pengajuan Tengah');
        $last = $this->employee('Pengajuan Akhir');

        $this->cuti($first, '2026-11-01');
        $this->cuti($middle, '2026-11-10');
        $this->cuti($last, '2026-11-11');

        Livewire::test(Index::class)
            ->call('setStatus', 'semua')
            ->call('setDateRange', '2026-11-01', '2026-11-10')
            ->assertSee('Pengajuan Awal')
            ->assertSee('Pengajuan Tengah')
            ->assertDontSee('Pengajuan Akhir')
            ->assertSet('startDate', '2026-11-01')
            ->assertSet('endDate', '2026-11-10');
    }

    public function test_reversed_date_range_is_normalized(): void
    {
        Livewire::test(Index::class)
            ->call('setDateRange', '2026-11-10', '2026-11-01')
            ->assertSet('startDate', '2026-11-01')
            ->assertSet('endDate', '2026-11-10');
    }

    public function test_detail_page_uses_real_submission_data(): void
    {
        $employee = $this->employee('Budi Santoso');

        $cuti = $this->cuti($employee, '2026-11-01');

        $this->get(route('admin.pengajuan.cuti.show', $cuti))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Cuti tahunan')
            ->assertSee('Menghadiri acara keluarga.')
            ->assertSee('mode baca');
    }

    public function test_detail_page_rejects_submission_from_another_type(): void
    {
        $employee = $this->employee('Budi Santoso');

        $cuti = $this->cuti($employee, '2026-11-01');

        $this->get(route('admin.pengajuan.izin.show', $cuti))
            ->assertNotFound();
    }

    public function test_every_submission_type_has_a_readable_detail_page(): void
    {
        $employee = $this->employee('Budi Santoso');

        $izin = $this->izin($employee, '2026-11-02', 'Pending');
        $lembur = $this->lembur($employee, '2026-11-03', 'Pending');
        $reimbursement = $this->reimbursement($employee, '2026-11-04');

        $this->get(route('admin.pengajuan.izin.show', $izin))
            ->assertOk()
            ->assertSee('Detail Pengajuan Izin')
            ->assertSee('Sakit dan memerlukan istirahat.');

        $this->get(route('admin.pengajuan.lembur.show', $lembur))
            ->assertOk()
            ->assertSee('Detail Pengajuan Lembur')
            ->assertSee('18.00 WIB')
            ->assertSee('2 jam');

        $this->get(route('admin.pengajuan.reimbursement.show', $reimbursement))
            ->assertOk()
            ->assertSee('Detail Pengajuan Reimbursement')
            ->assertSee('Rp55.000')
            ->assertSee('Pembelian perlengkapan kantor.');
    }

    private function employee(string $name): Karyawan
    {
        $user = User::factory()->create([
            'nama' => $name,
            'role' => 'karyawan',
            'is_active' => true,
        ]);

        return Karyawan::create([
            'users_id' => $user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Staff',
            'pas_foto_path' => 'photos/'.$user->id.'.jpg',
            'ktp_path' => 'documents/ktp-'.$user->id.'.jpg',
            'kk_path' => 'documents/kk-'.$user->id.'.jpg',
        ]);
    }

    private function cuti(Karyawan $employee, string $createdAt): PengajuanCuti
    {
        $cuti = PengajuanCuti::create([
            'karyawan_id' => $employee->id,
            'jenis_cuti' => 'Cuti tahunan',
            'tanggal_mulai' => '2026-11-05',
            'tanggal_selesai' => '2026-11-06',
            'keterangan' => 'Menghadiri acara keluarga.',
            'status' => 'Pending',
        ]);

        $this->setCreatedAt($cuti, $createdAt);

        return $cuti;
    }

    private function izin(
        Karyawan $employee,
        string $createdAt,
        string $status
    ): PengajuanIzin {
        $izin = PengajuanIzin::create([
            'karyawan_id' => $employee->id,
            'jenis_izin' => 'Sakit',
            'tanggal_mulai' => '2026-11-05',
            'tanggal_selesai' => '2026-11-05',
            'keterangan' => 'Sakit dan memerlukan istirahat.',
            'status' => $status,
        ]);

        $this->setCreatedAt($izin, $createdAt);

        return $izin;
    }

    private function lembur(
        Karyawan $employee,
        string $createdAt,
        string $status
    ): PengajuanLembur {
        $lembur = PengajuanLembur::create([
            'karyawan_id' => $employee->id,
            'tanggal_lembur' => '2026-11-05',
            'jam_mulai' => '18:00',
            'jam_selesai' => '20:00',
            'alasan_lembur' => 'Menyelesaikan pekerjaan.',
            'status' => $status,
        ]);

        $this->setCreatedAt($lembur, $createdAt);

        return $lembur;
    }

    private function reimbursement(
        Karyawan $employee,
        string $createdAt
    ): PengajuanReimbursement {
        $reimbursement = PengajuanReimbursement::create([
            'karyawan_id' => $employee->id,
            'tanggal_transaksi' => '2026-11-05',
            'keperluan_pengeluaran' => 'Pembelian perlengkapan kantor.',
            'file_lampiran_path' => 'receipts/nota.jpg',
            'nominal' => 55000,
            'status' => 'Pending',
        ]);

        $this->setCreatedAt($reimbursement, $createdAt);

        return $reimbursement;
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
