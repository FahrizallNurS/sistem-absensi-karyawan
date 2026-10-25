<?php

namespace App\Livewire\Admin\Pengajuan;

use App\Support\ArrayPagination;
use App\Support\Mock\SubmissionData;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::admin', [
    'title' => 'Manajemen Pengajuan | Presensi Pintar',
])]
class Index extends Component
{
    use WithPagination;

    private const PER_PAGE = 5;

    private const STATUSES = [
        'menunggu',
        'semua',
        'disetujui',
        'ditolak',
    ];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'menunggu')]
    public string $status = 'menunggu';

    public function mount(): void
    {
        if (! in_array(
            $this->status,
            self::STATUSES,
            true
        )) {
            $this->status = 'menunggu';
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setStatus(string $status): void
    {
        if (
            ! in_array($status, self::STATUSES, true)
            || $this->status === $status
        ) {
            return;
        }

        $this->status = $status;

        $this->resetPage();
    }

    public function render(): View
    {
        $all = collect(SubmissionData::all());

        $keyword = trim($this->search);

        $filtered = $all
            ->filter(
                function (array $submission) use ($keyword): bool {
                    $matchesStatus = $this->status === 'semua'
                        || $submission['status'] === $this->status;

                    $matchesEmployee = $keyword === ''
                        || Str::contains(
                            $submission['name'],
                            $keyword,
                            ignoreCase: true
                        )
                        || Str::contains(
                            $submission['employee_code'],
                            $keyword,
                            ignoreCase: true
                        );

                    return $matchesStatus && $matchesEmployee;
                }
            )
            ->sortBy('submitted_at')
            ->values()
            ->all();

        return view('livewire.admin.pengajuan.index', [
            'submissions' => ArrayPagination::make(
                $filtered,
                $this->getPage(),
                self::PER_PAGE,
                route('admin.pengajuan.index')
            ),

            'pendingCount' => $all
                ->where('status', 'menunggu')
                ->count(),
        ]);
    }
}
