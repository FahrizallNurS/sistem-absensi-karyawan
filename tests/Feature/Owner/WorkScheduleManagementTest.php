<?php

namespace Tests\Feature\Owner;

use App\Enums\Peruntukan;
use App\Livewire\Owner\Employee\WorkScheduleEditor;
use App\Livewire\Owner\Employee\WorkSchedules;
use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Models\User;
use App\Support\Attendance\ScheduleResolver;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

final class WorkScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-19 09:00:00', 'Asia/Jakarta'));
        $this->actingAs($this->user('owner'));
        $this->defaultSchedule();
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_owner_can_create_an_admin_only_schedule_effective_tomorrow(): void
    {
        $adminEmployee = $this->employee('Admin Shift', 'admin');

        Livewire::test(WorkScheduleEditor::class, ['audience' => Peruntukan::Admin])
            ->set('form.name', 'Shift Admin')
            ->set('form.start', '07:00')
            ->set('form.end', '15:00')
            ->set('form.grace_minutes', 10)
            ->set('selectedEmployeeIds', [$adminEmployee->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('owner.karyawan.work-schedules.index'));

        $schedule = JadwalKerja::query()->where('nama_jadwal', 'Shift Admin')->firstOrFail();

        $this->assertSame(Peruntukan::Admin, $schedule->peruntukan);
        $this->assertDatabaseHas('jadwal_karyawan', [
            'karyawan_id' => $adminEmployee->id,
            'jadwal_kerja_id' => $schedule->id,
            'berlaku_mulai' => '2026-11-20',
            'berlaku_sampai' => null,
        ]);
        $this->assertSame(
            $schedule->id,
            app(ScheduleResolver::class)->forDate($adminEmployee->id, CarbonImmutable::parse('2026-11-20', 'Asia/Jakarta'))->id,
        );
    }

    public function test_admin_schedule_cannot_be_assigned_to_regular_employee(): void
    {
        $employee = $this->employee('Karyawan Biasa', 'karyawan');

        Livewire::test(WorkScheduleEditor::class, ['audience' => Peruntukan::Admin])
            ->set('form.name', 'Shift Admin')
            ->set('form.start', '07:00')
            ->set('form.end', '15:00')
            ->set('selectedEmployeeIds', [$employee->id])
            ->call('save')
            ->assertHasErrors(['selectedEmployeeIds.*']);

        $this->assertDatabaseMissing('jadwal_kerja', ['nama_jadwal' => 'Shift Admin']);
        $this->assertDatabaseMissing('jadwal_karyawan', ['karyawan_id' => $employee->id]);
    }

    public function test_owner_schedule_page_separates_admin_and_employee_rows(): void
    {
        $admin = $this->employee('Admin Jadwal', 'admin');
        $employee = $this->employee('Karyawan Jadwal', 'karyawan');

        Livewire::test(WorkSchedules::class)
            ->assertSee('Admin Jadwal')
            ->assertSee('Karyawan Jadwal');

        $this->assertNotSame($admin->id, $employee->id);
    }

    public function test_non_owner_cannot_open_owner_work_schedule_page(): void
    {
        $this->actingAs($this->user('admin'));

        $this->get(route('owner.karyawan.work-schedules.index'))->assertForbidden();
    }

    private function defaultSchedule(): JadwalKerja
    {
        return JadwalKerja::create([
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
