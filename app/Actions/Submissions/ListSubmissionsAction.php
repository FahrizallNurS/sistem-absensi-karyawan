<?php

namespace App\Actions\Submissions;

use App\Enums\JenisPengajuan;
use App\Enums\StatusPengajuan;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class ListSubmissionsAction
{
    private const array TYPE_TABLES = [
        'pengajuan_cuti',
        'pengajuan_izin',
        'pengajuan_lembur',
        'pengajuan_reimbursement',
    ];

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

        $query = DB::query()
            ->fromSub($this->submissionUnion(), 'submissions')
            ->join('karyawan', 'karyawan.id', '=', 'submissions.karyawan_id')
            ->join('users', 'users.id', '=', 'karyawan.users_id')
            ->whereNull('karyawan.deleted_at')
            ->whereNull('users.deleted_at')
            ->select([
                'submissions.id',
                'submissions.karyawan_id',
                'submissions.jenis',
                'submissions.status',
                'submissions.created_at',
                'submissions.purpose',
                'submissions.start_date',
                'submissions.end_date',
                'users.nama',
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
        $count = 0;

        foreach (self::TYPE_TABLES as $table) {
            $count += DB::table($table)
                ->where('status', StatusPengajuan::Pending->value)
                ->count();
        }

        return $count;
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
        $table = match ($type) {
            JenisPengajuan::Cuti => 'pengajuan_cuti',
            JenisPengajuan::Izin => 'pengajuan_izin',
            JenisPengajuan::Lembur => 'pengajuan_lembur',
            JenisPengajuan::Reimbursement => 'pengajuan_reimbursement',
        };

        $fields = match ($type) {
            JenisPengajuan::Izin => 'jenis_izin as purpose, tanggal_mulai as start_date, tanggal_selesai as end_date',
            JenisPengajuan::Cuti => 'jenis_cuti as purpose, tanggal_mulai as start_date, tanggal_selesai as end_date',
            JenisPengajuan::Lembur => 'alasan_lembur as purpose, tanggal_lembur as start_date, tanggal_lembur as end_date',
            JenisPengajuan::Reimbursement => 'keperluan_pengeluaran as purpose, tanggal_transaksi as start_date, tanggal_transaksi as end_date',
        };

        return DB::table($table)->selectRaw(
            "'{$type->value}' as jenis, id, karyawan_id, status, created_at, {$fields}"
        );
    }

    /**
     * @return array{
     *     id: int,
     *     employee_id: int,
     *     employee_code: string,
     *     name: string,
     *     initials: string,
     *     position: string,
     *     type: string,
     *     type_label: string,
     *     submitted_at: string,
     *     status: string,
     *     purpose: string,
     *     start_date: string,
     *     end_date: string,
     *     rejection_reason: null,
     *     detail: null
     * }
     */
    private function mapRow(object $row): array
    {
        $name = trim((string) $row->nama);
        $type = JenisPengajuan::from($row->jenis);
        $status = StatusPengajuan::fromDatabase($row->status);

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
            'type' => $type->value,
            'type_label' => $type->label(),
            'submitted_at' => CarbonImmutable::parse($row->created_at)
                ->toIso8601String(),
            'status' => $status?->key() ?? 'menunggu',
            'purpose' => (string) $row->purpose,
            'start_date' => (string) $row->start_date,
            'end_date' => (string) $row->end_date,
            'rejection_reason' => null,
            'detail' => null,
        ];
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
