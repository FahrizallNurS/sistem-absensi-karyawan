<?php

namespace App\Livewire\Owner\Submission;

use App\Actions\Submissions\Admin\ApproveSubmissionAction;
use App\Actions\Submissions\Admin\RejectSubmissionAction;
use App\Actions\Submissions\FindSubmissionAction;
use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Exceptions\SubmissionAlreadyProcessedException;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use App\Support\Profile\ProfilePhoto;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Pengajuan', 'livewirePage' => true])]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    private const TYPES = ['izin', 'cuti', 'lembur', 'reimbursement'];

    private const PER_PAGE = 10;

    private const TYPE_CONFIG = [
        'izin' => [
            'label' => 'Izin',
            'title' => 'Pengajuan Izin',
            'description' => 'Pantau catatan izin karyawan.',
            'list_title' => 'Daftar Pengajuan Izin',
            'date_column' => 'TANGGAL IZIN',
            'value_column' => 'DURASI',
            'kind_label' => 'Jenis Izin',
            'start_label' => 'Tanggal Mulai',
            'end_label' => 'Tanggal Selesai',
            'detail_value_label' => 'Durasi',
            'reason_label' => 'Alasan Izin',
        ],
        'cuti' => [
            'label' => 'Cuti',
            'title' => 'Pengajuan Cuti',
            'description' => 'Pantau catatan cuti karyawan.',
            'list_title' => 'Daftar Pengajuan Cuti',
            'date_column' => 'TANGGAL CUTI',
            'value_column' => 'DURASI',
            'kind_label' => 'Jenis Cuti',
            'start_label' => 'Tanggal Mulai',
            'end_label' => 'Tanggal Selesai',
            'detail_value_label' => 'Durasi',
            'reason_label' => 'Alasan Cuti',
        ],
        'lembur' => [
            'label' => 'Lembur',
            'title' => 'Pengajuan Lembur',
            'description' => 'Pantau catatan pengajuan lembur karyawan.',
            'list_title' => 'Daftar Pengajuan Lembur',
            'date_column' => 'TANGGAL LEMBUR',
            'value_column' => 'DURASI',
            'kind_label' => 'Jenis Lembur',
            'start_label' => 'Tanggal Lembur',
            'end_label' => 'Jam Lembur',
            'detail_value_label' => 'Durasi Lembur',
            'reason_label' => 'Alasan Lembur',
        ],
        'reimbursement' => [
            'label' => 'Reimbursement',
            'title' => 'Pengajuan Reimbursement',
            'description' => 'Pantau pengajuan penggantian biaya karyawan.',
            'list_title' => 'Daftar Pengajuan Reimbursement',
            'date_column' => 'TANGGAL TRANSAKSI',
            'value_column' => 'NOMINAL',
            'kind_label' => 'Keperluan Pengeluaran',
            'start_label' => 'Tanggal Transaksi',
            'end_label' => 'Keperluan',
            'detail_value_label' => 'Nominal Pengajuan',
            'reason_label' => 'Keterangan Pengeluaran',
        ],
    ];

    private const PREFIXES = [
        'izin' => 'IZ',
        'cuti' => 'CT',
        'lembur' => 'LB',
        'reimbursement' => 'RB',
    ];

    private const MONTHS = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    #[Locked]
    public string $type = '';

    #[Locked]
    public array $pageConfig = [];

    #[Locked]
    public ?string $selectedRequestCode = null;

    #[Locked]
    public ?string $selectedAttachment = null;

    #[Locked]
    public bool $showDecisionModal = false;

    #[Locked]
    public string $decisionMode = 'approve';

    #[Locked]
    public ?string $notice = null;

    #[Locked]
    public string $noticeTone = 'success';

    public string $rejectionReason = '';

    public string $approvalNote = '';

    /** @var TemporaryUploadedFile|null */
    public $transferProof = null;

    public string $search = '';

    public string $statusFilter = 'semua';

    public string $monthFilter = '';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(string $type): void
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $this->type = $type;
        $this->pageConfig = self::TYPE_CONFIG[$type];
        $this->monthFilter = now()->format('Y-m');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        if (! in_array($this->statusFilter, ['semua', 'menunggu', 'disetujui', 'ditolak'], true)) {
            $this->statusFilter = 'semua';
        }

        $this->resetPage();
    }

    public function updatedMonthFilter(): void
    {
        if ($this->monthFilter !== '' && ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->monthFilter)) {
            $this->monthFilter = '';
        }

        $this->resetPage();
    }

    public function openRequest(string $requestCode): void
    {
        abort_unless($this->findRequest($requestCode) !== null, 404);

        $this->selectedRequestCode = $requestCode;
        $this->selectedAttachment = null;
        $this->notice = null;
        $this->showDecisionModal = false;
    }

    public function closeRequest(): void
    {
        $this->closeDecisionModal();
        $this->selectedRequestCode = null;
        $this->selectedAttachment = null;
    }

    public function openAttachment(string $attachmentType): void
    {
        abort_unless(in_array($attachmentType, ['employee', 'approval'], true), 404);

        $request = $this->selectedRequest;
        abort_unless($request !== null, 404);

        $path = $attachmentType === 'approval'
            ? ($request['approval_attachment_path'] ?? null)
            : ($request['attachment_path'] ?? null);

        abort_unless(is_string($path) && $path !== '' && Storage::disk('public')->exists($path), 404);

        $this->selectedAttachment = $attachmentType;
    }

    public function closeAttachment(): void
    {
        $this->selectedAttachment = null;
    }

    public function openApproveModal(): void
    {
        $this->openDecisionModal('approve');
    }

    public function openRejectModal(): void
    {
        $this->openDecisionModal('reject');
    }

    public function cancelDecisionDialog(): void
    {
        $this->closeDecisionModal();
    }

    public function updatedTransferProof(): void
    {
        try {
            $this->validateOnly('transferProof', $this->decisionRules());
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
        $submission = $this->ownerProcessableSubmission();

        if ($submission === null) {
            return;
        }

        $rules = $this->decisionRules();

        if ($rules !== []) {
            $this->validate($rules, $this->decisionMessages(), $this->decisionAttributes());
        }

        try {
            if ($this->decisionMode === 'reject') {
                $reject->execute(
                    $this->submissionType(),
                    (int) $submission->getKey(),
                    $this->rejectionReason,
                );
            } else {
                $approve->execute(
                    $this->submissionType(),
                    (int) $submission->getKey(),
                    $this->transferProof,
                    $this->approvalNote,
                );
            }
        } catch (SubmissionAlreadyProcessedException $exception) {
            $this->closeDecisionModal();
            $this->notice($exception->getMessage(), 'error');

            return;
        }

        $message = $this->decisionMode === 'reject'
            ? 'Pengajuan berhasil ditolak.'
            : 'Pengajuan berhasil disetujui.';

        $this->closeDecisionModal();
        $this->notice($message);
    }

    #[Computed]
    public function paginatedRequests(): LengthAwarePaginator
    {
        $query = $this->submissionQuery();

        if (in_array($this->statusFilter, ['menunggu', 'disetujui', 'ditolak'], true)) {
            $databaseStatus = match ($this->statusFilter) {
                'menunggu' => 'Pending',
                'disetujui' => 'Disetujui',
                'ditolak' => 'Ditolak',
            };
            $query->where('status', $databaseStatus);
        }

        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $this->monthFilter, $monthParts) === 1) {
            $year = (int) $monthParts[1];
            $month = (int) $monthParts[2];
            $query->whereYear('created_at', $year)->whereMonth('created_at', $month);
        }

        $keyword = trim($this->search);

        if ($keyword !== '') {
            $query->where(function (Builder $searchQuery) use ($keyword): void {
                $searchQuery
                    ->whereHas('karyawan', fn (Builder $employee): Builder => $employee
                        ->where('jabatan', 'like', '%'.$keyword.'%')
                        ->orWhereRaw("CONCAT('EMP-', LPAD(karyawan.id, 3, '0')) LIKE ?", ['%'.$keyword.'%']))
                    ->orWhereHas('karyawan.user', fn (Builder $user): Builder => $user
                        ->where('nama', 'like', '%'.$keyword.'%')
                        ->orWhere('email', 'like', '%'.$keyword.'%'));

                if (preg_match('/^'.self::PREFIXES[$this->type].'-(\d+)$/i', $keyword, $matches) === 1) {
                    $searchQuery->orWhereKey((int) $matches[1]);
                }
            });
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->through(fn (Model $submission): array => $this->presentSubmission($submission));
    }

    #[Computed]
    public function paginationPages(): array
    {
        $totalPages = $this->paginatedRequests->lastPage();
        $currentPage = $this->paginatedRequests->currentPage();

        if ($totalPages <= 7) {
            return $totalPages > 0 ? range(1, $totalPages) : [];
        }

        $pages = [1];
        if ($currentPage > 3) {
            $pages[] = 'â€¦';
        }
        for ($page = max(2, $currentPage - 1); $page <= min($totalPages - 1, $currentPage + 1); $page++) {
            $pages[] = $page;
        }
        if ($currentPage < $totalPages - 2) {
            $pages[] = 'â€¦';
        }
        $pages[] = $totalPages;

        return $pages;
    }

    #[Computed]
    public function selectedRequest(): ?array
    {
        if ($this->selectedRequestCode === null) {
            return null;
        }

        $submission = $this->findRequest($this->selectedRequestCode);

        return $submission === null ? null : $this->presentSubmission($submission);
    }

    #[Computed]
    public function decisionSubmission(): ?array
    {
        if (! $this->showDecisionModal || $this->selectedRequestCode === null) {
            return null;
        }

        $submission = $this->ownerProcessableSubmission();

        if ($submission === null) {
            return null;
        }

        return app(FindSubmissionAction::class)->execute(
            $this->submissionType(),
            (int) $submission->getKey(),
        );
    }

    #[Computed]
    public function attachmentPreview(): ?array
    {
        $request = $this->selectedRequest;

        if ($request === null || $this->selectedAttachment === null) {
            return null;
        }

        $path = $this->selectedAttachment === 'approval'
            ? ($request['approval_attachment_path'] ?? null)
            : ($request['attachment_path'] ?? null);

        if (! is_string($path) || $path === '') {
            return null;
        }

        $filename = basename($path);

        return [
            'filename' => $filename,
            'url' => route('owner.pengajuan.document.view', [
                'type' => $this->type,
                'requestId' => $request['request_id'],
                'attachmentType' => $this->selectedAttachment,
            ]),
            'type' => strtolower(pathinfo($filename, PATHINFO_EXTENSION)),
            'title' => $this->selectedAttachment === 'approval'
                ? 'Bukti Transfer'
                : 'Lampiran Pengajuan',
        ];
    }

    public function render(): View
    {
        return view('livewire.owner.submission.index');
    }

    private function submissionQuery(): Builder
    {
        $model = $this->modelClass();

        return $model::query()
            ->with(['karyawan.user'])
            ->whereHas('karyawan.user', fn (Builder $user): Builder => $user->whereIn('role', ['admin', 'karyawan']));
    }

    private function modelClass(): string
    {
        return match ($this->type) {
            'izin' => PengajuanIzin::class,
            'cuti' => PengajuanCuti::class,
            'lembur' => PengajuanLembur::class,
            'reimbursement' => PengajuanReimbursement::class,
            default => abort(404),
        };
    }

    private function findRequest(string $requestCode): ?Model
    {
        $prefix = self::PREFIXES[$this->type] ?? null;

        if ($prefix === null || preg_match('/^'.preg_quote($prefix, '/').'-(\d+)$/i', $requestCode, $matches) !== 1) {
            return null;
        }

        return $this->submissionQuery()->find((int) $matches[1]);
    }

    private function openDecisionModal(string $mode): void
    {
        if ($this->ownerProcessableSubmission() === null) {
            return;
        }

        $this->resetDecisionForm();
        $this->decisionMode = $mode;
        $this->showDecisionModal = true;
        $this->notice = null;
    }

    private function ownerProcessableSubmission(): ?Model
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
        abort_unless($this->selectedRequestCode !== null, 404);

        $submission = $this->findRequest($this->selectedRequestCode);

        abort_unless($submission !== null, 404);
        abort_unless(in_array($submission->karyawan?->user?->role, ['admin', 'karyawan'], true), 403);

        if ($submission->status !== StatusPengajuan::Pending->value) {
            $this->closeDecisionModal();
            $this->notice('Pengajuan ini sudah diproses.', 'error');

            return null;
        }

        return $submission;
    }

    private function submissionType(): JenisPengajuan
    {
        return JenisPengajuan::from($this->type);
    }

    private function decisionRules(): array
    {
        if ($this->decisionMode === 'reject') {
            return ['rejectionReason' => ['required', 'string', 'max:500']];
        }

        if ($this->type !== 'reimbursement') {
            return [];
        }

        return [
            'transferProof' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'approvalNote' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function decisionMessages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'mimes' => ':attribute harus berformat JPG atau PNG.',
            'max.file' => ':attribute maksimal :max KB.',
            'max.string' => ':attribute maksimal :max karakter.',
            'uploaded' => ':attribute gagal diunggah.',
        ];
    }

    private function decisionAttributes(): array
    {
        return [
            'rejectionReason' => 'Alasan penolakan',
            'transferProof' => 'Bukti transfer',
            'approvalNote' => 'Keterangan tambahan',
        ];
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

    private function notice(string $message, string $tone = 'success'): void
    {
        $this->notice = $message;
        $this->noticeTone = $tone;
    }

    private function presentSubmission(Model $submission): array
    {
        $employee = $submission->karyawan;
        $user = $employee->user;
        $name = $user->nama ?? 'Nama tidak tersedia';
        $createdAt = $submission->created_at ? CarbonImmutable::parse($submission->created_at) : null;
        $processedAt = $submission->diproses_pada ? CarbonImmutable::parse($submission->diproses_pada) : null;
        $status = match ($submission->status) {
            'Disetujui' => 'disetujui',
            'Ditolak' => 'ditolak',
            default => 'menunggu',
        };
        $date = $this->requestDate($submission);
        $startValue = $this->longDate($date);
        $endValue = $startValue;
        $kind = '—';
        $detailValue = '—';
        $reason = '—';
        $attachmentPath = null;

        if ($this->type === 'izin') {
            $kind = $submission->jenis_izin ?: 'Izin';
            $endValue = $this->longDate($submission->tanggal_selesai);
            $detailValue = $this->durationDays($submission->tanggal_mulai, $submission->tanggal_selesai);
            $reason = $submission->keterangan ?: '—';
            $attachmentPath = $submission->file_lampiran_path;
        } elseif ($this->type === 'cuti') {
            $kind = $submission->jenis_cuti ?: 'Cuti';
            $endValue = $this->longDate($submission->tanggal_selesai);
            $detailValue = $this->durationDays($submission->tanggal_mulai, $submission->tanggal_selesai);
            $reason = $submission->keterangan ?: '—';
        } elseif ($this->type === 'lembur') {
            $kind = CarbonImmutable::parse($submission->tanggal_lembur)->isWeekend() ? 'Akhir Pekan' : 'Hari Kerja';
            $endValue = $this->formatTime($submission->jam_mulai).'–'.$this->formatTime($submission->jam_selesai);
            $detailValue = $this->durationHours($submission->jam_mulai, $submission->jam_selesai);
            $reason = $submission->alasan_lembur ?: '—';
        } else {
            $kind = $submission->keperluan_pengeluaran ?: 'Pengeluaran';
            $endValue = $kind;
            $detailValue = $this->formatRupiah($submission->nominal);
            $reason = $submission->keperluan_pengeluaran ?: '—';
            $attachmentPath = $submission->file_lampiran_path;
        }

        $approvalPath = $this->type === 'reimbursement' ? $submission->bukti_transfer_path : null;
        $requestCode = self::PREFIXES[$this->type].'-'.str_pad((string) $submission->getKey(), 3, '0', STR_PAD_LEFT);

        return [
            'request_id' => (int) $submission->getKey(),
            'request_code' => $requestCode,
            'employee_name' => $name,
            'employee_id' => $employee->employee_code,
            'employee_role' => $user->role,
            'initials' => $this->initials($name),
            'photo_url' => ProfilePhoto::ownerUrl($user),
            'position' => $employee->jabatan ?: '—',
            'date_label' => $this->shortDate($date),
            'submitted' => $createdAt?->toDateString() ?? '',
            'submitted_label' => $createdAt ? $this->shortDate($createdAt) : '—',
            'processed_label' => $processedAt ? $this->shortDate($processedAt) : 'Belum diproses',
            'table_value' => $detailValue,
            'kind' => $kind,
            'start_value' => $startValue,
            'end_value' => $endValue,
            'detail_value' => $detailValue,
            'reason' => $reason,
            'attachment' => $this->availableFilename($attachmentPath),
            'attachment_path' => $this->availablePath($attachmentPath),
            'attachment_size' => $this->fileSizeLabel($attachmentPath),
            'approval_attachment' => $this->availableFilename($approvalPath),
            'approval_attachment_path' => $this->availablePath($approvalPath),
            'approval_attachment_size' => $this->fileSizeLabel($approvalPath),
            'status' => ucfirst($status),
            'status_key' => $status,
        ];
    }

    private function requestDate(Model $submission): mixed
    {
        return match ($this->type) {
            'izin', 'cuti' => $submission->tanggal_mulai,
            'lembur' => $submission->tanggal_lembur,
            'reimbursement' => $submission->tanggal_transaksi,
        };
    }

    private function availablePath(?string $path): ?string
    {
        return is_string($path) && $path !== '' && Storage::disk('public')->exists($path)
            ? $path
            : null;
    }

    private function availableFilename(?string $path): ?string
    {
        $available = $this->availablePath($path);

        return $available === null ? null : basename($available);
    }

    private function fileSizeLabel(?string $path): ?string
    {
        $available = $this->availablePath($path);

        if ($available === null) {
            return null;
        }

        $bytes = Storage::disk('public')->size($available);

        return is_int($bytes) ? $this->formatBytes($bytes) : null;
    }

    private function formatBytes(int $bytes): string
    {
        return $bytes >= 1024 * 1024
            ? number_format($bytes / (1024 * 1024), 1, ',', '.').' MB'
            : number_format(max($bytes, 1024) / 1024, 0, ',', '.').' KB';
    }

    private function durationDays(mixed $start, mixed $end): string
    {
        $days = (int) CarbonImmutable::parse($start)->diffInDays(CarbonImmutable::parse($end)) + 1;

        return $days.' hari';
    }

    private function durationHours(string $start, string $end): string
    {
        $from = CarbonImmutable::parse($start);
        $to = CarbonImmutable::parse($end);

        if ($to->lessThanOrEqualTo($from)) {
            $to = $to->addDay();
        }

        $minutes = $from->diffInMinutes($to);
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        return $remainingMinutes === 0
            ? $hours.' jam'
            : $hours.' jam '.$remainingMinutes.' menit';
    }

    private function formatTime(string $time): string
    {
        return CarbonImmutable::parse($time)->format('H.i');
    }

    private function formatRupiah(mixed $amount): string
    {
        return $amount === null ? '—' : 'Rp'.number_format((float) $amount, 0, ',', '.');
    }

    private function shortDate(mixed $date): string
    {
        $value = CarbonImmutable::parse($date);
        $abbreviations = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return $value->format('j').' '.$abbreviations[(int) $value->format('n')].' '.$value->format('Y');
    }

    private function longDate(mixed $date): string
    {
        $value = CarbonImmutable::parse($date);

        return $value->format('j').' '.self::MONTHS[(int) $value->format('n')].' '.$value->format('Y');
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $first = $parts[0] ?? '?';
        $last = count($parts) > 1 ? $parts[array_key_last($parts)] : '';

        return mb_strtoupper(mb_substr($first, 0, 1).mb_substr($last, 0, 1), 'UTF-8');
    }
}
