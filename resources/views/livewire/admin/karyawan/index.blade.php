<div class="mx-auto w-full max-w-[1440px] px-6 py-8 xl:px-8">

    {{-- Breadcrumb --}}
    <x-ui.breadcrumb
        class="mb-7"
        :items="[
            ['label' => 'Karyawan'],
            ['label' => 'Manajemen Karyawan'],
        ]"
    />

    {{-- Page Heading --}}
    <div class="mb-8 flex items-center justify-between gap-6">

        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                Manajemen Karyawan
            </h1>

            <p class="mt-1 text-sm text-slate-500">
                Kelola informasi dan status karyawan yang terdaftar.
            </p>
        </div>

        {{-- Tambah Karyawan: belum tersedia --}}
        <x-ui.button
            variant="primary"
            :disabled="true"
            title="Halaman Tambah Karyawan belum tersedia"
        >
            <x-ui.icon name="user-plus" class="h-4 w-4" />
            Tambah Karyawan
        </x-ui.button>

    </div>

    {{-- Search dan Filter --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">

        {{-- Search --}}
        <div class="relative w-full max-w-sm">

            <label for="employee-search" class="sr-only">
                Cari nama karyawan
            </label>

            <x-ui.icon
                name="search"
                class="pointer-events-none absolute left-4 top-1/2
                       h-4 w-4 -translate-y-1/2 text-slate-400"
            />

            <input
                id="employee-search"
                type="search"
                wire:model.live.debounce.350ms="search"
                placeholder="Cari nama karyawan..."
                autocomplete="off"
                class="w-full rounded-xl border border-slate-200
                       bg-white py-3 pl-11 pr-4 text-sm
                       text-slate-800 outline-none transition
                       placeholder:text-slate-400
                       focus:border-blue-500 focus:ring-2
                       focus:ring-blue-100"
            />
        </div>

        {{-- Segmented Filter --}}
        <div
            role="group"
            aria-label="Filter status karyawan"
            class="inline-flex items-center gap-1 rounded-xl
                   border border-slate-200 bg-slate-100 p-1"
        >
            @foreach ([
                'semua' => 'Semua',
                'aktif' => 'Aktif',
                'nonaktif' => 'Nonaktif',
            ] as $value => $label)

                <button
                    type="button"
                    wire:key="filter-{{ $value }}"
                    wire:click="setStatus('{{ $value }}')"
                    aria-pressed="{{ $status === $value ? 'true' : 'false' }}"
                    class="rounded-lg px-4 py-2 text-xs font-medium
                           transition-colors
                           focus-visible:outline-2
                           focus-visible:outline-offset-2
                           focus-visible:outline-blue-600
                           data-loading:pointer-events-none
                           data-loading:opacity-60
                           {{ $status === $value
                               ? 'bg-white text-blue-700 shadow-sm'
                               : 'text-slate-600 hover:bg-white/70' }}"
                >
                    {{ $label }}
                </button>

            @endforeach
        </div>

    </div>

    {{-- Loading Indicator --}}
    <div
        wire:loading.delay
        wire:target="search,setStatus,setPage,nextPage,previousPage"
        role="status"
        aria-live="polite"
        class="mb-3 text-right text-xs text-blue-600"
    >
        Memuat data karyawan...
    </div>

    {{-- Employee Table --}}
    <section
        id="employee-list"
        aria-label="Daftar Karyawan"
        class="overflow-hidden rounded-2xl border
               border-slate-200 bg-white shadow-sm"
    >

        <div
            wire:loading.class="opacity-60"
            wire:target="search,setStatus,setPage,nextPage,previousPage"
            class="transition-opacity"
        >

            <x-ui.table>

                {{-- Table Header --}}
                <thead class="bg-slate-50">
                    <tr class="text-xs font-semibold uppercase
                               tracking-wide text-slate-500">

                        <th scope="col" class="px-6 py-5">
                            Karyawan
                        </th>

                        <th scope="col" class="px-6 py-5">
                            Jabatan
                        </th>

                        <th scope="col" class="px-6 py-5">
                            Email
                        </th>

                        <th scope="col" class="px-6 py-5">
                            Status
                        </th>

                        <th scope="col" class="px-6 py-5 text-center">
                            Aksi
                        </th>

                    </tr>
                </thead>

                {{-- Table Body --}}
                <tbody class="divide-y divide-slate-100">

                    @forelse ($employees as $employee)

                        <tr
                            wire:key="employee-{{ $employee['id'] }}"
                            class="transition-colors hover:bg-slate-50"
                        >

                            {{-- Identitas Karyawan --}}
                            <td class="px-6 py-4">

                                <div class="flex items-center gap-3">

                                    {{-- Avatar Inisial --}}
                                    <div
                                        class="flex h-10 w-10 shrink-0
                                               items-center justify-center
                                               rounded-full bg-blue-100
                                               text-sm font-bold text-blue-700"
                                    >
                                        {{ strtoupper(substr($employee['name'], 0, 1)) }}
                                    </div>

                                    <div class="min-w-0">

                                        <p class="font-semibold text-slate-900">
                                            {{ $employee['name'] }}
                                        </p>

                                        <p class="mt-1 text-xs text-slate-400">
                                            ID: {{ $employee['employee_code'] }}
                                        </p>

                                    </div>

                                </div>
                            </td>

                            {{-- Jabatan --}}
                            <td class="px-6 py-4 text-sm text-slate-700">
                                {{ $employee['position'] }}
                            </td>

                            {{-- Email --}}
                            <td class="px-6 py-4 text-sm text-slate-500">
                                {{ $employee['email'] }}
                            </td>

                            {{-- Status --}}
                            <td class="px-6 py-4">

                                @if ($employee['status'] === 'aktif')

                                    <x-ui.badge tone="success">
                                        Aktif
                                    </x-ui.badge>

                                @else

                                    <x-ui.badge tone="neutral">
                                        Nonaktif
                                    </x-ui.badge>

                                @endif

                            </td>

                            {{-- Lihat Detail --}}
                            <td class="px-6 py-4 text-center">

                                <x-ui.button
                                    variant="soft"
                                    size="sm"
                                    :disabled="true"
                                    title="Halaman Detail Karyawan belum tersedia"
                                >
                                    Lihat
                                </x-ui.button>

                            </td>

                        </tr>

                    @empty

                        {{-- Empty State --}}
                        <tr>
                            <td
                                colspan="5"
                                class="px-6 py-14 text-center"
                            >
                                <p class="font-semibold text-slate-700">
                                    Karyawan tidak ditemukan
                                </p>

                                <p class="mt-1 text-sm text-slate-500">
                                    Coba gunakan nama atau filter
                                    status lainnya.
                                </p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </x-ui.table>

        </div>

        {{-- Reusable Pagination --}}
        {{ $employees->links(
            'components.ui.pagination',
            ['scrollTo' => '#employee-list']
        ) }}

    </section>

</div>
