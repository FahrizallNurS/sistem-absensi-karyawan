<?php

namespace App\Livewire\Admin\Dashboard;

use App\Support\ArrayPagination;
use App\Support\Mock\EmployeeData;
use App\Support\Mock\SubmissionData;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', [
    'title' => 'Beranda | Presensi Pintar',
])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    #[Computed]
    public function activeEmployees(): int
    {
        return EmployeeData::activeCount();
    }

    #[Computed]
    public function pendingData(): array
    {
        return SubmissionData::pending();
    }

    #[Computed]
    public function totalPending(): int
    {
        return count($this->pendingData);
    }

    #[Computed]
    public function pendingCounts(): array
    {
        return array_count_values(
            array_column($this->pendingData, 'type')
        );
    }

    #[Computed]
    public function pendingRequests(): LengthAwarePaginator
    {
        return ArrayPagination::make(
            $this->pendingData,
            $this->getPage(),
            self::PER_PAGE,
            route('admin.dashboard')
        );
    }

    public function render(): View
    {
        return view('livewire.admin.dashboard.index');
    }
}
