<?php

namespace App\Livewire\Owner\Employee;

use App\Models\Karyawan;
use App\Support\Profile\ProfilePhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Data Karyawan', 'livewirePage' => true])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 10;

    private const STATUSES = ['semua', 'aktif', 'nonaktif'];

    public string $search = '';

    public string $statusFilter = 'semua';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setStatusFilter(string $status): void
    {
        if (! in_array($status, self::STATUSES, true)) {
            return;
        }

        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        if (! in_array($this->statusFilter, self::STATUSES, true)) {
            $this->statusFilter = 'semua';
        }

        $this->resetPage();
    }

    #[Computed]
    public function paginatedEmployees(): LengthAwarePaginator
    {
        $query = Karyawan::query()
            ->with('user')
            ->whereHas('user', fn (Builder $user): Builder => $user->where('role', 'karyawan'));

        if ($this->statusFilter !== 'semua') {
            $isActive = $this->statusFilter === 'aktif';
            $query->whereHas('user', fn (Builder $user): Builder => $user->where('is_active', $isActive));
        }

        $keyword = trim($this->search);

        if ($keyword !== '') {
            $query->where(function (Builder $employees) use ($keyword): void {
                $employees
                    ->whereHas('user', fn (Builder $user): Builder => $user
                        ->where('nama', 'like', '%'.$keyword.'%')
                        ->orWhere('email', 'like', '%'.$keyword.'%'))
                    ->orWhere('jabatan', 'like', '%'.$keyword.'%');

                if (preg_match('/^EMP-?(\d+)$/i', $keyword, $matches) === 1) {
                    $employees->orWhereKey((int) $matches[1]);
                }
            });
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->through(static fn (Karyawan $employee): array => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_code,
                'name' => $employee->user?->nama ?? 'Nama tidak tersedia',
                'initials' => self::initials($employee->user?->nama),
                'photo_url' => $employee->user ? ProfilePhoto::ownerUrl($employee->user) : null,
                'position' => $employee->jabatan,
                'email' => $employee->user?->email ?? '—',
                'status_key' => $employee->user?->is_active ? 'aktif' : 'nonaktif',
            ]);
    }

    #[Computed]
    public function paginationPages(): array
    {
        $totalPages = $this->paginatedEmployees->lastPage();
        $currentPage = $this->paginatedEmployees->currentPage();

        if ($totalPages <= 7) {
            return $totalPages > 0 ? range(1, $totalPages) : [];
        }

        $visiblePages = [1];

        if ($currentPage > 3) {
            $visiblePages[] = '…';
        }

        for ($page = max(2, $currentPage - 1); $page <= min($totalPages - 1, $currentPage + 1); $page++) {
            $visiblePages[] = $page;
        }

        if ($currentPage < $totalPages - 2) {
            $visiblePages[] = '…';
        }

        $visiblePages[] = $totalPages;

        return $visiblePages;
    }

    public function render(): View
    {
        return view('livewire.owner.employee.index');
    }

    private static function initials(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = $parts[0] ?? '?';
        $last = count($parts) > 1 ? $parts[array_key_last($parts)] : '';

        return mb_strtoupper(
            mb_substr($first, 0, 1).mb_substr($last, 0, 1),
            'UTF-8',
        );
    }
}
