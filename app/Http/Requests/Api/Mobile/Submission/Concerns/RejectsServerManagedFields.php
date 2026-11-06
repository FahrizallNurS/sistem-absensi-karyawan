<?php

namespace App\Http\Requests\Api\Mobile\Submission\Concerns;

trait RejectsServerManagedFields
{
    /**
     * @return array<string, array<int, string>>
     */
    protected function serverManagedFieldRules(): array
    {
        return array_fill_keys([
            'karyawan_id',
            'status',
            'diproses_pada',
            'alasan_penolakan',
            'file_lampiran_path',
            'bukti_transfer_path',
        ], ['prohibited']);
    }

    /**
     * @return array<string, string>
     */
    protected function serverManagedFieldMessages(): array
    {
        return [
            'karyawan_id.prohibited' => 'Karyawan tidak boleh dikirim dari aplikasi mobile.',
            'status.prohibited' => 'Status tidak boleh dikirim dari aplikasi mobile.',
            'diproses_pada.prohibited' => 'Waktu proses tidak boleh dikirim dari aplikasi mobile.',
            'alasan_penolakan.prohibited' => 'Alasan penolakan tidak boleh dikirim dari aplikasi mobile.',
            'file_lampiran_path.prohibited' => 'Path lampiran tidak boleh dikirim dari aplikasi mobile.',
            'bukti_transfer_path.prohibited' => 'Path bukti transfer tidak boleh dikirim dari aplikasi mobile.',
        ];
    }
}
