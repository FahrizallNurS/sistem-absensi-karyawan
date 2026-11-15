<div class="mx-auto w-full max-w-[1440px] px-6 py-6 xl:px-8">

    @php
        // Urutan kartu = urutan tampil. Key harus sama dengan nilai enum JenisPengajuan.
        $pendingCards = [
            'izin'          => ['icon' => 'calendar',       'tone' => 'purple'],
            'cuti'          => ['icon' => 'calendar-check', 'tone' => 'green'],
            'lembur'        => ['icon' => 'clock',          'tone' => 'orange'],
            'reimbursement' => ['icon' => 'receipt',        'tone' => 'rose'],
        ];
    @endphp

    {{-- Welcome Banner --}}
    <section
        aria-labelledby="welcome-title"
        class="rounded-2xl bg-gradient-to-r
               from-blue-700 via-blue-800 to-blue-600
               px-6 py-8 text-white shadow-sm"
    >
        <h1
            id="welcome-title"
            class="text-3xl font-bold tracking-tight"
        >
            Halo, {{ $this->adminFirstName }}! 👋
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
                    class="text-2xl font-bold tracking-tight
                           text-slate-900"
                >
                    Ringkasan Operasional
                </h2>

                <p class="mt-1 text-sm text-slate-600">
                    Data karyawan aktif dan status
                    pengajuan terkini.
                </p>
            </div>

            <x-ui.button
                variant="dark"
                :href="route('admin.karyawan.create')"
                class="shrink-0 rounded-xl"
            >
                <x-ui.icon
                    name="user-plus"
                    class="h-4 w-4"
                />
                Tambah Karyawan
            </x-ui.button>
        </div>

        {{-- Summary Cards --}}
        <div
            class="mt-8 grid grid-cols-1 gap-4
                   sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5"
        >
            <x-ui.summary-card
                label="Karyawan Aktif"
                :href="route('admin.karyawan.index')"
                :value="$this->activeEmployees"
                description="Karyawan aktif terdaftar"
                icon="users"
                tone="white"
            />

            @foreach ($pendingCards as $key => $card)
                <x-ui.summary-card
                    wire:key="summary-{{ $key }}"
                    :label="mb_strtoupper(\App\Enums\JenisPengajuan::from($key)->label())"
                    :href="route('admin.pengajuan.index', ['jenis' => $key])"
                    :value="$this->pendingCounts[$key] ?? 0"
                    description="Menunggu persetujuan"
                    :icon="$card['icon']"
                    :tone="$card['tone']"
                />
            @endforeach
        </div>
    </section>

    {{-- Tabel Pengajuan --}}
    <section
        id="pending-requests"
        aria-labelledby="pending-requests-title"
        class="mt-12 overflow-hidden rounded-2xl
               border border-slate-200 bg-white shadow-sm"
    >
        {{-- Header Tabel --}}
        <header
            class="flex flex-wrap items-start justify-between
                   gap-x-6 gap-y-4 px-6 py-5"
        >
            <div class="min-w-0">
                <h2
                    id="pending-requests-title"
                    class="text-lg font-bold tracking-tight
                           text-slate-900"
                >
                    Pengajuan Menunggu Persetujuan
                </h2>

                <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">
                    Izin, cuti, lembur, dan reimbursement yang belum
                    diproses, diurutkan dari yang paling lama menunggu.
                </p>
            </div>

            <x-ui.button
                variant="soft"
                size="sm"
                :href="route('admin.pengajuan.index')"
                wire:navigate
                class="shrink-0"
            >
                Lihat Semua
                <x-ui.icon
                    name="arrow-right"
                    class="h-4 w-4"
                />
            </x-ui.button>
        </header>

        <x-ui.table class="border-t border-slate-200">
            <thead class="bg-blue-50/70">
                <tr
                    class="text-[11px] font-semibold
                           uppercase tracking-wide
                           text-slate-600"
                >
                    <th scope="col" class="px-6 py-5">
                        Karyawan
                    </th>

                    <th scope="col" class="px-6 py-5">
                        Jenis Pengajuan
                    </th>

                    <th scope="col" class="px-6 py-5">
                        Tanggal Diajukan
                    </th>

                    <th
                        scope="col"
                        class="px-6 py-5 text-center"
                    >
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
                                <x-ui.avatar
                                    :name="$request['name']"
                                    :src="$request['photo_url'] ?? null"
                                />

                                <div class="min-w-0">
                                    <p
                                        class="font-semibold
                                               text-slate-900"
                                    >
                                        {{ $request['name'] }}
                                    </p>

                                    <p
                                        class="mt-1 text-xs
                                               text-slate-500"
                                    >
                                        {{ $request['position'] }}
                                    </p>
                                </div>
                            </div>
                        </td>

                        {{-- Jenis Pengajuan --}}
                        <td
                            class="px-6 py-4 text-sm
                                   font-medium text-slate-800"
                        >
                            {{ ucfirst($request['type']) }}
                        </td>

                        {{-- Tanggal Diajukan --}}
                        <td class="px-6 py-4">
                            <div
                                class="flex items-center gap-2
                                       text-sm text-slate-600"
                            >
                                <x-ui.icon
                                    name="calendar"
                                    class="h-4 w-4"
                                />

                                <time datetime="{{ $request['submitted_at'] }}">
                                    {{ \Carbon\CarbonImmutable::parse($request['submitted_at'])
                                        ->locale('id')
                                        ->translatedFormat('d M Y') }}
                                </time>
                            </div>
                        </td>

                        {{-- Aksi --}}
                        <td class="px-6 py-4 text-center">
                            <x-pengajuan.review-button :submission="$request" />
                        </td>
                    </tr>

                @empty
                    <tr>
                        <td
                            colspan="4"
                            class="px-6 py-12 text-center
                                   text-sm text-slate-500"
                        >
                            Tidak ada pengajuan yang
                            menunggu persetujuan.
                        </td>
                    </tr>
                @endforelse

            </tbody>
        </x-ui.table>

        {{-- Pagination Existing --}}
        {{ $this->pendingRequests->links('components.ui.pagination') }}
    </section>
</div>