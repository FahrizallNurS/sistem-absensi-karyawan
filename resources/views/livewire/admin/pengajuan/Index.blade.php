<div>
    @php
        $statusTones = [
            'menunggu' => 'warning',
            'disetujui' => 'success',
            'ditolak' => 'danger',
        ];
    @endphp

    {{-- Breadcrumb --}}
    <x-ui.breadcrumb :items="[
        ['label' => 'Pengajuan'],
        ['label' => 'Manajemen Pengajuan'],
    ]" />

    {{-- Header --}}
    <header class="mt-4">
        <h1
            class="text-2xl font-bold
                   tracking-tight text-slate-900"
        >
            Manajemen Pengajuan
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Tinjau dan kelola pengajuan karyawan.
        </p>
    </header>

    {{-- Status Tabs --}}
    <x-pengajuan.status-tabs
        :status="$status"
        :pending-count="$pendingCount"
    />

    {{-- Search dan Filter --}}
    <x-pengajuan.filters
        :jenis="$jenis"
        :start-date="$startDate"
        :end-date="$endDate"
        :sort="$sort"
        :has-active-filters="$hasActiveFilters"
    />

    {{-- Tabel Pengajuan --}}
    <section
        id="submission-list"
        aria-label="Daftar pengajuan karyawan"
        class="mt-6 overflow-hidden rounded-2xl
               border border-slate-200 bg-white shadow-sm"
    >
        <x-ui.table>
            <thead class="bg-slate-50/70">
                <tr
                    class="text-[11px] font-semibold
                           uppercase tracking-wide
                           text-slate-400"
                >
                    <th scope="col" class="px-6 py-4">
                        Karyawan
                    </th>

                    <th scope="col" class="px-6 py-4">
                        Jenis Pengajuan
                    </th>

                    <th scope="col" class="px-6 py-4">
                        Tanggal Diajukan
                    </th>

                    <th scope="col" class="px-6 py-4">
                        Status
                    </th>

                    <th
                        scope="col"
                        class="px-6 py-4 text-center"
                    >
                        Aksi
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">
                @forelse ($submissions as $submission)
                    <tr
                        wire:key="submission-{{ $submission['type'] }}-{{ $submission['id'] }}"
                        class="transition-colors
                               hover:bg-slate-50"
                    >
                        {{-- Identitas Karyawan --}}
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <span
                                    class="flex h-10 w-10
                                           shrink-0 items-center
                                           justify-center
                                           rounded-full bg-blue-100
                                           text-xs font-bold
                                           text-blue-700"
                                    aria-hidden="true"
                                >
                                    {{ $submission['initials'] }}
                                </span>

                                <div class="min-w-0">
                                    <p
                                        class="font-semibold
                                               text-slate-900"
                                    >
                                        {{ $submission['name'] }}
                                    </p>

                                    <p
                                        class="mt-1 text-xs
                                               text-slate-400"
                                    >
                                        ID: #{{ $submission['employee_code'] }}
                                    </p>
                                </div>
                            </div>
                        </td>

                        {{-- Jenis Pengajuan --}}
                        <td
                            class="px-6 py-4 text-sm
                                   font-semibold text-slate-800"
                        >
                            {{ $submission['type_label'] }}
                        </td>

                        {{-- Tanggal Pengajuan --}}
                        <td
                            class="px-6 py-4 text-sm
                                   text-slate-600"
                        >
                            <time
                                datetime="{{ $submission['submitted_at'] }}"
                            >
                                {{ \Carbon\CarbonImmutable::parse(
                                    $submission['submitted_at']
                                )->locale('id')->translatedFormat('d M Y') }}
                            </time>

                            <p class="mt-1 text-xs text-slate-400">
                                {{ \Carbon\CarbonImmutable::parse(
                                    $submission['submitted_at']
                                )->format('H:i') }} WIB
                            </p>
                        </td>

                        {{-- Status --}}
                        <td class="px-6 py-4">
                            <x-ui.badge
                                :tone="$statusTones[$submission['status']] ?? 'neutral'"
                            >
                                {{ ucfirst($submission['status']) }}
                            </x-ui.badge>
                        </td>
                        
                        {{-- Aksi --}}                   
                        <td class="px-6 py-4 text-center">
                            <x-pengajuan.review-button
                                :submission="$submission"
                            />
                        </td>

                    </tr>

                @empty
                    <tr>
                        <td
                            colspan="5"
                            class="px-6 py-14 text-center"
                        >
                            <p
                                class="font-semibold
                                       text-slate-700"
                            >
                                Pengajuan tidak ditemukan
                            </p>

                            <p
                                class="mt-1 text-sm
                                       text-slate-500"
                            >
                                Coba ubah kata kunci, kategori,
                                rentang tanggal, atau tab status.
                            </p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>

        {{-- Pagination Existing --}}
        {{ $submissions->links(
            'components.ui.pagination'
        ) }}
    </section>
</div>
