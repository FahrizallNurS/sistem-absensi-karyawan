<?php

namespace App\Http\Requests\Api\Mobile\Submission;

use App\Http\Requests\Api\Mobile\Submission\Concerns\RejectsServerManagedFields;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

final class StoreCutiRequest extends FormRequest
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
            'jenis_cuti' => [
                'required',
                'string',
                'max:'.(int) config('submission.jenis_cuti_max_length'),
            ],
            'tanggal_mulai' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$this->today(),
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
            ...$this->serverManagedFieldRules(),
        ];
    }

    public function messages(): array
    {
        return [
            'uuid_pengajuan.required' => 'Kode pengajuan wajib dikirim.',
            'uuid_pengajuan.uuid' => 'Kode pengajuan tidak valid.',
            'jenis_cuti.required' => 'Jenis cuti wajib diisi.',
            'jenis_cuti.string' => 'Jenis cuti tidak valid.',
            'jenis_cuti.max' => 'Jenis cuti maksimal '.(int) config('submission.jenis_cuti_max_length').' karakter.',
            'tanggal_mulai.required' => 'Tanggal mulai cuti wajib diisi.',
            'tanggal_mulai.date_format' => 'Format tanggal mulai harus YYYY-MM-DD.',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai cuti tidak boleh lebih awal dari hari ini.',
            'tanggal_selesai.required' => 'Tanggal selesai cuti wajib diisi.',
            'tanggal_selesai.date_format' => 'Format tanggal selesai harus YYYY-MM-DD.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'keterangan.required' => 'Keterangan cuti wajib diisi.',
            'keterangan.string' => 'Keterangan cuti tidak valid.',
            'keterangan.max' => 'Keterangan cuti maksimal '.(int) config('submission.text_max_length').' karakter.',
            ...$this->serverManagedFieldMessages(),
        ];
    }

    private function today(): string
    {
        return CarbonImmutable::now(config('attendance.mobile.timezone'))
            ->toDateString();
    }
}
