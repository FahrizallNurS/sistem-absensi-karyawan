@props([
    'submission',
    'mode',
    'transferProof' => null,
])

@php
    $reject = $mode === 'reject';
    $reimbursement = $submission['type'] === 'reimbursement';
    $needsProof = $reimbursement && ! $reject;

    $typeLabel = ucfirst($submission['type']);
    $detail = $submission['detail'];

    $formatDate = static fn (string $date): string =>
        \Carbon\CarbonImmutable::parse($date)
            ->locale('id')
            ->translatedFormat('d F Y');

    $amountLabel = $reject ? 'Nominal Pengajuan' : 'Nominal Transfer';

    $summary = [
        'Nama' => $submission['name'],
        'Jenis Pengajuan' => $typeLabel,
    ];

    $summary += match ($submission['type']) {
        'lembur' => [
            'Tanggal Lembur' => $formatDate($detail['date']),
            'Jam Mulai' => $detail['start_time_label'],
            'Jam Selesai' => $detail['end_time_label'],
            'Durasi Lembur' => $detail['duration_label'],
        ],

        'reimbursement' => [
            'Tanggal Transaksi' => $formatDate($detail['expense_date']),
            'Keperluan' => $detail['purpose'],
            $amountLabel => $detail['amount_label'],
        ],

        default => [
            'Tanggal Mulai' => $formatDate($detail['start_date']),
            'Tanggal Selesai' => $formatDate($detail['end_date']),
        ],
    };

    $title = match (true) {
        $reject => 'Tolak Pengajuan?',
        $reimbursement => 'Terima Pengajuan Reimbursement',
        default => 'Konfirmasi Pengajuan?',
    };

    $description = match (true) {
        $needsProof => 'Pastikan transfer telah dilakukan dan unggah bukti pembayaran untuk menyelesaikan pengajuan.',
        $reject => "Apakah Anda yakin ingin menolak pengajuan {$typeLabel} ini?",
        default => "Apakah Anda yakin ingin menyetujui pengajuan {$typeLabel} ini?",
    };

    $confirmLabel = match (true) {
        $reject => 'Tolak',
        $reimbursement => 'Konfirmasi Terima',
        default => 'Setuju',
    };
@endphp

<x-ui.modal
    close-action="cancelDecisionDialog"
    :close-on-backdrop="false"
    max-width="md"
    aria-labelledby="submission-decision-title"
    aria-describedby="submission-decision-description"
    wire:key="submission-decision-modal"
>
    <form wire:submit="submitDecision" novalidate class="p-6">

        {{-- Header --}}
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600">
                <x-ui.icon
                    :name="$reimbursement ? 'receipt' : 'calendar-check'"
                    class="h-5 w-5"
                />
            </span>

            <h2
                id="submission-decision-title"
                class="text-lg font-bold text-slate-900"
            >
                {{ $title }}
            </h2>
        </div>

        <p
            id="submission-decision-description"
            class="mt-3 text-sm text-slate-600"
        >
            {{ $description }}
        </p>

        {{-- Informasi Pengajuan --}}
        <div class="mt-4 rounded-xl border border-slate-200 p-5">
            <h3 class="border-b border-slate-100 pb-4 font-bold text-slate-900">
                Informasi Pengajuan
            </h3>

            <dl class="divide-y divide-slate-100">
                @foreach ($summary as $label => $value)
                    <div class="flex items-start justify-between gap-4 py-3 text-sm">
                        <dt class="text-slate-500">
                            {{ $label }}
                        </dt>

                        <dd @class([
                            'text-right font-semibold',
                            'text-base text-blue-700' => $reimbursement && $label === $amountLabel,
                            'text-slate-800' => ! ($reimbursement && $label === $amountLabel),
                        ])>
                            {{ $value }}
                        </dd>
                    </div>
                @endforeach
            </dl>

            {{-- Alasan wajib khusus penolakan --}}
            @if ($reject)
                <div class="mt-4 border-t border-slate-100 pt-5">
                    <label
                        for="rejection-reason"
                        class="text-sm font-semibold text-slate-900"
                    >
                        Alasan Penolakan
                        <span class="text-red-500">*</span>
                    </label>

                    <textarea
                        id="rejection-reason"
                        wire:model="rejectionReason"
                        rows="4"
                        maxlength="500"
                        aria-invalid="{{ $errors->has('rejectionReason') ? 'true' : 'false' }}"
                        placeholder="Tuliskan alasan penolakan..."
                        class="mt-3 w-full rounded-lg border border-slate-300 bg-slate-50 p-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    ></textarea>

                    @error('rejectionReason')
                        <p role="alert" class="mt-2 text-xs text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>
            @endif
        </div>

        {{-- Bukti transfer dan keterangan (khusus terima reimbursement) --}}
        @if ($needsProof)
            <div class="mt-5 space-y-5">
                <x-ui.file-picker
                    label="Bukti Transfer"
                    :required="true"
                    :selected="$transferProof"
                    select-action="selectTransferProof"
                    clear-action="clearTransferProof"
                    :error="$errors->first('transferProof')"
                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                    prompt="Unggah foto bukti transfer"
                    hint="Format JPG atau PNG, maks. 2 MB"
                    button="Pilih Foto"
                />

                <div>
                    <label
                        for="approval-note"
                        class="text-sm font-semibold text-slate-900"
                    >
                        Keterangan Tambahan
                        <span class="font-normal text-slate-400">(opsional)</span>
                    </label>

                    <textarea
                        id="approval-note"
                        wire:model="approvalNote"
                        rows="3"
                        maxlength="500"
                        aria-invalid="{{ $errors->has('approvalNote') ? 'true' : 'false' }}"
                        placeholder="Contoh: Transfer melalui rekening perusahaan"
                        class="mt-3 w-full rounded-lg border border-slate-300 bg-slate-50 p-3 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100"
                    ></textarea>

                    @error('approvalNote')
                        <p role="alert" class="mt-2 text-xs text-red-600">
                            {{ $message }}
                        </p>
                    @enderror
                </div>
            </div>
        @endif

        {{-- Error Proses --}}
        @error('decision')
            <p role="alert" class="mt-3 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                {{ $message }}
            </p>
        @enderror

        {{-- Footer --}}
        <div class="mt-6 flex justify-end gap-3">
            <x-ui.button
                variant="outline"
                size="sm"
                wire:click="cancelDecisionDialog"
            >
                Kembali
            </x-ui.button>

            <x-ui.button
                :variant="$reject ? 'danger' : 'primary'"
                size="sm"
                type="submit"
                :disabled="$needsProof && $transferProof === null"
                wire:loading.attr="disabled"
                wire:target="submitDecision"
            >
                <span wire:loading.remove wire:target="submitDecision">
                    {{ $confirmLabel }}
                </span>

                <span wire:loading wire:target="submitDecision">
                    Memproses...
                </span>
            </x-ui.button>
        </div>
    </form>
</x-ui.modal>
