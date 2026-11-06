<?php

namespace App\Livewire\Admin\Pengajuan;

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
