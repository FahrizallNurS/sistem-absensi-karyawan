<?php

namespace App\Livewire\Owner\Submission;

use App\Support\ArrayPagination;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('owner.layouts.app', ['title' => 'Pengajuan', 'livewirePage' => true])]
class Index extends Component
{
    use WithPagination;

    private const TYPES = ['izin', 'cuti', 'lembur', 'reimbursement'];

    private const PER_PAGE = 5;

    #[Locked]
    public string $type = '';

    #[Locked]
    public array $pageConfig = [];

    #[Locked]
    public array $requests = [];

    #[Locked]
    public ?string $selectedRequestCode = null;

    #[Locked]
    public ?string $selectedAttachment = null;

    #[Locked]
    public int $zoom = 100;

    public string $search = '';

    public string $statusFilter = 'semua';

    public string $monthFilter = '2026-10';

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(string $type): void
    {
        abort_unless(in_array($type, self::TYPES, true), 404);

        $submissionPages = require resource_path('data/owner-panel-samples.php');
        $page = $submissionPages['submissions'][$type] ?? null;
        abort_unless($page !== null, 404);

        $this->type = $type;
        $this->pageConfig = collect($page)->except('rows')->all();
        $this->requests = array_values(array_map(function (array $request): array {
            if ($this->type === 'reimbursement' && ($request['status_key'] ?? '') === 'disetujui') {
                $request['approval_attachment'] = 'bukti-reimbursement-' . strtolower($request['request_code']) . '.jpg';
                $request['approval_attachment_size'] = '198 KB';
            }

            return $request;
        }, array_filter($page['rows'] ?? [], static fn (array $row): bool => ($row['office'] ?? null) === 'crog')));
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
        abort_unless(collect($this->requests)->contains('request_code', $requestCode), 404);

        $this->selectedRequestCode = $requestCode;
        $this->selectedAttachment = null;
        $this->zoom = 100;
    }

    public function closeRequest(): void
    {
        $this->selectedRequestCode = null;
        $this->selectedAttachment = null;
        $this->zoom = 100;
    }

    public function openAttachment(string $attachmentType): void
    {
        abort_unless(in_array($attachmentType, ['employee', 'approval'], true), 404);

        $request = $this->selectedRequest;
        abort_unless($request !== null, 404);

        $filename = $attachmentType === 'approval'
            ? ($request['approval_attachment'] ?? null)
            : ($request['attachment'] ?? null);

        abort_unless(is_string($filename) && $filename !== '', 404);

        $this->selectedAttachment = $attachmentType;
        $this->zoom = 100;
    }

    public function closeAttachment(): void
    {
        $this->selectedAttachment = null;
        $this->zoom = 100;
    }

    public function adjustZoom(int $amount): void
    {
        $this->zoom = max(25, min(300, $this->zoom + $amount));
    }

    public function fitImage(): void
    {
        $this->zoom = 100;
    }

    #[Computed]
    public function filteredRequests(): array
    {
        $query = mb_strtolower(trim($this->search), 'UTF-8');

        return array_values(array_filter($this->requests, function (array $request) use ($query): bool {
            $matchesStatus = $this->statusFilter === 'semua' || ($request['status_key'] ?? '') === $this->statusFilter;
            $matchesMonth = $this->monthFilter === '' || substr((string) ($request['submitted'] ?? ''), 0, 7) === $this->monthFilter;
            $searchable = mb_strtolower(implode(' ', [
                $request['employee_name'] ?? '',
                $request['employee_id'] ?? '',
                $request['request_code'] ?? '',
            ]), 'UTF-8');

            return $matchesStatus && $matchesMonth && ($query === '' || str_contains($searchable, $query));
        }));
    }

    #[Computed]
    public function paginatedRequests(): LengthAwarePaginator
    {
        return ArrayPagination::make(
            $this->filteredRequests,
            $this->getPage(),
            self::PER_PAGE,
            route('owner.pengajuan', ['type' => $this->type])
        );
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
        if ($currentPage > 3) $pages[] = '…';
        for ($page = max(2, $currentPage - 1); $page <= min($totalPages - 1, $currentPage + 1); $page++) $pages[] = $page;
        if ($currentPage < $totalPages - 2) $pages[] = '…';
        $pages[] = $totalPages;

        return $pages;
    }

    #[Computed]
    public function selectedRequest(): ?array
    {
        return $this->selectedRequestCode === null
            ? null
            : (collect($this->requests)->firstWhere('request_code', $this->selectedRequestCode));
    }

    #[Computed]
    public function attachmentPreview(): ?array
    {
        $request = $this->selectedRequest;
        if ($request === null || $this->selectedAttachment === null) {
            return null;
        }

        $filename = $this->selectedAttachment === 'approval'
            ? ($request['approval_attachment'] ?? null)
            : ($request['attachment'] ?? null);
        if (! is_string($filename) || $filename === '') {
            return null;
        }

        return [
            'filename' => basename($filename),
            'url' => asset('owner/documents/' . rawurlencode(basename($filename))),
            'type' => strtolower(pathinfo($filename, PATHINFO_EXTENSION)),
            'title' => $this->selectedAttachment === 'approval'
                ? 'Bukti Reimbursement yang Disetujui Admin'
                : ($this->type === 'izin' ? 'Lampiran Surat' : ($this->type === 'reimbursement' ? 'Nota dari Karyawan' : 'Lampiran Pengajuan')),
        ];
    }

    public function render(): View
    {
        return view('livewire.owner.submission.index');
    }
}
