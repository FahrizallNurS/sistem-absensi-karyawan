<?php

namespace App\Http\Requests\Api\Mobile\Submission;

use App\Http\Requests\Api\Mobile\Submission\Concerns\RejectsServerManagedFields;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreIzinRequest extends FormRequest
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
            'jenis_izin' => [
                'required',
                'string',
                'max:30',
            ],
            'tanggal_mulai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$this->minimumStartDate(),
            ],
            'tanggal_selesai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:tanggal_mulai',
            ],
            'keterangan' => [
                'required',
                'string',
                'max:'.(int) config('submission.text_max_length'),
            ],
            'lampiran' => [
                'nullable',
                Rule::requiredIf(
                    fn (): bool => $this->input('jenis_izin') === 'Sakit'
                ),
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
        $backDays = (int) config('submission.izin_back_days');

        return [
            'uuid_pengajuan.required' => 'Kode pengajuan wajib dikirim.',
            'uuid_pengajuan.uuid' => 'Kode pengajuan tidak valid.',
            'jenis_izin.required' => 'Jenis izin wajib diisi.',
            'jenis_izin.string' => 'Jenis izin tidak valid.',
            'jenis_izin.max' => 'Jenis izin maksimal 30 karakter.',
            'tanggal_mulai.required' => 'Tanggal mulai izin wajib diisi.',
            'tanggal_mulai.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai tidak boleh lebih awal dari '.$backDays.' hari yang lalu.',
            'tanggal_selesai.required' => 'Tanggal selesai izin wajib diisi.',
            'tanggal_selesai.date_format' => 'Format tanggal selesai harus YYYY-MM-DD.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'keterangan.required' => 'Keterangan izin wajib diisi.',
            'keterangan.string' => 'Keterangan izin tidak valid.',
            'keterangan.max' => 'Keterangan izin maksimal '.(int) config('submission.text_max_length').' karakter.',
            'lampiran.required' => 'Lampiran wajib diunggah untuk izin sakit.',
            'lampiran.file' => 'Lampiran harus berupa file.',
            'lampiran.mimes' => 'Lampiran harus berformat: '.$attachmentMimes.'.',
            'lampiran.max' => 'Ukuran lampiran maksimal '.$maximumAttachmentKb.' KB.',
            'lampiran.uploaded' => 'Lampiran gagal diunggah.',
            ...$this->serverManagedFieldMessages(),
        ];
    }

    private function minimumStartDate(): string
    {
        return CarbonImmutable::now(config('attendance.mobile.timezone'))
            ->subDays((int) config('submission.izin_back_days'))
            ->toDateString();
    }
}
