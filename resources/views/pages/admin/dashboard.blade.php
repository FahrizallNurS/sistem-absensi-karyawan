<?php

use Illuminate\Pagination\LengthAwarePaginator;
use App\Support\ArrayPagination;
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
        // Pengajuan tetap dummy; identitas pemohonnya dari EmployeeData.
        $requests = [
            [40, 'cuti', '2026-10-22'],
            [41, 'reimbursement', '2026-10-21'],
            [42, 'lembur', '2026-10-20'],
            [43, 'izin', '2026-10-19'],
            [44, 'cuti', '2026-10-18'],
            [39, 'lembur', '2026-10-17'],
            [38, 'izin', '2026-10-16'],
            [37, 'lembur', '2026-10-15'],
            [36, 'reimbursement', '2026-10-14'],
            [35, 'izin', '2026-10-13'],
            [34, 'lembur', '2026-10-12'],
            [33, 'lembur', '2026-10-11'],
        ];

        $employees = array_column(EmployeeData::all(), null, 'id');
        $pending = [];

        foreach ($requests as [$id, $type, $date]) {
            $employee = $employees[$id] ?? null;

            if ($employee === null) {
                continue;
            }

            $names = preg_split('/\s+/u', trim($employee['name']));
            $initials = mb_strtoupper(implode('', array_map(
                static fn (string $name): string => mb_substr($name, 0, 1),
                array_slice($names, 0, 2)
            )));

            $pending[] = [
                'id' => $id,
                'name' => $employee['name'],
                'initials' => $initials,
                'role' => $employee['position'],
                'type' => $type,
                'date' => $date,
            ];
        }

        return $pending;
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
        return ArrayPagination::make(
            $this->pendingData,
            $this->getPage(),
            self::PER_PAGE,
            route('admin.dashboard')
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

            <x-ui.button variant="dark" :href="route('admin.karyawan.create')" class="shrink-0 rounded-xl">
                <x-ui.icon name="user-plus" class="h-4 w-4" />
                Tambah Karyawan
            </x-ui.button>
        </div>

        {{-- Summary Cards --}}
        <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">

            <x-ui.summary-card
                label="Karyawan Aktif"
                :href="route('admin.karyawan.index')"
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