<?php

namespace App\Http\Requests\Api\Mobile\Submission;

use App\Http\Requests\Api\Mobile\Submission\Concerns\RejectsServerManagedFields;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class StoreReimbursementRequest extends FormRequest
{
    use RejectsServerManagedFields;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach ($this->all() as $key => $value) {
            if (is_string($value)) {
                $normalized[$key] = trim($value);
            }
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    public function rules(): array
    {
        return [
            'uuid_pengajuan' => ['required', 'uuid'],
            'tanggal_transaksi' => [
                'required',
                'date_format:Y-m-d',
                'before_or_equal:'.$this->today(),
            ],
            'keperluan_pengeluaran' => [
                'required',
                'string',
                'max:'.(int) config('submission.text_max_length'),
            ],
            'nominal' => [
                'required',
                'numeric',
                'gt:0',
                'max:'.(int) config('submission.reimbursement_max_amount'),
            ],
            'lampiran' => [
                'required',
                'file',
                'mimes:'.implode(',', config('submission.attachment_mimes')),
                'max:'.(int) config('submission.attachment_max_kb'),
            ],
            ...$this->serverManagedFieldRules(),
        ];
    }

    public function messages(): array
    {
        $maximumAttachmentKb = (int) config('submission.attachment_max_kb');
        $attachmentMimes = implode(', ', config('submission.attachment_mimes'));

        return [
            'uuid_pengajuan.required' => 'Kode pengajuan wajib dikirim.',
            'uuid_pengajuan.uuid' => 'Kode pengajuan tidak valid.',
            'tanggal_transaksi.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal_transaksi.date_format' => 'Format tanggal transaksi harus YYYY-MM-DD.',
            'tanggal_transaksi.before_or_equal' => 'Tanggal transaksi tidak boleh melewati hari ini.',
            'keperluan_pengeluaran.required' => 'Keperluan pengeluaran wajib diisi.',
            'keperluan_pengeluaran.string' => 'Keperluan pengeluaran tidak valid.',
            'keperluan_pengeluaran.max' => 'Keperluan pengeluaran maksimal '.(int) config('submission.text_max_length').' karakter.',
            'nominal.required' => 'Nominal reimbursement wajib diisi.',
            'nominal.numeric' => 'Nominal reimbursement harus berupa angka.',
            'nominal.gt' => 'Nominal reimbursement harus lebih dari 0.',
            'nominal.max' => 'Nominal reimbursement maksimal Rp'.number_format((float) config('submission.reimbursement_max_amount'), 0, ',', '.').'.',
            'lampiran.required' => 'Lampiran reimbursement wajib diunggah.',
            'lampiran.file' => 'Lampiran harus berupa file.',
            'lampiran.mimes' => 'Lampiran harus berformat: '.$attachmentMimes.'.',
            'lampiran.max' => 'Ukuran lampiran maksimal '.$maximumAttachmentKb.' KB.',
            'lampiran.uploaded' => 'Lampiran gagal diunggah.',
            ...$this->serverManagedFieldMessages(),
        ];
    }

    private function today(): string
    {
        return CarbonImmutable::now(config('attendance.mobile.timezone'))
            ->toDateString();
    }
}
