<?php

namespace App\Livewire\Admin\Karyawan;

use App\Mock\EmployeeData;
use App\Mock\WorkScheduleData;
use App\Support\ArrayPagination;
use Carbon\CarbonImmutable;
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

    public array $form = [
        'name' => '',
        'start' => '08:00',
        'end' => '17:00',
    ];

    public array $selectedEmployeeIds = [];

    public string $search = '';

    public function mount(?int $schedule = null): void
    {
        if ($schedule === null) {
            return;
        }

        $record = WorkScheduleData::find($schedule);
        abort_if($record === null || $record['is_default'], 404);

        $this->scheduleId = $schedule;
        $this->form = [
            'name' => $record['name'],
            'start' => $record['pending_hours']['start'] ?? $record['start'],
            'end' => $record['pending_hours']['end'] ?? $record['end'],
        ];
        $this->selectedEmployeeIds = WorkScheduleData::members($schedule);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    private function normalizedSelection(): array
    {
        return array_values(array_unique(array_map('intval', $this->selectedEmployeeIds)));
    }

    private function filteredEmployees(): array
    {
        $keyword = trim($this->search);

        return collect(EmployeeData::all())
            ->filter(fn (array $employee): bool => $keyword === ''
                || Str::contains($employee['name'], $keyword, ignoreCase: true))
            ->values()
            ->all();
    }

    public function togglePageSelection(): void
    {
        $page = ArrayPagination::make($this->filteredEmployees(), $this->getPage(), 5, route('admin.karyawan.work-schedules.create'));
        $pageIds = array_column($page->items(), 'id');
        $selected = $this->normalizedSelection();
        $allSelected = count(array_diff($pageIds, $selected)) === 0;

        $this->selectedEmployeeIds = $allSelected
            ? array_values(array_diff($selected, $pageIds))
            : array_values(array_unique(array_merge($selected, $pageIds)));
    }

    public function save(): void
    {
        $validEmployeeIds = array_column(EmployeeData::all(), 'id');
        $data = $this->validate([
            'form.name' => ['required', 'string', 'min:3', 'max:100'],
            'form.start' => ['required', 'date_format:H:i'],
            'form.end' => ['required', 'date_format:H:i'],
            'selectedEmployeeIds' => $this->scheduleId === null
                ? ['required', 'array', 'min:1']
                : ['array'],
            'selectedEmployeeIds.*' => ['integer', Rule::in($validEmployeeIds)],
        ], [], [
            'form.name' => 'nama jam kerja',
            'form.start' => 'jam masuk',
            'form.end' => 'jam pulang',
            'selectedEmployeeIds' => 'karyawan',
        ]);

        $details = $data['form'];
        $details['name'] = trim($details['name']);

        if ($details['end'] <= $details['start']) {
            $this->addError('form.end', 'Jam pulang harus setelah jam masuk.');
            return;
        }

        if (WorkScheduleData::nameExists($details['name'], $this->scheduleId)) {
            $this->addError('form.name', 'Nama jam kerja sudah digunakan.');
            return;
        }

        WorkScheduleData::save($this->scheduleId, $details, $this->normalizedSelection());

        session()->flash('schedule_notice', $this->scheduleId === null
            ? 'Jadwal kustom berhasil dibuat (simulasi). Penugasan berlaku mulai besok.'
            : 'Perubahan jadwal berhasil disimpan (simulasi). Perubahan jam dan penugasan berlaku mulai besok.');

        $this->redirectRoute('admin.karyawan.work-schedules.index');
    }

    public function render(): View
    {
        $rows = $this->filteredEmployees();
        $employees = ArrayPagination::make($rows, $this->getPage(), 5, route('admin.karyawan.work-schedules.create'));
        $pageIds = array_column($employees->items(), 'id');
        $selected = $this->normalizedSelection();
        $alreadyAssigned = $this->scheduleId === null
            ? []
            : WorkScheduleData::members($this->scheduleId);

        $incoming = array_diff($selected, $alreadyAssigned);
        $outgoing = array_diff($alreadyAssigned, $selected);
        $nextScheduleByEmployee = [];
        foreach (WorkScheduleData::employeeRows() as $employee) {
            $nextScheduleByEmployee[$employee['id']] = $employee['schedule_tomorrow'];
        }
        $fromOther = count(array_filter($incoming, fn (int $id): bool =>
            ($nextScheduleByEmployee[$id]['id'] ?? WorkScheduleData::DEFAULT_ID) !== WorkScheduleData::DEFAULT_ID));

        return view('livewire.admin.karyawan.work-schedule-editor', [
            'isEditing' => $this->scheduleId !== null,
            'employees' => $employees,
            'allPageSelected' => count($pageIds) > 0 && count(array_diff($pageIds, $selected)) === 0,
            'selectedCount' => count($selected),
            'incomingCount' => count($incoming),
            'outgoingCount' => count($outgoing),
            'fromOtherCount' => $fromOther,
            'effectiveDateLabel' => CarbonImmutable::parse(WorkScheduleData::tomorrow())->locale('id')->translatedFormat('d F Y'),
        ]);
    }
}