<?php

namespace App\Actions\Recap;

use App\Models\Karyawan;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

abstract class RecapAction
{
    /**
     * Rekap satu halaman untuk tampilan web.
     */
    final public function paginate(
        CarbonImmutable $period,
        string $search,
        int $perPage,
    ): LengthAwarePaginator {
        $employees = Karyawan::query()->forRecap($search)->paginate($perPage);

        return $employees->through(
            $this->rowResolver($employees->modelKeys(), $period),
        );
    }

    /**
     * Seluruh rekap sesuai filter tanpa pagination, untuk export.
     *
     * @return Collection<int, array<string, mixed>>
     */
    final public function all(CarbonImmutable $period, string $search): Collection
    {
        $employees = Karyawan::query()->forRecap($search)->get();

        return $employees->map(
            $this->rowResolver($employees->modelKeys(), $period),
        );
    }

    /**
     * Muat data pendukung seluruh karyawan sekaligus (tanpa N+1), lalu
     * kembalikan fungsi pembentuk baris untuk satu karyawan.
     *
     * @param  array<int, int>  $employeeIds
     * @return Closure(Karyawan): array<string, mixed>
     */
    abstract protected function rowResolver(
        array $employeeIds,
        CarbonImmutable $period,
    ): Closure;
}