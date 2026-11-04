<?php

namespace Tests\Feature\Admin\Karyawan;

use App\Actions\Schedules\SaveWorkSchedule;
use App\Livewire\Admin\Karyawan\WorkScheduleEditor;
use App\Livewire\Admin\Karyawan\WorkSchedules;
use App\Models\JadwalKaryawan;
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

    private JadwalKerja $defaultSchedule;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow(
            CarbonImmutable::parse('2026-11-04 09:00:00', 'Asia/Jakarta')
        );

        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]));

        $this->defaultSchedule = JadwalKerja::create([
            'induk_jadwal_id' => null,
            'nama_jadwal' => 'Jadwal Reguler',
            'jam_masuk' => '08:00',
            'jam_pulang' => '16:00',
            'toleransi_terlambat' => 10,
            'is_default' => true,
            'is_active' => true,
            'berlaku_mulai' => null,
        ]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    public function test_admin_can_create_schedule_with_employee_assignment_for_tomorrow(): void
    {
        $employee = $this->employee('Budi Santoso');

        Livewire::test(WorkScheduleEditor::class)
            ->set('form.name', 'Shift Pagi')
            ->set('form.start', '07:00')
            ->set('form.end', '15:00')
            ->set('form.grace_minutes', 15)
            ->set('selectedEmployeeIds', [$employee->id])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.karyawan.work-schedules.index'));

        $schedule = JadwalKerja::query()
            ->where('nama_jadwal', 'Shift Pagi')
            ->firstOrFail();

        $this->assertFalse($schedule->is_default);
        $this->assertNull($schedule->induk_jadwal_id);
        $this->assertDatabaseHas('jadwal_karyawan', [
            'karyawan_id' => $employee->id,
            'jadwal_kerja_id' => $schedule->id,
            'berlaku_mulai' => $this->tomorrow(),
            'berlaku_sampai' => null,
        ]);

        $resolver = app(ScheduleResolver::class);
        $this->assertSame($schedule->id, $resolver->forDate($employee->id, $this->tomorrowCarbon())->id);
        $this->assertSame($this->defaultSchedule->id, $resolver->forDate($employee->id, $this->todayCarbon())->id);
    }

    public function test_create_requires_at_least_one_employee(): void
    {
        Livewire::test(WorkScheduleEditor::class)
            ->set('form.name', 'Shift Pagi')
            ->set('form.start', '07:00')
            ->set('form.end', '15:00')
            ->call('save')
            ->assertHasErrors(['selectedEmployeeIds' => 'required']);

        $this->assertDatabaseMissing('jadwal_kerja', [
            'nama_jadwal' => 'Shift Pagi',
        ]);
    }

    public function test_schedule_name_and_return_time_are_validated(): void
    {
        $employee = $this->employee();

        Livewire::test(WorkScheduleEditor::class)
            ->set('form.name', 'Jadwal Reguler')
            ->set('form.start', '15:00')
            ->set('form.end', '08:00')
            ->set('selectedEmployeeIds', [$employee->id])
            ->call('save')
            ->assertHasErrors(['form.name', 'form.end']);

        $this->assertDatabaseCount('jadwal_kerja', 1);
    }

    public function test_editing_hours_creates_a_new_version_for_tomorrow(): void
    {
        $employee = $this->employee();
        $schedule = $this->customSchedule('Shift Pagi', [$employee->id]);
        $this->assign($employee, $schedule, $this->today());

        Livewire::test(WorkScheduleEditor::class, ['schedule' => $schedule->id])
            ->assertSet('form.name', 'Shift Pagi')
            ->set('form.start', '06:30')
            ->set('form.end', '14:30')
            ->set('form.grace_minutes', 5)
            ->call('save')
            ->assertHasNoErrors();

        $versions = JadwalKerja::query()
            ->where('id', $schedule->id)
            ->orWhere('induk_jadwal_id', $schedule->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $versions);

        $newVersion = $versions->firstWhere('induk_jadwal_id', $schedule->id);

        $this->assertNotNull($newVersion);
        $this->assertSame($this->tomorrow(), $newVersion->berlaku_mulai->toDateString());
        $this->assertSame('06:30:00', $newVersion->jam_masuk);
        $this->assertSame(5, $newVersion->toleransi_terlambat);

        $resolver = app(ScheduleResolver::class);
        $this->assertSame($schedule->id, $resolver->forDate($employee->id, $this->todayCarbon())->id);
        $this->assertSame($newVersion->id, $resolver->forDate($employee->id, $this->tomorrowCarbon())->id);
    }

    public function test_editing_twice_updates_the_same_pending_version(): void
    {
        $employee = $this->employee();
        $schedule = $this->customSchedule('Shift Pagi', [$employee->id]);

        Livewire::test(WorkScheduleEditor::class, ['schedule' => $schedule->id])
            ->set('form.start', '06:30')
            ->set('form.end', '14:30')
            ->call('save')
            ->assertHasNoErrors();

        $pending = JadwalKerja::query()
            ->where('induk_jadwal_id', $schedule->id)
            ->firstOrFail();

        Livewire::test(WorkScheduleEditor::class, ['schedule' => $schedule->id])
            ->assertSet('form.start', '06:30')
            ->set('form.start', '06:45')
            ->call('save')
            ->assertHasNoErrors();

        $versions = JadwalKerja::query()
            ->where('id', $schedule->id)
            ->orWhere('induk_jadwal_id', $schedule->id)
            ->get();

        $this->assertCount(2, $versions);
        $this->assertSame($pending->id, $versions->firstWhere('induk_jadwal_id', $schedule->id)->id);
        $this->assertSame('06:45:00', $pending->refresh()->jam_masuk);
    }

    public function test_reverting_pending_hours_removes_the_pending_version(): void
    {
        $employee = $this->employee();
        $schedule = $this->customSchedule('Shift Pagi', [$employee->id]);

        Livewire::test(WorkScheduleEditor::class, ['schedule' => $schedule->id])
            ->set('form.start', '06:30')
            ->set('form.end', '14:30')
            ->call('save')
            ->assertHasNoErrors();

        Livewire::test(WorkScheduleEditor::class, ['schedule' => $schedule->id])
            ->set('form.start', '07:00')
            ->set('form.end', '15:00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('jadwal_kerja', [
            'induk_jadwal_id' => $schedule->id,
        ]);
    }

    public function test_editing_assignment_only_does_not_create_a_new_version(): void
    {
        $employee = $this->employee();
        $schedule = $this->customSchedule('Shift Pagi', [$employee->id]);

        Livewire::test(WorkScheduleEditor::class, ['schedule' => $schedule->id])
            ->set('selectedEmployeeIds', [])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('jadwal_kerja', 2);
        $this->assertDatabaseMissing('jadwal_karyawan', [
            'karyawan_id' => $employee->id,
        ]);
        $this->assertSame(
            $this->defaultSchedule->id,
            app(ScheduleResolver::class)->forDate($employee->id, $this->tomorrowCarbon())->id
        );
    }

    public function test_moving_employee_to_another_schedule_replaces_tomorrow_assignment(): void
    {
        $employee = $this->employee();
        $first = $this->customSchedule('Shift Pagi', [$employee->id]);
        $second = $this->customSchedule('Shift Siang', [$employee->id]);

        $assignment = JadwalKaryawan::query()
            ->where('karyawan_id', $employee->id)
            ->firstOrFail();

        $this->assertSame($second->id, $assignment->jadwal_kerja_id);
        $this->assertSame($this->tomorrow(), $assignment->berlaku_mulai->toDateString());
        $this->assertNotSame($first->id, $assignment->jadwal_kerja_id);
    }

    public function test_default_schedule_cannot_be_edited(): void
    {
        $this->get(route('admin.karyawan.work-schedules.edit', $this->defaultSchedule->id))
            ->assertNotFound();
    }

    public function test_schedule_page_reads_database_and_active_employees(): void
    {
        $active = $this->employee('Karyawan Aktif');
        $this->employee('Karyawan Nonaktif', active: false);
        $schedule = $this->customSchedule('Shift Pagi', [$active->id]);

        Livewire::test(WorkSchedules::class)
            ->assertSee('Shift Pagi')
            ->assertSee('Karyawan Aktif')
            ->assertDontSee('Karyawan Nonaktif')
            ->assertSee('1 Karyawan');

        $this->assertSame($schedule->id, JadwalKerja::query()
            ->where('nama_jadwal', 'Shift Pagi')
            ->firstOrFail()
            ->id);
    }

    private function employee(
        string $name = 'Karyawan Uji',
        bool $active = true,
    ): Karyawan {
        $user = User::factory()->create([
            'nama' => $name,
            'role' => 'karyawan',
            'is_active' => $active,
        ]);

        return Karyawan::create([
            'users_id' => $user->id,
            'jk_karyawan' => 'L',
            'jabatan' => 'Staff',
            'pas_foto_path' => 'photos/pas-foto.jpg',
            'ktp_path' => 'photos/ktp.jpg',
            'kk_path' => 'photos/kk.jpg',
        ]);
    }

    private function customSchedule(string $name, array $employeeIds): JadwalKerja
    {
        return app(SaveWorkSchedule::class)->handle(
            null,
            [
                'nama_jadwal' => $name,
                'jam_masuk' => '07:00',
                'jam_pulang' => '15:00',
                'toleransi_terlambat' => 10,
            ],
            $employeeIds,
        );
    }

    private function assign(
        Karyawan $employee,
        JadwalKerja $schedule,
        string $start,
        ?string $end = null,
    ): void {
        JadwalKaryawan::query()->create([
            'karyawan_id' => $employee->id,
            'jadwal_kerja_id' => $schedule->id,
            'berlaku_mulai' => $start,
            'berlaku_sampai' => $end,
        ]);
    }

    private function todayCarbon(): CarbonImmutable
    {
        return CarbonImmutable::today('Asia/Jakarta');
    }

    private function tomorrowCarbon(): CarbonImmutable
    {
        return $this->todayCarbon()->addDay();
    }

    private function today(): string
    {
        return $this->todayCarbon()->toDateString();
    }

    private function tomorrow(): string
    {
        return $this->tomorrowCarbon()->toDateString();
    }
}
