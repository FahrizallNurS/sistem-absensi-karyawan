<?php

namespace App\Livewire\Admin\Dashboard;

use App\Actions\Submissions\ListSubmissionsAction;
use App\Models\User;
use App\Support\Pagination\TablePagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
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

    // Nama depan admin yang login untuk sapaan. "Admin" jika nama kosong.
    #[Computed]
    public function adminFirstName(): string
    {
        $name = Str::of((string) Auth::user()?->nama)->squish();

        return $name->isEmpty() ? 'Admin' : (string) $name->before(' ');
    }

    // Definisi "aktif" sama dengan filter aktif di Daftar Karyawan.
    #[Computed]
    public function activeEmployees(): int
    {
        return User::query()
            ->where('role', 'karyawan')
            ->where('is_active', true)
            ->count();
    }

    /**
     * @return array<string, int> jumlah pengajuan menunggu per jenis
     */
    #[Computed]
    public function pendingCounts(): array
    {
        return app(ListSubmissionsAction::class)->pendingCountsByType();
    }

    #[Computed]
    public function totalPending(): int
    {
        return array_sum($this->pendingCounts);
    }

    // Terlama lebih dulu (urutan default action), jadi yang paling
    // lama menunggu muncul paling atas.
    #[Computed]
    public function pendingRequests(): LengthAwarePaginator
    {
        return app(ListSubmissionsAction::class)->execute(
            status: 'menunggu',
            perPage: TablePagination::PER_PAGE,
        );
    }

    public function render(): View
    {
        return view('livewire.admin.dashboard.index');
    }
}