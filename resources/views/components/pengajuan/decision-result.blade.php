@props([
    'submission',
])

@php
    $detail = $submission['detail'];
    $reimbursement = $submission['type'] === 'reimbursement';

    $approved = $submission['status'] === 'disetujui';
    $rejected = $submission['status'] === 'ditolak';

    $processedAt = filled($submission['processed_at'] ?? null)
        ? \Carbon\CarbonImmutable::parse($submission['processed_at'])
            ->locale('id')
            ->translatedFormat('d F Y, H.i')
        : null;
@endphp

{{-- Hanya tampil setelah pengajuan diproses --}}
@if ($approved || $rejected)
    <section
        aria-labelledby="decision-result-title"
        @class([
            'mt-3 rounded-xl border bg-white p-6',
            'border-green-200' => $approved,
            'border-red-200' => $rejected,
        ])
    >

        {{-- Header hasil --}}
        <div class="flex items-center gap-3">
            <span @class([
                'flex h-10 w-10 shrink-0 items-center justify-center rounded-xl',
                'bg-green-50 text-green-600' => $approved,
                'bg-red-50 text-red-600' => $rejected,
            ])>
                <x-ui.icon
                    :name="$approved ? 'badge-check' : 'x'"
                    class="h-5 w-5"
                />
            </span>

            <div>
                <h2
                    id="decision-result-title"
                    class="text-base font-bold text-slate-900"
                >
                    {{ $approved ? 'Pengajuan Disetujui' : 'Pengajuan Ditolak' }}
                </h2>

                @if ($processedAt)
                    <p class="mt-0.5 text-sm text-slate-500">
                        Diproses pada {{ $processedAt }}
                    </p>
                @endif
            </div>
        </div>

        {{-- Isi hasil: alasan (ditolak) atau bukti transfer (reimbursement disetujui) --}}
        @if ($rejected || $reimbursement)
            <div class="mt-6 space-y-5">

                @if ($rejected)

                    <x-pengajuan.detail-field
                        label="Alasan Penolakan"
                        :value="$submission['rejection_reason'] ?: '-'"
                        :multiline="true"
                    />

                @else

                    <x-pengajuan.attachment-preview
                        title="Bukti Transfer"
                        preview-title="Preview Bukti Transfer"
                        empty-text="Bukti transfer tidak tersedia"
                        :attachment="$detail['transfer_proof'] ?? null"
                    />

                    @if (filled($detail['transfer_note'] ?? null))
                        <x-pengajuan.detail-field
                            label="Catatan Admin"
                            :value="$detail['transfer_note']"
                            :multiline="true"
                        />
                    @endif

                @endif

            </div>
        @endif

    </section>
@endif