<?php

namespace App\Livewire\Admin\Pengajuan;

use App\Support\Mock\SubmissionData;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use LogicException;
use Throwable;

#[Layout('layouts::admin', [
    'title' => 'Tinjau Pengajuan | Presensi Pintar',
])]
class Show extends Component
{
    private const ROUTE_TYPES = [
        'admin.pengajuan.cuti.show' => 'cuti',
        'admin.pengajuan.izin.show' => 'izin',
        'admin.pengajuan.lembur.show' => 'lembur',
        'admin.pengajuan.reimbursement.show' => 'reimbursement',
    ];

    private const PROOF_EXTENSIONS = ['jpg', 'jpeg', 'png'];

    private const PROOF_MAX_BYTES = 2 * 1024 * 1024;

    #[Locked]
    public int $submissionId;

    #[Locked]
    public string $submissionType;

    #[Locked]
    public ?string $dialogAction = null;

    /**
     * Bukti transfer reimbursement (mode simulasi: hanya nama dan ukuran).
     * Diisi lewat selectTransferProof(), bukan langsung dari browser.
     *
     * @var array{name: string, size: string}|null
     */
    #[Locked]
    public ?array $transferProof = null;

    public string $rejectionReason = '';

    public string $approvalNote = '';

    public ?string $notice = null;

    public function mount(int $submission): void
    {
        $expectedType = self::ROUTE_TYPES[
            request()->route()?->getName()
        ] ?? null;

        abort_if($expectedType === null, 404);

        $item = SubmissionData::find($submission);

        abort_if(
            $item === null
                || $item['type'] !== $expectedType
                || $item['detail'] === null,
            404
        );

        $this->submissionId = $submission;
        $this->submissionType = $expectedType;
    }

    public function openDecisionDialog(string $action): void
    {
        if (! in_array($action, ['approve', 'reject'], true)) {
            return;
        }

        if ($this->submission()['status'] !== 'menunggu') {
            return;
        }

        $this->resetDialogFields();
        $this->dialogAction = $action;
    }

    public function cancelDecisionDialog(): void
    {
        $this->dialogAction = null;

        $this->resetDialogFields();
    }

    /**
     * Simulasi pemilihan bukti transfer. Saat backend siap, ganti dengan
     * upload sungguhan (WithFileUploads) dengan aturan yang sama.
     */
    public function selectTransferProof(
        string $filename,
        int $size
    ): void {
        if (! $this->requiresTransferProof()) {
            return;
        }

        $this->resetValidation('transferProof');

        $filename = basename(
            str_replace('\\', '/', trim($filename))
        );

        $extension = strtolower(
            pathinfo($filename, PATHINFO_EXTENSION)
        );

        if (
            $filename === ''
            || mb_strlen($filename) > 255
            || ! in_array($extension, self::PROOF_EXTENSIONS, true)
        ) {
            $this->transferProof = null;

            $this->addError(
                'transferProof',
                'Gunakan file JPG atau PNG.'
            );

            return;
        }

        if ($size <= 0 || $size > self::PROOF_MAX_BYTES) {
            $this->transferProof = null;

            $this->addError(
                'transferProof',
                'Ukuran file maksimal 2 MB.'
            );

            return;
        }

        $this->transferProof = [
            'name' => $filename,
            'size' => $this->formatBytes($size),
        ];
    }

    public function clearTransferProof(): void
    {
        if (! $this->requiresTransferProof()) {
            return;
        }

        $this->transferProof = null;

        $this->resetValidation('transferProof');
    }

    public function submitDecision(): void
    {
        if (! in_array(
            $this->dialogAction,
            ['approve', 'reject'],
            true
        )) {
            return;
        }

        if ($this->submission()['status'] !== 'menunggu') {
            $this->cancelDecisionDialog();

            return;
        }

        if ($this->dialogAction === 'reject') {
            $this->rejectionReason = trim($this->rejectionReason);

            $this->validate([
                'rejectionReason' =>
                    'required|string|min:5|max:500',
            ], [
                'rejectionReason.required' =>
                    'Alasan penolakan wajib diisi.',

                'rejectionReason.min' =>
                    'Alasan penolakan minimal 5 karakter.',

                'rejectionReason.max' =>
                    'Alasan penolakan maksimal 500 karakter.',
            ]);
        }

        if ($this->requiresTransferProof()) {
            $this->approvalNote = trim($this->approvalNote);

            $this->validate([
                'transferProof' => 'required',
                'approvalNote' => 'nullable|string|max:500',
            ], [
                'transferProof.required' =>
                    'Bukti transfer wajib diunggah.',

                'approvalNote.max' =>
                    'Keterangan maksimal 500 karakter.',
            ]);
        }

        $action = $this->dialogAction;

        try {
            SubmissionData::decide(
                $this->submissionId,

                $action === 'approve'
                    ? 'disetujui'
                    : 'ditolak',

                $action === 'reject'
                    ? $this->rejectionReason
                    : null,

                $this->requiresTransferProof()
                    ? $this->approvedDetail()
                    : []
            );
        } catch (LogicException $e) {
            $this->addError('decision', $e->getMessage());

            return;
        } catch (Throwable $e) {
            report($e);

            $this->addError(
                'decision',
                'Keputusan gagal disimpan. Silakan coba lagi.'
            );

            return;
        }

        $this->cancelDecisionDialog();

        $typeName = ucfirst($this->submissionType);

        $result = match (true) {
            $action === 'reject' => 'ditolak.',
            $this->submissionType === 'reimbursement' => 'diterima.',
            default => 'disetujui.',
        };

        $this->notice = "Pengajuan {$typeName} berhasil {$result} (Simulasi)";
    }

    private function requiresTransferProof(): bool
    {
        return $this->dialogAction === 'approve'
            && $this->submissionType === 'reimbursement';
    }

    private function approvedDetail(): array
    {
        return [
            'transfer_proof' => $this->transferProof,
            'transfer_note' => $this->approvalNote !== ''
                ? $this->approvalNote
                : null,
        ];
    }

    private function resetDialogFields(): void
    {
        $this->rejectionReason = '';
        $this->approvalNote = '';
        $this->transferProof = null;

        $this->resetValidation();
    }

    private function formatBytes(int $bytes): string
    {
        $megabyte = 1024 * 1024;

        return $bytes >= $megabyte
            ? number_format($bytes / $megabyte, 1, ',', '.') . ' MB'
            : number_format(max($bytes, 1024) / 1024, 0, ',', '.') . ' KB';
    }

    private function submission(): array
    {
        $item = SubmissionData::find($this->submissionId);

        abort_if(
            $item === null
                || $item['type'] !== $this->submissionType
                || $item['detail'] === null,
            404
        );

        return $item;
    }

    public function render(): View
    {
        return view('livewire.admin.pengajuan.show', [
            'submission' => $this->submission(),
        ]);
    }
}