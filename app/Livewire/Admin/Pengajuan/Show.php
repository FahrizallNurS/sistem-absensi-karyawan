<?php

namespace App\Livewire\Admin\Pengajuan;

use App\Actions\Submissions\Admin\ApproveSubmissionAction;
use App\Actions\Submissions\Admin\RejectSubmissionAction;
use App\Actions\Submissions\FindSubmissionAction;
use App\Enums\JenisPengajuan;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin', [
    'title' => 'Tinjau Pengajuan | Presensi Pintar',
])]
class Show extends Component
{
    #[Locked]
    public int $submissionId;

    #[Locked]
    public string $submissionType;

    public bool $showDecisionModal = false;

    public string $decisionMode = '';

    public string $rejectionReason = '';

    public function mount(int $submission): void
    {
        $routeName = request()->route()?->getName();

        $type = collect(JenisPengajuan::cases())
            ->first(
                fn (JenisPengajuan $type): bool => $type->routeName() === $routeName
            );

        abort_if($type === null, 404);

        $item = app(FindSubmissionAction::class)->execute($type, $submission);

        abort_if($item === null, 404);

        $this->submissionId = $submission;
        $this->submissionType = $type->value;
    }

    public function openApproveModal(): void
    {
        $this->showDecisionModal = true;
        $this->decisionMode = 'approve';
        $this->rejectionReason = '';
    }

    public function openRejectModal(): void
    {
        $this->showDecisionModal = true;
        $this->decisionMode = 'reject';
        $this->rejectionReason = '';
    }

    public function cancelDecisionDialog(): void
    {
        $this->showDecisionModal = false;
        $this->decisionMode = '';
        $this->rejectionReason = '';
    }

    public function submitDecision(): void
    {
        $type = JenisPengajuan::from($this->submissionType);

        if ($this->decisionMode === 'reject') {
            $this->validate([
                'rejectionReason' => ['required', 'string', 'max:500'],
            ], [
                'rejectionReason.required' => 'Alasan penolakan wajib diisi.',
                'rejectionReason.string' => 'Alasan penolakan tidak valid.',
                'rejectionReason.max' => 'Alasan penolakan maksimal 500 karakter.',
            ]);

            app(RejectSubmissionAction::class)->execute(
                $type,
                $this->submissionId,
                $this->rejectionReason,
            );

            session()->flash('success', 'Pengajuan berhasil ditolak.');
        } else {
            app(ApproveSubmissionAction::class)->execute($type, $this->submissionId);

            session()->flash('success', 'Pengajuan berhasil disetujui.');
        }

        $this->redirect(route('admin.pengajuan.index'), navigate: true);
    }

    public function render(): View
    {
        $type = JenisPengajuan::from($this->submissionType);

        $submission = app(FindSubmissionAction::class)->execute(
            $type,
            $this->submissionId,
        );

        abort_if($submission === null, 404);

        return view('livewire.admin.pengajuan.show', [
            'submission' => $submission,
        ]);
    }
}
