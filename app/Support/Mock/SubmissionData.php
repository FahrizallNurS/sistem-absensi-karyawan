<?php

namespace App\Support\Mock;

use Carbon\CarbonImmutable;
use InvalidArgumentException;
use LogicException;

final class SubmissionData
{
    private const SESSION_KEY = 'mock_submission_decisions';

    private const RECORDS = [
        [1, 44, 'cuti', '2026-10-17', 'menunggu'],
        [2, 43, 'izin', '2026-10-18', 'menunggu'],
        [3, 42, 'lembur', '2026-10-20', 'menunggu'],
        [4, 41, 'reimbursement', '2026-10-22', 'menunggu'],
        [5, 32, 'cuti', '2026-10-23', 'menunggu'],

        [6, 39, 'cuti', '2026-10-12', 'disetujui'],
        [7, 50, 'lembur', '2026-10-14', 'disetujui'],
        [8, 37, 'reimbursement', '2026-10-16', 'disetujui'],

        [9, 49, 'izin', '2026-10-10', 'ditolak'],
        [10, 29, 'lembur', '2026-10-13', 'ditolak'],
        [11, 40, 'cuti', '2026-10-15', 'ditolak'],
    ];

    private const DETAILS = [
        // Cuti
        1 => [
            'purpose' => 'Keperluan keluarga di luar kota',
            'start_date' => '2026-10-20',
            'end_date' => '2026-10-22',
            'reason' => 'Menghadiri acara pernikahan saudara kandung dan mendampingi keluarga di luar kota.',
        ],

        // Izin
        2 => [
            'purpose' => 'Sakit',
            'start_date' => '2026-10-20',
            'end_date' => '2026-10-22',
            'reason' => 'Sakit perut.',
            'attachment' => [
                'name' => 'Contoh_Lampiran_Izin.pdf',
                'size' => '2 KB',
                'path' => 'mock-documents/contoh-lampiran-izin.pdf',
            ],
        ],

        // Lembur
        3 => [
            'date' => '2026-10-24',
            'start_time' => '18:00',
            'end_time' => '21:30',
            'reason' => 'Deployment Project Laravel & Konfigurasi Server',
            'description' => 'Pembaruan modul keamanan inti dan migrasi basis data terjadwal di luar jam operasional kantor untuk meminimalisir downtime sistem.',
        ],

        5 => [
            'purpose' => 'Keperluan pribadi',
            'start_date' => '2026-11-02',
            'end_date' => '2026-11-04',
            'reason' => 'Mengurus keperluan keluarga yang tidak dapat ditunda.',
        ],

        6 => [
            'purpose' => 'Acara keluarga',
            'start_date' => '2026-10-15',
            'end_date' => '2026-10-16',
            'reason' => 'Menghadiri kegiatan keluarga di luar kota.',
        ],

        // Contoh lembur lintas tengah malam
        7 => [
            'date' => '2026-10-14',
            'start_time' => '22:00',
            'end_time' => '02:00',
            'reason' => 'Pemeliharaan sistem operasional',
            'description' => 'Pemeliharaan sistem dilakukan pada malam hari dan selesai keesokan harinya.',
        ],

        // Izin tanpa lampiran
        9 => [
            'purpose' => 'Keperluan keluarga',
            'start_date' => '2026-10-11',
            'end_date' => '2026-10-12',
            'reason' => 'Mengurus kebutuhan keluarga yang mendadak.',
        ],

        10 => [
            'date' => '2026-10-13',
            'start_time' => '19:15',
            'end_time' => '21:00',
            'reason' => 'Pemeriksaan layanan dan log server',
            'description' => 'Pemeriksaan layanan setelah jam operasional untuk memastikan sistem stabil.',
        ],

        11 => [
            'purpose' => 'Keperluan pribadi',
            'start_date' => '2026-10-26',
            'end_date' => '2026-10-27',
            'reason' => 'Mengurus keperluan keluarga.',
        ],

                // Reimbursement (menunggu)
        4 => [
            'expense_date' => '2026-10-21',
            'purpose' => 'Pembelian sensor',
            'amount' => 55000,
            'note' => 'Sensor pengganti untuk perangkat absensi kantor.',
            'receipt' => [
                'name' => 'nota-pembelian-sensor.jpg',
                'size' => '38 KB',
                'path' => 'mock-documents/nota-pembelian-sensor.jpg',
            ],
        ],

        // Reimbursement (sudah diterima, punya bukti transfer)
        8 => [
            'expense_date' => '2026-10-15',
            'purpose' => 'Pembelian alat tulis kantor',
            'amount' => 120000,
            'note' => null,
            'receipt' => [
                'name' => 'nota-pembelian-sensor.jpg',
                'size' => '38 KB',
                'path' => 'mock-documents/nota-pembelian-sensor.jpg',
            ],
            'transfer_proof' => [
                'name' => 'bukti-transfer-8.jpg',
                'size' => '37 KB',
                'path' => 'mock-documents/bukti-transfer-8.jpg',
            ],
            'transfer_note' => 'Transfer dilakukan melalui rekening perusahaan.',
        ],
    ];

    private const INITIAL_REJECTION_REASONS = [
        9 => 'Informasi pendukung belum cukup untuk menyetujui pengajuan.',
        11 => 'Sisa jatah cuti tidak mencukupi.',
    ];

    public static function all(): array
    {
        $employees = array_column(
            EmployeeData::all(),
            null,
            'id'
        );

        $decisions = session()->get(self::SESSION_KEY, []);
        $items = [];

        foreach (
            self::RECORDS as
            [$id, $employeeId, $type, $date, $status]
        ) {
            $employee = $employees[$employeeId] ?? null;

            if ($employee === null) {
                continue;
            }

            $parts = preg_split(
                '/\s+/u',
                trim($employee['name'])
            ) ?: [];

            $initials = implode('', array_map(
                static fn (string $part): string =>
                    mb_substr($part, 0, 1),
                array_slice($parts, 0, 2)
            ));

            $decision = $decisions[$id] ?? [];

            $detail = self::detailFor($id, $type);

            if ($detail !== null && ! empty($decision['detail'])) {
                $detail = array_merge($detail, $decision['detail']);
            }

            $items[] = [
                'id' => $id,
                'employee_id' => $employeeId,
                'employee_code' => $employee['employee_code'],
                'name' => $employee['name'],
                'initials' => mb_strtoupper($initials),
                'position' => $employee['position'],
                'type' => $type,
                'submitted_at' => $date,

                'status' => $decision['status'] ?? $status,

                'rejection_reason' =>
                    $decision['rejection_reason']
                    ?? (
                        self::INITIAL_REJECTION_REASONS[$id]
                        ?? null
                    ),

                   'detail' => $detail,
            ];
        }

        return $items;
    }

    public static function find(int $id): ?array
    {
        foreach (self::all() as $item) {
            if ($item['id'] === $id) {
                return $item;
            }
        }

        return null;
    }

    public static function pending(): array
    {
        return array_values(array_filter(
            self::all(),
            static fn (array $item): bool =>
                $item['status'] === 'menunggu'
        ));
    }

    private static function detailFor(
        int $id,
        string $type
    ): ?array {
        $detail = self::DETAILS[$id] ?? null;

                if ($detail === null) {
            return null;
        }

        if ($type === 'reimbursement') {
            return array_merge($detail, [
                'amount_label' => 'Rp' . number_format(
                    $detail['amount'],
                    0,
                    ',',
                    '.'
                ),
            ]);
        }

        if ($type !== 'lembur') {
            return $detail;
        }

        $start = CarbonImmutable::parse(
            $detail['date'] . ' ' . $detail['start_time'],
            'Asia/Jakarta'
        );

        $end = CarbonImmutable::parse(
            $detail['date'] . ' ' . $detail['end_time'],
            'Asia/Jakarta'
        );

        // Jam selesai lebih awal berarti esok hari.
        if ($end->lessThan($start)) {
            $end = $end->addDay();
        }

        if ($end->equalTo($start)) {
            throw new LogicException(
                'Jam mulai dan selesai lembur tidak boleh sama.'
            );
        }
        
        $minutes = intdiv(
            $end->getTimestamp() - $start->getTimestamp(),
            60
        );

        $hours = intdiv($minutes, 60);
        $remainder = $minutes % 60;

        $duration = implode(' ', array_filter([
            $hours > 0 ? "{$hours} jam" : null,
            $remainder > 0 ? "{$remainder} menit" : null,
        ]));

        $crossesMidnight =
            $end->toDateString() !== $start->toDateString();

        return array_merge($detail, [
            'end_date' => $end->toDateString(),
            'ends_next_day' => $crossesMidnight,

            'start_time_label' =>
                $start->format('H.i') . ' WIB',

            'end_time_label' =>
                $end->format('H.i') . ' WIB'
                . (
                    $crossesMidnight
                        ? ' (keesokan hari)'
                        : ''
                ),

            'duration_minutes' => $minutes,
            'duration_label' => $duration,
        ]);
    }

    public static function decide(
        int $id,
        string $status,
        ?string $reason = null,
        array $detail = []
    ): void {
        if (! in_array($status, ['disetujui', 'ditolak'], true)) {
            throw new InvalidArgumentException(
                'Status keputusan tidak valid.'
            );
        }

        $item = self::find($id);

        if (
            $item === null
            || ! in_array(
                $item['type'],
                ['cuti', 'izin', 'lembur', 'reimbursement'],
                true
            )
        ) {
            throw new InvalidArgumentException(
                'Pengajuan tidak ditemukan.'
            );
        }

        if ($item['status'] !== 'menunggu') {
            throw new LogicException('Pengajuan sudah diproses.');
        }

        $reason = trim((string) $reason);

        if ($status === 'ditolak' && $reason === '') {
            throw new InvalidArgumentException(
                'Alasan penolakan wajib diisi.'
            );
        }

        $decisions = session()->get(self::SESSION_KEY, []);

        $decisions[$id] = [
            'status' => $status,
            'rejection_reason' => $status === 'ditolak' ? $reason : null,
            'detail' => $status === 'disetujui' ? $detail : [],
        ];

        session()->put(self::SESSION_KEY, $decisions);
    }
}
