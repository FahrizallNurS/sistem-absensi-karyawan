<?php

namespace App\Livewire\Owner\Recap;

use App\Actions\Recap\RecapAction;
use App\Enums\RecapReport;
use App\Livewire\Concerns\WithMonthFilter;
use App\Livewire\Concerns\WithRecapTable;
use App\Support\FilterDate;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Rekap Presensi', 'livewirePage' => true])]
class Index extends Component
{
    use WithMonthFilter, WithPagination, WithRecapTable;

    #[Locked]
    public string $reportType = '';

    #[Url(except: '')]
    public string $date = '';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(string $report): void
    {
        abort_unless(RecapReport::tryFrom($report) !== null, 404);

        $this->reportType = $report;

        if ($this->reportType === RecapReport::Daily->value) {
            $this->date = FilterDate::resolve($this->date)->toDateString();

            return;
        }

        $this->normalizeMonth();
    }

    public function updatedDate(): void
    {
        $this->date = $this->selectedDate()->toDateString();
        $this->resetPage();
    }

    public function render(): View
    {
        $report = RecapReport::from($this->reportType);
        $period = $report === RecapReport::Daily
            ? $this->selectedDate()
            : $this->selectedMonth();
        $action = app($report->action());
        $exportUrl = route('owner.rekap.export', array_filter([
            'report' => $report->value,
            $report->periodParam() => $period->format($report->periodFormat()),
            'q' => trim($this->search),
        ], static fn (string $value): bool => $value !== ''));

        abort_unless($action instanceof RecapAction, 500);

        return view('livewire.owner.recap.index', [
            'report' => $report,
            'exportUrl' => $exportUrl,
            'records' => $action->paginate($period, trim($this->search), self::PER_PAGE),
        ]);
    }

    private function selectedDate(): CarbonImmutable
    {
        return FilterDate::resolve($this->date);
    }
}
