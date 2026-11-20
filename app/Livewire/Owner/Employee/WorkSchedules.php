<?php

namespace App\Livewire\Owner\Employee;

use App\Enums\Peruntukan;
use App\Support\Pagination\ArrayPagination;
use App\Support\Pagination\TablePagination;
use App\Support\Schedules\ScheduleOverview;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Pengaturan Jam Kerja', 'livewirePage' => true])]
class WorkSchedules extends Component
{
    use WithPagination;

    /** @var array<string, string> Kata kunci pencarian per peruntukan, berindeks nilai peruntukan. */
    #[Url]
    public array $search = [
        Peruntukan::Admin->value => '',
        Peruntukan::Karyawan->value => '',
    ];

    public function boot(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        abort_unless($user?->canAccessOwnerPanel(), 403);
    }

    public function updatedSearch(string $value, string $audience): void
    {
        $this->resetPage(self::pageName($audience));
    }

    public function render(ScheduleOverview $overview): View
    {
        return view('livewire.owner.employee.work-schedules', [
            // Urutan case pada enum menentukan urutan tampil: Admin di atas Karyawan.
            'sections' => array_map(
                fn (Peruntukan $audience): array => $this->section($overview, $audience),
                Peruntukan::cases(),
            ),
            'effectiveDateLabel' => CarbonImmutable::today('Asia/Jakarta')
                ->addDay()
                ->locale('id')
                ->translatedFormat('d F Y'),
        ]);
    }

    /**
     * @return array{audience: Peruntukan, schedules: array<int, array<string, mixed>>, employees: LengthAwarePaginator}
     */
    private function section(ScheduleOverview $overview, Peruntukan $audience): array
    {
        $keyword = trim($this->search[$audience->value] ?? '');
        $pageName = self::pageName($audience->value);

        $rows = collect($overview->employeeRows($audience))
            ->filter(fn (array $employee): bool => $keyword === ''
                || Str::contains($employee['name'], $keyword, ignoreCase: true))
            ->values()
            ->all();

        return [
            'audience' => $audience,
            'schedules' => $overview->scheduleRows($audience),
            'employees' => ArrayPagination::make(
                $rows,
                $this->getPage($pageName),
                TablePagination::PER_PAGE,
                route('owner.karyawan.work-schedules.index'),
                $pageName,
            ),
        ];
    }

    /** Setiap tabel punya nomor halaman sendiri agar berpindah halaman di satu tabel tidak mereset yang lain. */
    private static function pageName(string $audience): string
    {
        return $audience.'Page';
    }
}