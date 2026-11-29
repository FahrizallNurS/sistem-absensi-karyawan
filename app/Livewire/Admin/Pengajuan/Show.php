<?php

namespace App\Livewire\Admin\Pengajuan;

use App\Actions\Submissions\Admin\ApproveSubmissionAction;
use App\Actions\Submissions\Admin\RejectSubmissionAction;
use App\Actions\Submissions\FindSubmissionAction;
use App\Enums\JenisPengajuan;
use App\Exceptions\SubmissionAlreadyProcessedException;
use App\Exceptions\SubmissionSelfDecisionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Layout('layouts::admin', [
    'title' => 'Tinjau Pengajuan | Presensi Pintar',
])]
class Show extends Component
{
    use WithFileUploads;

    private const MODE_APPROVE = 'approve';

    private const MODE_REJECT = 'reject';

    #[Locked]
    public int $submissionId;

    #[Locked]
    public string $submissionType;

    #[Locked]
    public bool $showDecisionModal = false;

    #[Locked]
    public string $decisionMode = self::MODE_APPROVE;

    // Notifikasi hasil proses; 'success' atau 'error'.
    #[Locked]
    public ?string $notice = null;

    #[Locked]
    public string $noticeTone = 'success';

    public string $rejectionReason = '';

    public string $approvalNote = '';

    /** @var TemporaryUploadedFile|null */
    public $transferProof = null;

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
        $this->openDecisionModal(self::MODE_APPROVE);
    }

    public function openRejectModal(): void
    {
        $this->openDecisionModal(self::MODE_REJECT);
    }

    public function cancelDecisionDialog(): void
    {
        $this->closeDecisionModal();
    }

    public function updatedTransferProof(): void
    {
        try {
            $this->validateOnly('transferProof');
        } catch (ValidationException $exception) {
            $this->discardTransferProof();

            throw $exception;
        }
    }

    public function clearTransferProof(): void
    {
        $this->discardTransferProof();
        $this->resetValidation('transferProof');
    }

    public function submitDecision(
        ApproveSubmissionAction $approve,
        RejectSubmissionAction $reject,
    ): void {
        // Setujui cuti/izin/lembur tidak punya input untuk divalidasi,
        // sedangkan validate() melempar MissingRulesException bila aturan kosong.
        if ($this->rules() !== []) {
            $this->validate();
        }

        $type = $this->type();

        try {
            if ($this->decisionMode === self::MODE_REJECT) {
                $reject->execute(
                    $type,
                    $this->submissionId,
                    Auth::user(),
                    $this->rejectionReason,
                );
            } else {
                $approve->execute(
                    $type,
                    $this->submissionId,
                    Auth::user(),
                    $this->transferProof,
                    $this->approvalNote,
                );
            }
        } catch (
            SubmissionAlreadyProcessedException
            | SubmissionSelfDecisionException $exception
        ) {
            // Tutup modal dan tampilkan banner error. Halaman akan
            // dirender ulang sehingga status terbaru langsung terlihat.
            $this->closeDecisionModal();
            $this->notify($exception->getMessage(), 'error');

            return;
        }

        // Notifikasi sukses.
        $this->closeDecisionModal();
        $this->notify($this->successMessage());
    }

    public function render(): View
    {
        $submission = $this->findSubmission();

        return view('livewire.admin.pengajuan.show', [
            'submission' => $submission,
            'isOwnSubmission' => $this->isOwnSubmission($submission),
        ]);
    }

    protected function rules(): array
    {
        if ($this->decisionMode === self::MODE_REJECT) {
            return [
                'rejectionReason' => ['required', 'string', 'max:500'],
            ];
        }

        if ($this->type() !== JenisPengajuan::Reimbursement) {
            return [];
        }

        return [
            'transferProof' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'approvalNote' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'mimes' => ':attribute harus berformat JPG atau PNG.',
            'max.file' => ':attribute maksimal :max KB.',
            'max.string' => ':attribute maksimal :max karakter.',
            'uploaded' => ':attribute gagal diunggah.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'rejectionReason' => 'Alasan penolakan',
            'transferProof' => 'Bukti transfer',
            'approvalNote' => 'Keterangan tambahan',
        ];
    }

    private function type(): JenisPengajuan
    {
        return JenisPengajuan::from($this->submissionType);
    }

    /**
     * Ambil data pengajuan, atau 404 bila sudah tidak ada.
     *
     * @return array<string, mixed>
     */
    private function findSubmission(): array
    {
        $submission = app(FindSubmissionAction::class)->execute(
            $this->type(),
            $this->submissionId,
        );

        abort_if($submission === null, 404);

        return $submission;
    }

    // Pengajuan milik admin yang sedang login tidak boleh ia proses sendiri.
    private function isOwnSubmission(array $submission): bool
    {
        return $submission['user_id'] === Auth::id();
    }

    private function openDecisionModal(string $mode): void
    {
        // Tombol memang disembunyikan di view, tetapi method Livewire tetap
        // bisa dipanggil manual, jadi guard ini wajib ada di sisi server.
        if ($this->isOwnSubmission($this->findSubmission())) {
            $this->notify(
                SubmissionSelfDecisionException::make()->getMessage(),
                'error',
            );

            return;
        }

        $this->resetDecisionForm();

        $this->decisionMode = $mode;
        $this->showDecisionModal = true;
        $this->notice = null; // Bersihkan notifikasi lama.
    }

    private function closeDecisionModal(): void
    {
        $this->resetDecisionForm();

        $this->showDecisionModal = false;
    }

    private function resetDecisionForm(): void
    {
        $this->discardTransferProof();
        $this->reset('rejectionReason', 'approvalNote');
        $this->resetValidation();
    }

    private function discardTransferProof(): void
    {
        $this->transferProof?->delete();
        $this->reset('transferProof');
    }

    // Satu-satunya tempat yang mengisi banner notifikasi.
    private function notify(string $message, string $tone = 'success'): void
    {
        $this->notice = $message;
        $this->noticeTone = $tone;
    }

    // Pesan sukses mengikuti jenis pengajuan dan mode keputusan.
    private function successMessage(): string
    {
        $label = mb_strtolower($this->type()->label());

        return $this->decisionMode === self::MODE_REJECT
            ? "Pengajuan {$label} berhasil ditolak."
            : "Pengajuan {$label} berhasil disetujui.";
    }
}