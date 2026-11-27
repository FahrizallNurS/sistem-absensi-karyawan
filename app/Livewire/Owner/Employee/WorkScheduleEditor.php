<?php

namespace App\Livewire\Owner\Employee;

use App\Actions\Schedules\SaveWorkSchedule;
use App\Enums\Peruntukan;
use App\Livewire\Forms\WorkScheduleForm;
use App\Models\JadwalKerja;
use App\Models\User;
use App\Support\Pagination\ArrayPagination;
use App\Support\Pagination\TablePagination;
use App\Support\Schedules\ScheduleOverview;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Pengaturan Jam Kerja', 'livewirePage' => true])]
class WorkScheduleEditor extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $scheduleId = null;

    #[Locked]
    public bool $isDefaultSchedule = false;

    /** Dikunci agar tidak bisa diubah dari browser: menentukan siapa yang boleh dipilih. */
    #[Locked]
    public Peruntukan $audience = Peruntukan::Karyawan;

    public WorkScheduleForm $form;

    public array $selectedEmployeeIds = [];

    public string $search = '';

    private ScheduleOverview $overview;

    private SaveWorkSchedule $saveSchedule;

    public function boot(ScheduleOverview $overview, SaveWorkSchedule $saveSchedule): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        abort_unless($user?->canAccessOwnerPanel(), 403);

        $this->overview = $overview;
        $this->saveSchedule = $saveSchedule;
    }

    public function mount(?int $schedule = null, Peruntukan|string|null $audience = null): void
    {
        if ($schedule === null) {
            $this->audience = $audience instanceof Peruntukan
                ? $audience
                : (Peruntukan::tryFrom((string) $audience) ?? Peruntukan::Karyawan);

            return;
        }

        $root = JadwalKerja::query()->findOrFail($schedule)->root();

        $today = CarbonImmutable::today('Asia/Jakarta');
        $current = $this->overview->effectiveVersion($root->id, $today) ?? $root;
        $pending = $this->overview->pendingVersion($root->id, $today);

        // Peruntukan wajib terisi sebelum employeeRows dipakai karena daftarnya bergantung padanya.
        $this->audience = $root->peruntukan;
        $this->scheduleId = $root->id;
        $this->isDefaultSchedule = $root->is_default;
        $this->form->setSchedule($pending ?? $current);
        $this->selectedEmployeeIds = $root->is_default
            ? []
            : collect($this->employeeRows)
                ->filter(fn (array $employee): bool => $employee['schedule_tomorrow']['group_id'] === $root->id)
                ->pluck('id')
                ->all();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[Computed]
    public function employeeRows(): array
    {
        return $this->overview->employeeRows($this->audience);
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
        $activeEmployeeIds = array_column($this->employeeRows, 'id');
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
        ], [
            'form.name.required' => 'Nama Jam Kerja Diperlukan.',
        ], [
            ...$formAttributes,
            'selectedEmployeeIds' => mb_strtolower($this->audience->label()),
        ]);

        $details = [...$this->form->normalized(), 'peruntukan' => $this->audience];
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
            $this->normalizedSelection(),
            Auth::user(),
        );

        session()->flash('schedule_notice', $this->scheduleId === null
            ? 'Jadwal kustom berhasil dibuat. Penugasan berlaku mulai besok.'
            : 'Perubahan jadwal berhasil disimpan. Perubahan jam dan penugasan berlaku mulai besok.');

        $this->redirectRoute('owner.karyawan.work-schedules.index');
    }

    public function render(): View
    {
        $employees = $this->employeePage();
        $pageIds = array_column($employees->items(), 'id');
        $selected = $this->normalizedSelection();
        $employeeSchedules = collect($this->employeeRows)->keyBy('id');
        $alreadyAssigned = $this->scheduleId === null
            ? []
            : $employeeSchedules
                ->filter(fn (array $employee): bool => $employee['schedule_tomorrow']['group_id'] === $this->scheduleId)
                ->keys()
                ->map(static fn (int|string $id): int => (int) $id)
                ->all();

        $incoming = array_diff($selected, $alreadyAssigned);
        $outgoing = array_diff($alreadyAssigned, $selected);
        $defaultRow = collect($this->overview->scheduleRows($this->audience))->firstWhere('is_default', true);
        $defaultGroupId = $defaultRow['id'] ?? null;
        $fromOther = count(array_filter(
            $incoming,
            fn (int $employeeId): bool => data_get(
                $employeeSchedules->get($employeeId),
                'schedule_tomorrow.group_id',
                $defaultGroupId,
            ) !== $defaultGroupId,
        ));

        return view('livewire.owner.employee.work-schedule-editor', [
            'isEditing' => $this->scheduleId !== null,
            'isDefaultSchedule' => $this->isDefaultSchedule,
            'audienceLabel' => $this->isDefaultSchedule ? 'Semua Akun' : $this->audience->label(),
            'maxGraceMinutes' => WorkScheduleForm::MAX_GRACE_MINUTES,
            'arrivalDeadlineLabel' => $this->form->arrivalDeadlineLabel(),
            'employees' => $employees,
            'allPageSelected' => count($pageIds) > 0 && count(array_diff($pageIds, $selected)) === 0,
            'selectedCount' => count($selected),
            'incomingCount' => count($incoming),
            'outgoingCount' => count($outgoing),
            'fromOtherCount' => $fromOther,
            'effectiveDateLabel' => CarbonImmutable::today('Asia/Jakarta')
                ->addDay()
                ->locale('id')
                ->translatedFormat('d F Y'),
        ]);
    }

    private function normalizedSelection(): array
    {
        return array_values(array_unique(array_map('intval', $this->selectedEmployeeIds)));
    }

    private function indexPath(): string
    {
        return $this->scheduleId === null
            ? route('owner.karyawan.work-schedules.create', ['audience' => $this->audience->value])
            : route('owner.karyawan.work-schedules.edit', $this->scheduleId);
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

        return collect($this->employeeRows)
            ->filter(fn (array $employee): bool => $keyword === ''
                || Str::contains($employee['name'], $keyword, ignoreCase: true))
            ->map(fn (array $employee): array => [
                'id' => $employee['id'],
                'employee_code' => $employee['employee_code'],
                'name' => $employee['name'],
                'photo_url' => $employee['photo_url'] ?? null,
                'position' => $employee['position'],
            ])
            ->values()
            ->all();
    }

    private function nameExists(string $name): bool
    {
        $normalized = mb_strtolower(trim($name));

        $query = JadwalKerja::query()
            ->whereRaw('LOWER(nama_jadwal) = ?', [$normalized]);

        if ($this->scheduleId !== null) {
            $query->where(function (Builder $query): void {
                $query->where(function (Builder $roots): void {
                    $roots->whereNull('induk_jadwal_id')
                        ->where('id', '<>', $this->scheduleId);
                })->orWhere(function (Builder $versions): void {
                    $versions->whereNotNull('induk_jadwal_id')
                        ->where('induk_jadwal_id', '<>', $this->scheduleId);
                });
            });
        }

        return $query->exists();
    }
}
