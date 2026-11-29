<?php

namespace App\Livewire\Admin\Karyawan;

use App\Actions\Schedules\SaveWorkSchedule;
use App\Enums\Peruntukan;
use App\Livewire\Forms\WorkScheduleForm;
use App\Models\JadwalKerja;
use App\Models\Karyawan;
use App\Support\Pagination\ArrayPagination;
use App\Support\Pagination\TablePagination;
use App\Support\Schedules\ScheduleOverview;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', ['title' => 'Form Jam Kerja | Presensi Pintar'])]
class WorkScheduleEditor extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $scheduleId = null;

    // Jadwal default dipakai semua akun tanpa penugasan khusus, sehingga
    // tidak punya daftar anggota yang bisa dipilih.
    #[Locked]
    public bool $isDefaultSchedule = false;

    public WorkScheduleForm $form;

    public array $selectedEmployeeIds = [];

    public string $search = '';

    private ScheduleOverview $overview;

    private SaveWorkSchedule $saveSchedule;

    public function boot(ScheduleOverview $overview, SaveWorkSchedule $saveSchedule): void
    {
        $this->overview = $overview;
        $this->saveSchedule = $saveSchedule;
    }

    public function mount(?int $schedule = null): void
    {
        if ($schedule === null) {
            return;
        }

        $root = JadwalKerja::query()->findOrFail($schedule)->root();

        // Jadwal khusus admin tidak boleh dibuka dari panel Admin.
        // Jadwal default tersedia untuk semua peruntukan, jadi lolos pengecekan ini.
        abort_unless($root->isAvailableFor(Peruntukan::Karyawan), 404);

        $today = CarbonImmutable::today('Asia/Jakarta');
        $current = $this->overview->effectiveVersion($root->id, $today) ?? $root;
        $pending = $this->overview->pendingVersion($root->id, $today);

        $this->scheduleId = $root->id;
        $this->isDefaultSchedule = $root->is_default;
        $this->form->setSchedule($pending ?? $current);

        if (! $this->isDefaultSchedule) {
            $this->selectedEmployeeIds = $this->overview->memberIdsForTomorrow($root->id);
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    private function normalizedSelection(): array
    {
        return array_values(array_unique(array_map('intval', $this->selectedEmployeeIds)));
    }

    private function indexPath(): string
    {
        return $this->scheduleId === null
            ? route('admin.karyawan.work-schedules.create')
            : route('admin.karyawan.work-schedules.edit', $this->scheduleId);
    }

    private function employeePage(): LengthAwarePaginator
    {
        return ArrayPagination::make(
            $this->filteredEmployees(),
            $this->getPage(),
            TablePagination::PER_PAGE,
            $this->indexPath(),
        );
    }

    private function filteredEmployees(): array
    {
        $keyword = trim($this->search);

        return $this->overview->activeEmployees()
            ->filter(fn (Karyawan $employee): bool => $keyword === ''
                || Str::contains($employee->user->nama, $keyword, ignoreCase: true))
            ->map(fn (Karyawan $employee): array => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'name' => $employee->user->nama,
                'position' => $employee->jabatan,
            ])
            ->values()
            ->all();
    }

    private function nameExists(string $name): bool
    {
        $normalized = mb_strtolower(trim($name));

        return JadwalKerja::query()
            ->get()
            ->contains(fn (JadwalKerja $schedule): bool => $schedule->grupId() !== $this->scheduleId
                && mb_strtolower($schedule->nama_jadwal) === $normalized);
    }

    public function togglePageSelection(): void
    {
        $pageIds = array_column($this->employeePage()->items(), 'id');
        $selected = $this->normalizedSelection();
        $allSelected = count(array_diff($pageIds, $selected)) === 0;

        $this->selectedEmployeeIds = $allSelected
            ? array_values(array_diff($selected, $pageIds))
            : array_values(array_unique(array_merge($selected, $pageIds)));
    }

    public function save(): void
    {
        $activeEmployeeIds = $this->overview->activeEmployees()->pluck('id')->all();
        $formRules = collect($this->form->rules())
            ->mapWithKeys(fn (array $rules, string $field): array => ['form.'.$field => $rules])
            ->all();
        $formAttributes = collect($this->form->validationAttributes())
            ->mapWithKeys(fn (string $label, string $field): array => ['form.'.$field => $label])
            ->all();

        $this->validate([
            ...$formRules,
            'selectedEmployeeIds' => $this->scheduleId === null
                ? ['required', 'array', 'min:1']
                : ['array'],
            'selectedEmployeeIds.*' => ['integer', Rule::in($activeEmployeeIds)],
        ], [], [
            ...$formAttributes,
            'selectedEmployeeIds' => 'karyawan',
        ]);

        $details = $this->form->normalized();
        $invalid = false;

        if ($details['jam_pulang'] <= $details['jam_masuk']) {
            $this->addError('form.end', 'Jam pulang harus setelah jam masuk.');
            $invalid = true;
        }

        if ($this->nameExists($details['nama_jadwal'])) {
            $this->addError('form.name', 'Nama jam kerja sudah digunakan.');
            $invalid = true;
        }

        if ($invalid) {
            return;
        }

        $this->saveSchedule->handle(
            $this->scheduleId === null
                ? null
                : JadwalKerja::query()->findOrFail($this->scheduleId),
            $details,
            $this->isDefaultSchedule ? [] : $this->normalizedSelection(),
        );

        session()->flash('schedule_notice', $this->successMessage());

        $this->redirectRoute('admin.karyawan.work-schedules.index');
    }

    public function render(): View
    {
        return view('livewire.admin.karyawan.work-schedule-editor', [
            'isEditing' => $this->scheduleId !== null,
            'isDefault' => $this->isDefaultSchedule,
            'maxGraceMinutes' => WorkScheduleForm::MAX_GRACE_MINUTES,
            'arrivalDeadlineLabel' => $this->form->arrivalDeadlineLabel(),
            'effectiveDateLabel' => CarbonImmutable::today('Asia/Jakarta')
                ->addDay()
                ->locale('id')
                ->translatedFormat('d F Y'),
            ...$this->rosterData(),
        ]);
    }

    private function successMessage(): string
    {
        if ($this->scheduleId === null) {
            return 'Jadwal kustom berhasil dibuat. Penugasan berlaku mulai besok.';
        }

        if ($this->isDefaultSchedule) {
            return 'Perubahan jadwal default berhasil disimpan. '
                .'Perubahan berlaku untuk semua akun mulai besok.';
        }

        return 'Perubahan jadwal berhasil disimpan. Perubahan jam dan penugasan berlaku mulai besok.';
    }

    /**
     * Data daftar karyawan untuk bagian "Terapkan Jam Kerja Karyawan".
     * Jadwal default tidak memilikinya, jadi query-nya dilewati.
     *
     * @return array<string, mixed>
     */
    private function rosterData(): array
    {
        if ($this->isDefaultSchedule) {
            return [];
        }

        $employees = $this->employeePage();
        $pageIds = array_column($employees->items(), 'id');
        $selected = $this->normalizedSelection();
        $alreadyAssigned = $this->scheduleId === null
            ? []
            : $this->overview->memberIdsForTomorrow($this->scheduleId);

        $incoming = array_diff($selected, $alreadyAssigned);
        $outgoing = array_diff($alreadyAssigned, $selected);
        $employeeSchedules = collect($this->overview->employeeRows())->keyBy('id');
        $defaultRow = collect($this->overview->scheduleRows())->firstWhere('is_default', true);
        $defaultGroupId = $defaultRow['id'] ?? null;
        $fromOther = count(array_filter(
            $incoming,
            fn (int $employeeId): bool => data_get(
                $employeeSchedules->get($employeeId),
                'schedule_tomorrow.group_id',
                $defaultGroupId,
            ) !== $defaultGroupId,
        ));

        return [
            'employees' => $employees,
            'allPageSelected' => count($pageIds) > 0 && count(array_diff($pageIds, $selected)) === 0,
            'selectedCount' => count($selected),
            'incomingCount' => count($incoming),
            'outgoingCount' => count($outgoing),
            'fromOtherCount' => $fromOther,
        ];
    }
}