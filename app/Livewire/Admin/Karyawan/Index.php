<?php

namespace App\Livewire\Admin\Karyawan;

use App\Support\Mock\EmployeeData;
use App\Support\ArrayPagination;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', [
    'title' => 'Manajemen Karyawan | Presensi Pintar'
])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    private const STATUSES = [
        'semua',
        'aktif',
        'nonaktif',
    ];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'semua')]
    public string $status = 'semua';

    public function mount(): void
    {
        if (! in_array($this->status, self::STATUSES, true)) {
            $this->status = 'semua';
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        if (! in_array($status, self::STATUSES, true)) {
            return;
        }

        if ($this->status === $status) {
            return;
        }

        $this->status = $status;

        $this->resetPage();
    }

    public function render(): View
    {
        $keyword = trim($this->search);

        $employees = collect(EmployeeData::all())
            ->filter(function (array $employee) use ($keyword): bool {
                $matchesStatus = $this->status === 'semua'
                    || $employee['status'] === $this->status;

                $matchesName = $keyword === ''
                    || Str::contains(
                        $employee['name'],
                        $keyword,
                        ignoreCase: true
                    );

                return $matchesStatus && $matchesName;
            })
            ->sortByDesc('registered_at')
            ->values();

        $paginatedEmployees = ArrayPagination::make(
            $employees->all(),
            $this->getPage(),
            self::PER_PAGE,
            route('admin.karyawan.index')
        );

        return view('livewire.admin.karyawan.index', [
            'employees' => $paginatedEmployees,
        ]);
    }
}
