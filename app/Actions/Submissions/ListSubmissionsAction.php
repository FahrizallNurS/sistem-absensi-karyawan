<?php

namespace App\Actions\Submissions;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use App\Support\Attendance\OvertimeWindow;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class ListSubmissionsAction
{
    public function execute(
        string $search = '',
        string $status = 'semua',
        string $type = 'semua',
        string $startDate = '',
        string $endDate = '',
        string $sort = 'terlama',
        ?int $perPage = null,
        ?int $karyawanId = null,
    ): LengthAwarePaginator {
        $perPage = max(
            1,
            min(
                $perPage ?? (int) config('submission.per_page_default'),
                (int) config('submission.per_page_max'),
            ),
        );

        $query = $this->baseQuery()->select([
            'submissions.id',
            'submissions.karyawan_id',
            'submissions.jenis',
            'submissions.status',
            'submissions.created_at',
            'submissions.rejection_reason',
            'submissions.purpose',
            'submissions.keterangan', 
            'submissions.start_date',
            'submissions.end_date',
            'submissions.start_time',
            'submissions.end_time',
            'users.nama',
            'users.profil_foto_path',
            'karyawan.jabatan',
        ]);

        if ($karyawanId !== null) {
            $query->where('submissions.karyawan_id', $karyawanId);
        }

        $keyword = trim($search);

        if ($keyword !== '') {
            $employeeId = $this->employeeIdFromKeyword($keyword);

            $query->where(function (Builder $query) use ($keyword, $employeeId): void {
                $query->where('users.nama', 'like', '%'.$keyword.'%');

                if ($employeeId !== null) {
                    $query->orWhere('karyawan.id', $employeeId);
                }
            });
        }

        $statusFilter = StatusPengajuan::fromKey($status);

        if ($statusFilter !== null) {
            $query->where('submissions.status', $statusFilter->value);
        }

        $typeFilter = JenisPengajuan::fromKey($type);

        if ($typeFilter !== null) {
            $query->where('submissions.jenis', $typeFilter->value);
        }

        if ($this->isDate($startDate)) {
            $query->whereDate('submissions.created_at', '>=', $startDate);
        }

        if ($this->isDate($endDate)) {
            $query->whereDate('submissions.created_at', '<=', $endDate);
        }

        $direction = $sort === 'terbaru' ? 'desc' : 'asc';

        $query
            ->orderBy('submissions.created_at', $direction)
            ->orderBy('submissions.id', $direction);

        return $query
            ->paginate($perPage)
            ->through(fn (object $row): array => $this->mapRow($row));
    }

    public function pendingCount(): int
    {
        return array_sum($this->pendingCountsByType());
    }

    public function pendingCountsByType(): array
    {
        $totals = $this->baseQuery()
            ->where('submissions.status', StatusPengajuan::Pending->value)
            ->groupBy('submissions.jenis')
            ->selectRaw('submissions.jenis, COUNT(*) as total')
            ->pluck('total', 'jenis');

        return collect(JenisPengajuan::cases())
            ->mapWithKeys(static fn (JenisPengajuan $type): array => [
                $type->value => (int) ($totals[$type->value] ?? 0),
            ])
            ->all();
    }

    private function baseQuery(): Builder
    {
        return DB::query()
            ->fromSub($this->submissionUnion(), 'submissions')
            ->join('karyawan', 'karyawan.id', '=', 'submissions.karyawan_id')
            ->join('users', 'users.id', '=', 'karyawan.users_id')
            ->whereNull('karyawan.deleted_at')
            ->whereNull('users.deleted_at');
    }

    private function submissionUnion(): Builder
    {
        $queries = array_map(
            fn (JenisPengajuan $type): Builder => $this->typeQuery($type),
            JenisPengajuan::cases(),
        );

        $union = array_shift($queries);

        foreach ($queries as $query) {
            $union->unionAll($query);
        }

        return $union;
    }

    private function typeQuery(JenisPengajuan $type): Builder
    {
        [$table, $purpose, $keterangan, $start, $end] = match ($type) {
            JenisPengajuan::Cuti => [
                'pengajuan_cuti',
                "COALESCE(jenis_cuti, 'Cuti')",
                'keterangan',
                'tanggal_mulai',
                'tanggal_selesai',
            ],
            JenisPengajuan::Izin => [
                'pengajuan_izin',
                "COALESCE(jenis_izin, 'Izin')",
                'keterangan',
                'tanggal_mulai',
                'tanggal_selesai',
            ],
            JenisPengajuan::Lembur => [
                'pengajuan_lembur',
                "'Lembur'",
                'alasan_lembur',
                'tanggal_lembur',
                'tanggal_lembur',
            ],
            JenisPengajuan::Reimbursement => [
                'pengajuan_reimbursement',
                "'Reimbursement'",
                'keperluan_pengeluaran',
                'tanggal_transaksi',
                'tanggal_transaksi',
            ],
        };

        [$startTime, $endTime] = $type === JenisPengajuan::Lembur
            ? ['jam_mulai', 'jam_selesai']
            : ['NULL', 'NULL'];

        return DB::table($table)->selectRaw(
            "'{$type->value}' as jenis, id, karyawan_id, status, created_at, "
            .'LEFT(alasan_penolakan, 500) as rejection_reason, '
            ."{$purpose} as purpose, {$keterangan} as keterangan, "
            ."{$start} as start_date, {$end} as end_date, "
            ."{$startTime} as start_time, {$endTime} as end_time"
        );
    }

    private function mapRow(object $row): array
    {
        $name = trim((string) $row->nama);
        $type = JenisPengajuan::from($row->jenis);
        $status = StatusPengajuan::fromDatabase($row->status);
        $overtime = $this->overtimeWindow($type, $row);

        return [
            'id' => (int) $row->id,
            'employee_id' => (int) $row->karyawan_id,
            'employee_code' => 'EMP-'.str_pad(
                (string) $row->karyawan_id,
                3,
                '0',
                STR_PAD_LEFT,
            ),
            'name' => $name !== '' ? $name : '-',
            'initials' => $this->initials($name),
            'position' => (string) $row->jabatan,
            'photo_url' => filled($row->profil_foto_path)
                ? asset('storage/'.$row->profil_foto_path)
                : null,
            'type' => $type->value,
            'type_label' => $type->label(),
            'submitted_at' => CarbonImmutable::parse($row->created_at)
                ->toIso8601String(),
            'status' => $status?->key() ?? 'menunggu',
            'rejection_reason' => $row->rejection_reason !== null
                ? (string) $row->rejection_reason
                : null,
            'purpose' => $row->purpose !== null ? (string) $row->purpose : null,
            'keterangan' => $row->keterangan !== null ? (string) $row->keterangan : null,
            'start_date' => $row->start_date !== null ? (string) $row->start_date : null,
            // Lembur yang melewati tengah malam berakhir di hari berikutnya.
            'end_date' => $overtime?->endDate()
                ?? ($row->end_date !== null ? (string) $row->end_date : null),
            'overtime' => $overtime?->toArray(),
            'detail' => null,
        ];
    }

    private function overtimeWindow(JenisPengajuan $type, object $row): ?OvertimeWindow
    {
        if ($type !== JenisPengajuan::Lembur) {
            return null;
        }

        return OvertimeWindow::make(
            (string) $row->start_date,
            (string) $row->start_time,
            (string) $row->end_time,
        );
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/u', $name) ?: [];

        return mb_strtoupper(implode('', array_map(
            static fn (string $part): string => mb_substr($part, 0, 1),
            array_slice($parts, 0, 2),
        )));
    }

    private function employeeIdFromKeyword(string $keyword): ?int
    {
        if (preg_match('/^EMP-?0*(\d+)$/i', $keyword, $matches) === 1) {
            return (int) $matches[1];
        }

        if (ctype_digit($keyword)) {
            return (int) $keyword;
        }

        return null;
    }

    private function isDate(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    }
}