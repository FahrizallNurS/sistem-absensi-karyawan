<?php

namespace App\Livewire\Owner\Admin;

use App\Models\User;
use App\Support\Profile\ProfilePhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Kelola Admin', 'livewirePage' => true])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 10;

    #[Locked]
    public ?int $deleteAdminId = null;

    #[Locked]
    public string $deleteAdminName = '';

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
        if (! in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            return;
        }

        $this->statusFilter = $status;
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        if (! in_array($this->statusFilter, ['semua', 'aktif', 'nonaktif'], true)) {
            $this->statusFilter = 'semua';
        }

        $this->resetPage();
    }

    public function confirmDelete(int $adminId): void
    {
        $admin = User::query()
            ->where('role', 'admin')
            ->findOrFail($adminId);

        $this->deleteAdminId = $admin->id;
        $this->deleteAdminName = $admin->nama;
    }

    public function cancelDelete(): void
    {
        $this->deleteAdminId = null;
        $this->deleteAdminName = '';
    }

    #[Computed]
    public function admins(): LengthAwarePaginator
    {
        $query = User::query()
            ->where('role', 'admin')
            ->with('karyawan.registrasiBiometrik')
            ->orderBy('id');

        if ($this->statusFilter !== 'semua') {
            $query->where('is_active', $this->statusFilter === 'aktif');
        }

        $search = trim($this->search);
        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $like = '%' . $search . '%';
                $query->where('nama', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhereHas('karyawan', function (Builder $employeeQuery) use ($search, $like): void {
                        $employeeQuery->where('jabatan', 'like', $like);

                        if (ctype_digit($search)) {
                            $employeeQuery->orWhere('id', (int) $search)
                                ->orWhereHas('registrasiBiometrik', fn (Builder $biometricQuery) => $biometricQuery->where('slot_fingerprint', (int) $search));
                        }
                    });

                if (ctype_digit($search)) {
                    $query->orWhere('id', (int) $search);
                }
            });
        }

        return $query->paginate(self::PER_PAGE)->through(static function (User $admin): array {
            $parts = preg_split('/\s+/', trim((string) $admin->nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $initials = mb_strtoupper(implode('', array_map(
                static fn (string $part): string => mb_substr($part, 0, 1),
                array_slice($parts, 0, 2)
            )));
            $slot = $admin->karyawan?->registrasiBiometrik?->slot_fingerprint;

            return [
                'id' => $admin->id,
                'name' => $admin->nama,
                'initials' => $initials !== '' ? $initials : 'AD',
                'photo_url' => ProfilePhoto::ownerUrl($admin),
                'employee_id' => $admin->karyawan?->id,
                'fingerprint_slot' => $slot !== null ? str_pad((string) $slot, 3, '0', STR_PAD_LEFT) : null,
                'position' => $admin->karyawan?->jabatan ?: 'Administrator',
                'email' => $admin->email,
                'status' => $admin->is_active ? 'Aktif' : 'Nonaktif',
                'status_key' => $admin->is_active ? 'aktif' : 'nonaktif',
            ];
        });
    }

    #[Computed]
    public function paginationPages(): array
    {
        $totalPages = $this->admins->lastPage();
        $currentPage = $this->admins->currentPage();

        if ($totalPages <= 7) {
            return $totalPages > 0 ? range(1, $totalPages) : [];
        }

        if ($currentPage <= 4) {
            return [1, 2, 3, 4, 5, '…', $totalPages];
        }

        if ($currentPage >= $totalPages - 3) {
            return [1, '…', $totalPages - 4, $totalPages - 3, $totalPages - 2, $totalPages - 1, $totalPages];
        }

        return [1, '…', $currentPage - 1, $currentPage, $currentPage + 1, '…', $totalPages];
    }

    public function render(): View
    {
        return view('livewire.owner.admin.index');
    }
}
