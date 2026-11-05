@php
    $typeLabel = ucfirst($submission['type']);
    $detail = $submission['detail'];

    $pending = $submission['status'] === 'menunggu';
    $reimbursement = $submission['type'] === 'reimbursement';

    $tones = [
        'menunggu' => 'warning',
        'disetujui' => 'success',
        'ditolak' => 'danger',
    ];

    $date = static fn (string $value): string =>
        \Carbon\CarbonImmutable::parse($value)
            ->locale('id')
            ->translatedFormat('d F Y');

    $attachment = $detail['attachment'] ?? null;
@endphp

<div>

    {{-- Breadcrumb --}}
    <x-ui.breadcrumb :items="[
        [
            'label' => 'Pengajuan',
            'url' => route('admin.pengajuan.index'),
        ],
        [
            'label' => 'Tinjau ' . $typeLabel,
        ],
    ]" />

    {{-- Header --}}
    <header class="mt-5">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">
            Detail Pengajuan {{ $typeLabel }}
        </h1>

        <p class="mt-1 text-sm text-slate-500">
            Tinjau informasi pengajuan sebelum memberikan keputusan.
        </p>
    </header>

    {{-- Notifikasi sukses --}}
    @if ($notice)
        <div
            role="status"
            aria-live="polite"
            class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
        >
            {{ $notice }}
        </div>
    @endif

    {{-- Identitas Pemohon --}}
    <section
        aria-label="Informasi pemohon"
        class="mt-10 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-slate-200 bg-white px-6 py-5"
    >
        <div class="flex items-center gap-4">
            <span
                aria-hidden="true"
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-blue-100 font-bold text-blue-700"
            >
                {{ $submission['initials'] }}
            </span>

            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    {{ $submission['name'] }}
                </h2>

                <p class="mt-1 text-sm text-slate-500">
                    Pemohon {{ $typeLabel }}
                </p>
            </div>
        </div>

        <x-ui.badge :tone="$tones[$submission['status']] ?? 'neutral'">
            {{ ucfirst($submission['status']) }}
        </x-ui.badge>
    </section>

    {{-- Informasi Pengajuan --}}
    <section
        aria-labelledby="submission-detail-title"
        class="mt-3 rounded-xl border border-slate-200 bg-white p-6"
    >
        <h2
            id="submission-detail-title"
            class="text-base font-bold text-slate-900"
        >
            {{ $reimbursement ? 'Informasi Pengeluaran' : 'Informasi Pengajuan ' . $typeLabel }}
        </h2>

        <div class="mt-6 space-y-5">

            @if ($submission['type'] === 'lembur')

                {{-- Tanggal Lembur --}}
                <x-pengajuan.detail-field
                    label="Tanggal Lembur"
                    :value="$date($detail['date'])"
                    icon="calendar"
                />

                {{-- Jam Mulai dan Selesai --}}
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-pengajuan.detail-field
                        label="Jam Mulai"
                        :value="$detail['start_time_label']"
                        icon="clock"
                    />

                    <x-pengajuan.detail-field
                        label="Jam Selesai"
                        :value="$detail['end_time_label']"
                        icon="clock"
                    />
                </div>

                {{-- Durasi Lembur --}}
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Durasi Lembur
                    </p>

                    <div class="flex min-h-12 flex-wrap items-center justify-between gap-3 rounded-lg border border-blue-100 bg-blue-50 px-4 py-3">
                        <span class="inline-flex items-center gap-3 text-sm font-semibold text-blue-700">
                            <x-ui.icon name="clock" class="h-4 w-4" />

                            {{ $detail['duration_label'] }}
                        </span>

                        <span class="rounded-md bg-blue-100 px-2.5 py-1 text-xs font-medium text-blue-600">
                            Dihitung otomatis
                        </span>
                    </div>
                </div>

                {{-- Alasan Lembur --}}
                <x-pengajuan.detail-field
                    label="Alasan Lembur"
                    :value="$detail['reason']"
                    :description="$detail['description'] ?? null"
                    :multiline="true"
                />

            @elseif ($reimbursement)

                {{-- Tanggal Transaksi --}}
                <x-pengajuan.detail-field
                    label="Tanggal Transaksi"
                    :value="$date($detail['expense_date'])"
                    icon="calendar"
                />

                {{-- Keperluan --}}
                <x-pengajuan.detail-field
                    label="Keperluan Pengeluaran"
                    :value="$detail['purpose']"
                />

                {{-- Keterangan (opsional) --}}
                @if (filled($detail['note'] ?? null))
                    <x-pengajuan.detail-field
                        label="Keterangan Tambahan"
                        :value="$detail['note']"
                        :multiline="true"
                    />
                @endif

                {{-- Nominal --}}
                <div>
                    <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        Nominal Pengajuan
                    </p>

                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-blue-100 bg-blue-50 px-4 py-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-blue-600">
                                <x-ui.icon name="receipt" class="h-5 w-5" />
                            </span>

                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wide text-blue-600">
                                    Total Penggantian
                                </p>

                                <p class="text-2xl font-bold tracking-tight text-blue-800">
                                    {{ $detail['amount_label'] }}
                                </p>
                            </div>
                        </div>

                        <span class="inline-flex items-center gap-1.5 rounded-md bg-blue-100 px-2.5 py-1 text-xs font-medium text-blue-600">
                            <x-ui.icon name="badge-check" class="h-3.5 w-3.5" />
                            Tertera pada bukti
                        </span>
                    </div>
                </div>

                {{-- Bukti Transaksi --}}
                <x-pengajuan.attachment-preview
                    title="Bukti Transaksi"
                    preview-title="Preview Bukti Transaksi"
                    empty-text="Tidak ada bukti transaksi"
                    :attachment="$detail['receipt'] ?? null"
                />

                {{-- Bukti Transfer (setelah diterima) --}}
                @if (! empty($detail['transfer_proof']))
                    <x-pengajuan.attachment-preview
                        title="Bukti Transfer"
                        preview-title="Preview Bukti Transfer"
                        :attachment="$detail['transfer_proof']"
                    />

                    @if (filled($detail['transfer_note'] ?? null))
                        <x-pengajuan.detail-field
                            label="Catatan Admin"
                            :value="$detail['transfer_note']"
                            :multiline="true"
                        />
                    @endif
                @endif

            @else

                {{-- Detail Cuti dan Izin --}}
                <x-pengajuan.detail-field
                    :label="'Keperluan ' . $typeLabel"
                    :value="$detail['purpose']"
                />

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-pengajuan.detail-field
                        :label="'Tanggal Mulai ' . $typeLabel"
                        :value="$date($detail['start_date'])"
                        icon="calendar"
                    />

                    <x-pengajuan.detail-field
                        :label="'Tanggal Selesai ' . $typeLabel"
                        :value="$date($detail['end_date'])"
                        icon="calendar"
                    />
                </div>

                <x-pengajuan.detail-field
                    :label="'Alasan ' . $typeLabel"
                    :value="$detail['reason']"
                    :multiline="true"
                />

                {{-- Lampiran khusus Izin --}}
                @if ($submission['type'] === 'izin')
                    <x-pengajuan.attachment-preview
                        :attachment="$attachment"
                    />
                @endif

            @endif

            {{-- Alasan penolakan (semua jenis pengajuan) --}}
            @if ($submission['status'] === 'ditolak' && filled($submission['rejection_reason'] ?? null))
                <x-pengajuan.detail-field
                    label="Alasan Penolakan"
                    :value="$submission['rejection_reason']"
                    :multiline="true"
                />
            @endif

        </div>

        {{-- Tombol Keputusan --}}
        @if ($pending)
            <div class="mt-8 flex flex-col justify-end gap-4 border-t border-slate-100 pt-6 sm:flex-row">
                <x-ui.button
                    variant="danger-outline"
                    wire:click="openDecisionDialog('reject')"
                    class="w-full sm:w-64"
                >
                    <x-ui.icon name="x" class="h-4 w-4" />

                    Tolak Pengajuan
                </x-ui.button>

                <x-ui.button
                    variant="primary"
                    wire:click="openDecisionDialog('approve')"
                    class="w-full sm:w-64"
                >
                    <x-ui.icon name="check" class="h-4 w-4" />

                    {{ $reimbursement ? 'Terima Pengajuan' : 'Setujui Pengajuan' }}
                </x-ui.button>
            </div>
        @endif
    </section>

    {{-- Kembali --}}
    <div class="mt-14 flex justify-end">
        <x-ui.button
            variant="soft"
            :href="route('admin.pengajuan.index')"
        >
            <x-ui.icon name="arrow-left" class="h-4 w-4" />

            Kembali
        </x-ui.button>
    </div>

    {{-- Modal reusable --}}
    @if ($pending && $dialogAction !== null)
        <x-pengajuan.decision-modal
            :submission="$submission"
            :mode="$dialogAction"
            :transfer-proof="$transferProof"
        />
    @endif

</div>
