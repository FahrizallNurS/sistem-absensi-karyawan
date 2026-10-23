<?php

use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use App\Support\Mock\EmployeeData;

new #[Layout('layouts::admin', [
    'title' => 'Beranda | Presensi Pintar'
])] class extends Component {

    use WithPagination;

    private const PER_PAGE = 5;

    #[Computed]
    public function activeEmployees(): int
    {
        return EmployeeData::activeCount();
    }

    // Sumber data dummy seluruh pengajuan pending.
    #[Computed]
    public function pendingData(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'Eko Prasetyo',
                'initials' => 'EP',
                'role' => 'HR & GA - People Ops',
                'type' => 'cuti',
                'date' => '2026-10-22',
            ],
            [
                'id' => 2,
                'name' => 'Anita Wijaya',
                'initials' => 'AW',
                'role' => 'Finance - Payroll Specialist',
                'type' => 'reimbursement',
                'date' => '2026-10-21',
            ],
            [
                'id' => 3,
                'name' => 'Dimas Pratama',
                'initials' => 'DP',
                'role' => 'Operations - System Support',
                'type' => 'lembur',
                'date' => '2026-10-20',
            ],
            [
                'id' => 4,
                'name' => 'Siti Rahmawati',
                'initials' => 'SR',
                'role' => 'Marketing - Brand Specialist',
                'type' => 'izin',
                'date' => '2026-10-19',
            ],
            [
                'id' => 5,
                'name' => 'Budi Santoso',
                'initials' => 'BS',
                'role' => 'Engineering - Full-stack Lead',
                'type' => 'cuti',
                'date' => '2026-10-18',
            ],
            [
                'id' => 6,
                'name' => 'Nisa Fajar',
                'initials' => 'NF',
                'role' => 'IT - Technical Support',
                'type' => 'lembur',
                'date' => '2026-10-17',
            ],
            [
                'id' => 7,
                'name' => 'Rangga Putra',
                'initials' => 'RP',
                'role' => 'Administration - Staff',
                'type' => 'izin',
                'date' => '2026-10-16',
            ],
            [
                'id' => 8,
                'name' => 'Ayu Lestari',
                'initials' => 'AL',
                'role' => 'Finance - Accounting',
                'type' => 'lembur',
                'date' => '2026-10-15',
            ],
            [
                'id' => 9,
                'name' => 'Farhan Aditya',
                'initials' => 'FA',
                'role' => 'Operations - Supervisor',
                'type' => 'reimbursement',
                'date' => '2026-10-14',
            ],
            [
                'id' => 10,
                'name' => 'Andra Kurnia',
                'initials' => 'AK',
                'role' => 'Marketing - Staff',
                'type' => 'izin',
                'date' => '2026-10-13',
            ],
            [
                'id' => 11,
                'name' => 'Mila Savitri',
                'initials' => 'MS',
                'role' => 'HR - Recruitment',
                'type' => 'lembur',
                'date' => '2026-10-12',
            ],
            [
                'id' => 12,
                'name' => 'Yoga Saputra',
                'initials' => 'YS',
                'role' => 'IT - Infrastructure',
                'type' => 'lembur',
                'date' => '2026-10-11',
            ],
        ];
    }

    // Total seluruh pengajuan yang menunggu.
    #[Computed]
    public function totalPending(): int
    {
        return count($this->pendingData);
    }

    // Menghitung jumlah pending berdasarkan jenis.
    #[Computed]
    public function pendingCounts(): array
    {
        return array_count_values(
            array_column($this->pendingData, 'type')
        );
    }

    // Membagi pengajuan menjadi 5 data per halaman.
    #[Computed]
    public function pendingRequests(): LengthAwarePaginator
    {
        $requests = $this->pendingData;
        $page = $this->getPage();

        return new LengthAwarePaginator(
            array_slice(
                $requests,
                ($page - 1) * self::PER_PAGE,
                self::PER_PAGE
            ),
            count($requests),
            self::PER_PAGE,
            $page,
            [
                'path' => route('admin.dashboard'),
                'pageName' => 'page',
            ]
        );
    }
};

?>

<div class="mx-auto w-full max-w-[1440px] px-6 py-6 xl:px-8">

    {{-- Welcome Banner --}}
    <section
        aria-labelledby="welcome-title"
        class="rounded-2xl bg-gradient-to-r from-blue-700 via-blue-800 to-blue-600 px-6 py-8 text-white shadow-sm"
    >
        <h1
            id="welcome-title"
            class="text-3xl font-bold tracking-tight"
        >
            Halo, Admin! 👋
        </h1>

        <p class="mt-2 text-sm text-blue-50">
            <span class="font-semibold">
                {{ $this->totalPending }}
            </span>
            pengajuan menunggu persetujuan Anda.
        </p>
    </section>

    {{-- Ringkasan Operasional --}}
    <section
        aria-labelledby="operational-title"
        class="mt-12"
    >
        <div class="flex items-center justify-between gap-6">

            <div>
                <h2
                    id="operational-title"
                    class="text-2xl font-bold tracking-tight text-slate-900"
                >
                    Ringkasan Operasional
                </h2>

                <p class="mt-1 text-sm text-slate-600">
                    Data karyawan aktif dan status pengajuan terkini.
                </p>
            </div>

            <button
                type="button"
                disabled
                title="Fitur Tambah Karyawan belum tersedia"
                class="inline-flex shrink-0 cursor-not-allowed items-center gap-2 rounded-xl bg-blue-800 px-4 py-2.5 text-sm font-semibold text-white opacity-65"
            >
                <x-ui.icon name="user-plus" class="h-4 w-4" />
                Tambah Karyawan
            </button>
        </div>

        {{-- Summary Cards --}}
        <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">

            <x-ui.summary-card
                label="Karyawan Aktif"
                :value="$this->activeEmployees"
                description="Karyawan aktif terdaftar"
                icon="users"
                tone="white"
            />

            <x-ui.summary-card
                label="IZIN"
                :value="$this->pendingCounts['izin'] ?? 0"
                description="Menunggu persetujuan"
                icon="calendar"
                tone="purple"
            />

            <x-ui.summary-card
                label="CUTI"
                :value="$this->pendingCounts['cuti'] ?? 0"
                description="Menunggu persetujuan"
                icon="calendar-check"
                tone="green"
            />

            <x-ui.summary-card
                label="LEMBUR"
                :value="$this->pendingCounts['lembur'] ?? 0"
                description="Menunggu persetujuan"
                icon="clock"
                tone="orange"
            />

            <x-ui.summary-card
                label="REIMBURSEMENT"
                :value="$this->pendingCounts['reimbursement'] ?? 0"
                description="Menunggu persetujuan"
                icon="receipt"
                tone="rose"
            />

        </div>
    </section>

    {{-- Tabel Pengajuan --}}
    <section
        id="pending-requests"
        aria-labelledby="pending-requests-title"
        class="mt-10 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
    >
        <h2 id="pending-requests-title" class="sr-only">
            Daftar Pengajuan Menunggu
        </h2>

        <x-ui.table>
            <thead class="bg-blue-50/70">
                <tr class="text-[11px] font-semibold uppercase tracking-wide text-slate-600">
                    <th scope="col" class="px-6 py-5">
                        Karyawan
                    </th>
                    <th scope="col" class="px-6 py-5">
                        Jenis Pengajuan
                    </th>
                    <th scope="col" class="px-6 py-5">
                        Tanggal Diajukan
                    </th>
                    <th scope="col" class="px-6 py-5 text-center">
                        Aksi
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse ($this->pendingRequests as $request)
                    <tr
                        wire:key="request-{{ $request['id'] }}"
                        class="odd:bg-white even:bg-slate-50/80"
                    >
                        {{-- Identitas Karyawan --}}
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">
                                    {{ $request['initials'] }}
                                </div>

                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-900">
                                        {{ $request['name'] }}
                                    </p>

                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $request['role'] }}
                                    </p>
                                </div>
                            </div>
                        </td>

                        {{-- Jenis Pengajuan --}}
                        <td class="px-6 py-4 text-sm font-medium text-slate-800">
                            {{ ucfirst($request['type']) }}
                        </td>

                        {{-- Tanggal Pengajuan --}}
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2 text-sm text-slate-600">
                                <x-ui.icon name="calendar" class="h-4 w-4" />

                                <time datetime="{{ $request['date'] }}">
                                    {{ \Carbon\CarbonImmutable::parse($request['date'])->locale('id')->translatedFormat('d M Y') }}
                                </time>
                            </div>
                        </td>

                        {{-- Aksi --}}
                        <td class="px-6 py-4 text-center">
                            <button
                                type="button"
                                disabled
                                title="Halaman tinjau belum tersedia"
                                class="cursor-not-allowed rounded-xl bg-blue-100 px-4 py-2 text-xs font-semibold text-blue-700 opacity-65"
                            >
                                Tinjau
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td
                            colspan="4"
                            class="px-6 py-12 text-center text-sm text-slate-500"
                        >
                            Tidak ada pengajuan yang menunggu persetujuan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>

        {{-- Pagination Reusable --}}
        {{ $this->pendingRequests->links('components.ui.pagination') }}

    </section>

</div>