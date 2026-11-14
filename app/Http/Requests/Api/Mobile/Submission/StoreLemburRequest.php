<?php

namespace App\Http\Requests\Api\Mobile\Submission;

use App\Http\Requests\Api\Mobile\Submission\Concerns\RejectsServerManagedFields;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreLemburRequest extends FormRequest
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
            'tanggal_lembur' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$this->minimumDate(),
            ],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'different:jam_mulai'],
            'alasan_lembur' => [
                'required',
                'string',
                'max:'.(int) config('submission.text_max_length'),
            ],
            ...$this->serverManagedFieldRules(),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (
                $validator->errors()->has('tanggal_lembur')
                || $validator->errors()->has('jam_mulai')
                || $validator->errors()->has('jam_selesai')
            ) {
                return;
            }

            $timezone = config('attendance.mobile.timezone');
            $date = (string) $this->input('tanggal_lembur');

            $start = CarbonImmutable::parse(
                $date.' '.(string) $this->input('jam_mulai'),
                $timezone,
            );

            $end = CarbonImmutable::parse(
                $date.' '.(string) $this->input('jam_selesai'),
                $timezone,
            );

            if ($end->lessThan($start)) {
                $end = $end->addDay();
            }

            $durationMinutes = (int) $start->diffInMinutes($end);

            if ($durationMinutes <= 0) {
                $validator->errors()->add(
                    'jam_selesai',
                    'Jam selesai harus berbeda dari jam mulai.',
                );

                return;
            }

            $maximumMinutes = (int) config('submission.lembur_max_minutes');

            if ($durationMinutes > $maximumMinutes) {
                $validator->errors()->add(
                    'jam_selesai',
                    'Durasi lembur maksimal '.$maximumMinutes.' menit.',
                );
            }
        });
    }

    public function messages(): array
    {
        $backDays = (int) config('submission.lembur_back_days');

        return [
            'uuid_pengajuan.required' => 'Kode pengajuan wajib dikirim.',
            'uuid_pengajuan.uuid' => 'Kode pengajuan tidak valid.',
            'tanggal_lembur.required' => 'Tanggal lembur wajib diisi.',
            'tanggal_lembur.date_format' => 'Format tanggal lembur harus YYYY-MM-DD.',
            'tanggal_lembur.after_or_equal' => 'Tanggal lembur tidak boleh lebih awal dari '.$backDays.' hari yang lalu.',
            'jam_mulai.required' => 'Jam mulai lembur wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jam_selesai.required' => 'Jam selesai lembur wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai harus HH:MM.',
            'jam_selesai.different' => 'Jam selesai harus berbeda dari jam mulai.',
            'alasan_lembur.required' => 'Alasan lembur wajib diisi.',
            'alasan_lembur.string' => 'Alasan lembur tidak valid.',
            'alasan_lembur.max' => 'Alasan lembur maksimal '.(int) config('submission.text_max_length').' karakter.',
            ...$this->serverManagedFieldMessages(),
        ];
    }

    private function minimumDate(): string
    {
        return CarbonImmutable::now(config('attendance.mobile.timezone'))
            ->subDays((int) config('submission.lembur_back_days'))
            ->toDateString();
    }
}
