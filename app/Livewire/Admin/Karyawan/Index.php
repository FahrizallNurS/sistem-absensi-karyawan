<?php

namespace App\Livewire\Admin\Karyawan;

use App\Models\User;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', [
    'title' => 'Manajemen Karyawan | Presensi Pintar',
])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;
    private const STATUSES = ['semua', 'aktif', 'nonaktif'];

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
        if (! in_array($status, self::STATUSES, true) || $this->status === $status) {
            return;
        }

        $this->status = $status;
        $this->resetPage();
    }

    public function render(): View
    {
        $query = User::query()->where('role', 'karyawan');
        $keyword = trim($this->search);

        if ($keyword !== '') {
            $query->where('nama', 'like', '%'.$keyword.'%');
        }

        if ($this->status !== 'semua') {
            $query->where('is_active', $this->status === 'aktif');
        }

        $employees = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->through(static fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->nama, // Key presentasi existing, bukan kolom users.name.
                'employee_code' => $user->id, // ID asli, bukan kode karyawan fiktif.
                'position' => '-', // Kolom jabatan belum ada di schema MVP.
                'email' => $user->email,
                'status' => $user->is_active ? 'aktif' : 'nonaktif',
            ]);

        return view('livewire.admin.karyawan.index', compact('employees'));
    }
}
