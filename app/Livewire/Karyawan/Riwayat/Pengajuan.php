<?php

namespace App\Livewire\Karyawan\Riwayat;

use App\Actions\Submissions\FindSubmissionAction;
use App\Actions\Submissions\GetEmployeeSubmissionHistoryAction;
use App\Enums\AttachmentKind;
use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Livewire\Concerns\WithMonthFilter;
use App\Livewire\Concerns\WithStatusFilter;
use App\Support\Pagination\ArrayPagination;
use App\Support\Pagination\TablePagination;
use App\Support\Submissions\SubmissionAttachmentStorage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Pengajuan extends Component
{
    use WithMonthFilter;
    use WithPagination;
    use WithStatusFilter;

    private const SORT_NEWEST = 'terbaru';

    private const SORT_OLDEST = 'terlama';

    private const SORT_OPTIONS = [
        self::SORT_NEWEST => 'Terbaru',
        self::SORT_OLDEST => 'Terlama',
    ];

    /** Kunci lampiran pada detail FindSubmissionAction => label di sheet detail. */
    private const ATTACHMENT_LABELS = [
        'attachment' => 'Lampiran',
        'receipt' => 'Bukti pengeluaran',
        'transfer_proof' => 'Bukti transfer',
    ];

    /** Filter jenis pengajuan yang berlaku (izin, cuti, lembur, reimbursement). */
    #[Url(except: '')]
    public string $jenis = '';

    /** Draf form filter (belum berlaku). */
    public string $filterMonth = '';

    public string $filterStatus = '';

    public string $filterJenis = '';

    #[Url(except: 'terbaru')]
    public string $sort = self::SORT_NEWEST;

    /** Pengajuan yang sedang dibuka di sheet detail. */
    public ?string $detailType = null;

    public ?int $detailId = null;

    public function mount(): void
    {
        $this->normalizeFilters();
        $this->normalizeSort();
        $this->syncFilterInputs();
    }

    public function applyFilters(): void
    {
        $this->month = $this->filterMonth;
        $this->status = $this->filterStatus;
        $this->jenis = $this->filterJenis;

        $this->normalizeFilters();
        $this->syncFilterInputs();
        $this->closeDetail();
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->month = '';
        $this->status = '';
        $this->jenis = '';
        $this->sort = self::SORT_NEWEST;

        $this->normalizeFilters();
        $this->syncFilterInputs();
        $this->closeDetail();
        $this->resetPage();
    }

    public function updatedSort(): void
    {
        $this->normalizeSort();
        $this->resetPage();
    }

    public function openDetail(string $type, int $id): void
    {
        $this->detailType = JenisPengajuan::fromKey($type)?->value;
        $this->detailId = $this->detailType !== null ? $id : null;
    }

    public function closeDetail(): void
    {
        $this->detailType = null;
        $this->detailId = null;
    }

    /**
     * @return array{rows: list<array<string, mixed>>, summary: array<string, int>}
     */
    #[Computed]
    public function history(): array
    {
        return app(GetEmployeeSubmissionHistoryAction::class)->execute(
            Auth::user(),
            $this->selectedMonth(),
        );
    }

    /**
     * Detail yang dibuka. Selalu dibatasi ke karyawan yang sedang login,
     * sehingga ID milik orang lain tidak akan ditemukan.
     *
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function detail(): ?array
    {
        $type = JenisPengajuan::fromKey($this->detailType);
        $karyawanId = Auth::user()?->karyawan?->id;

        if ($type === null || $this->detailId === null || $karyawanId === null) {
            return null;
        }

        $submission = app(FindSubmissionAction::class)->execute($type, $this->detailId, $karyawanId);

        return $submission === null ? null : $this->presentDetail($submission);
    }

    public function render(): View
    {
        $rows = $this->filterByStatus(collect($this->history['rows']));

        if ($this->activeJenis() !== '') {
            $rows = $rows->where('type', $this->activeJenis());
        }

        $rows = $this->sort === self::SORT_OLDEST
            ? $rows->sortBy('submitted_iso')
            : $rows->sortByDesc('submitted_iso');

        return view('livewire.karyawan.riwayat.pengajuan', [
            'periodLabel' => $this->selectedMonth()->locale('id')->translatedFormat('F Y'),
            'summary' => $this->history['summary'],
            'records' => ArrayPagination::make(
                $rows->values()->all(),
                $this->getPage(),
                TablePagination::PER_PAGE,
                request()->url(),
            ),
            'detail' => $this->detail,
            'statusOptions' => $this->statusOptions(),
            'jenisOptions' => $this->jenisOptions(),
            'sortOptions' => self::SORT_OPTIONS,
            'hasActiveFilters' => $this->hasActiveFilters(),
        ]);
    }

    /** @return array<string, string> kunci status => label */
    protected function statusOptions(): array
    {
        return collect(StatusPengajuan::cases())
            ->mapWithKeys(static fn (StatusPengajuan $status): array => [
                $status->key() => $status->label(),
            ])
            ->all();
    }

    /** @return array<string, string> kunci jenis => label */
    protected function jenisOptions(): array
    {
        return collect(JenisPengajuan::cases())
            ->mapWithKeys(static fn (JenisPengajuan $jenis): array => [
                $jenis->value => $jenis->label(),
            ])
            ->all();
    }

    /** Menimpa trait: filter aktif = status atau jenis terisi. */
    protected function hasActiveFilters(): bool
    {
        return $this->activeStatus() !== '' || $this->activeJenis() !== '';
    }

    private function activeJenis(): string
    {
        return JenisPengajuan::fromKey($this->jenis)?->value ?? '';
    }

    private function normalizeFilters(): void
    {
        $this->normalizeMonth();
        $this->status = $this->activeStatus();
        $this->jenis = $this->activeJenis();
    }

    private function normalizeSort(): void
    {
        if (! array_key_exists($this->sort, self::SORT_OPTIONS)) {
            $this->sort = self::SORT_NEWEST;
        }
    }

    private function syncFilterInputs(): void
    {
        $this->filterMonth = $this->selectedMonth()->format('Y-m');
        $this->filterStatus = $this->status;
        $this->filterJenis = $this->jenis;
    }

    /**
     * Ubah hasil FindSubmissionAction menjadi data siap tampil untuk sheet detail.
     *
     * @param  array<string, mixed>  $submission
     * @return array<string, mixed>
     */
    private function presentDetail(array $submission): array
    {
        $d = $submission['detail'];

        $fields = match ($submission['type']) {
            'cuti', 'izin' => [
                [
                    'label' => $submission['type'] === 'cuti' ? 'Jenis cuti' : 'Jenis izin',
                    'value' => $d['purpose'],
                ],
                ['label' => 'Tanggal', 'value' => $this->period($d['start_date'], $d['end_date'])],
                ['label' => 'Keterangan', 'value' => filled($d['reason']) ? $d['reason'] : '—'],
            ],
            'lembur' => [
                ['label' => 'Tanggal', 'value' => $this->date($d['date'])],
                ['label' => 'Waktu', 'value' => $d['start_time_label'].' – '.$d['end_time_label']],
                ['label' => 'Durasi', 'value' => $d['duration_label']],
                ['label' => 'Alasan', 'value' => filled($d['reason']) ? $d['reason'] : '—'],
            ],
            default => array_values(array_filter([
                ['label' => 'Tanggal transaksi', 'value' => $this->date($d['expense_date'])],
                ['label' => 'Nominal', 'value' => $d['amount_label']],
                ['label' => 'Keperluan', 'value' => filled($d['purpose']) ? $d['purpose'] : '—'],
                filled($d['transfer_note'] ?? null)
                    ? ['label' => 'Catatan admin', 'value' => $d['transfer_note']]
                    : null,
            ])),
        };

        return [
            'type_label' => $submission['type_label'],
            'status' => $submission['status'],
            'submitted_label' => $this->dateTime($submission['submitted_at']),
            'processed_label' => $this->dateTime($submission['processed_at']),
            'rejection_reason' => $submission['rejection_reason'],
            'fields' => $fields,
            'attachments' => $this->presentAttachments($d),
        ];
    }

    /**
     * Lampiran nyata milik pengajuan (dari kolom path di database), lengkap dengan
     * jenis file dan ketersediaan berkasnya di penyimpanan.
     *
     * @param  array<string, mixed>  $detail
     * @return list<array{label: string, name: string, url: string, kind: string, available: bool}>
     */
    private function presentAttachments(array $detail): array
    {
        $storage = app(SubmissionAttachmentStorage::class);

        return collect(self::ATTACHMENT_LABELS)
            ->filter(fn (string $label, string $key): bool => isset($detail[$key]))
            ->map(fn (string $label, string $key): array => [
                'label' => $label,
                'name' => $detail[$key]['name'],
                'url' => $detail[$key]['path'],
                'kind' => AttachmentKind::fromFilename($detail[$key]['name'])->value,
                'available' => $storage->exists($detail[$key]['disk_path']),
            ])
            ->values()
            ->all();
    }

    private function date(?string $value): string
    {
        return blank($value)
            ? '—'
            : CarbonImmutable::parse($value)->locale('id')->translatedFormat('l, d F Y');
    }

    private function period(?string $start, ?string $end): string
    {
        return $start === $end
            ? $this->date($start)
            : $this->date($start).' – '.$this->date($end);
    }

    private function dateTime(?string $iso): ?string
    {
        return blank($iso)
            ? null
            : CarbonImmutable::parse($iso)
                ->setTimezone(config('attendance.mobile.timezone'))
                ->locale('id')
                ->translatedFormat('d F Y, H:i');
    }
}