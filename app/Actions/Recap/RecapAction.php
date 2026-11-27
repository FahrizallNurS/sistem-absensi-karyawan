<?php

namespace App\Actions\Recap;

use App\Models\Karyawan;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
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
        $employees = $this->employees($search, $period)->paginate($perPage);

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
        $employees = $this->employees($search, $period)->get();

        return $employees->map(
            $this->rowResolver($employees->modelKeys(), $period),
        );
    }

    /**
     * Tanggal pendaftaran paling akhir yang masih ikut dihitung untuk $period.
     * Karyawan baru tampil sejak tanggal pendaftarannya, bukan sebelumnya.
     */
    abstract protected function registrationCutoff(CarbonImmutable $period): CarbonImmutable;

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

    /**
     * Pembatasan tambahan daftar karyawan untuk $period.
     * Default: tanpa pembatasan; override bila rekap hanya memuat sebagian karyawan.
     *
     * @param  Builder<Karyawan>  $employees
     */
    protected function constrainEmployees(Builder $employees, CarbonImmutable $period): void
    {
    }

    /**
     * @return Builder<Karyawan>
     */
    private function employees(string $search, CarbonImmutable $period): Builder
    {
        $employees = Karyawan::query()
            ->forRecap($search)
            ->registeredOnOrBefore($this->registrationCutoff($period));

        $this->constrainEmployees($employees, $period);

        return $employees;
    }
}