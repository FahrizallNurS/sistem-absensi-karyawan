<?php

namespace App\Support\Employees;

final class EmployeeRegistrationPresentation
{
    public function progress(int $currentStep, bool $completed): array
    {
        $steps = [];

        foreach (RegistrationSchema::STEPS as $number => $step) {
            $active = ! $completed && $number === $currentStep;
            $done = $completed || $number < $currentStep;

            $steps[] = [
                ...$step,
                'number' => $number,
                'active' => $active,
                'done' => $done,
                'status' => $done
                    ? 'Selesai'
                    : ($active ? 'Sedang Aktif' : $step['subtitle']),
            ];
        }

        $segment = intdiv(100, RegistrationSchema::totalSteps());
        $reached = $completed
            ? RegistrationSchema::totalSteps()
            : $currentStep;

        return [
            'steps' => $steps,
            'width' => ($reached - 1) * $segment,
        ];
    }

    public function summary(
        array $form,
        array $documents,
        string $email,
        string $slot
    ): array {
        $name = trim((string) ($form['name'] ?? ''));
        $name = $name !== '' ? $name : '-';

        $phone = trim((string) ($form['phone'] ?? ''));

        $biodata = [
            [
                'label' => 'Nama Lengkap',
                'value' => $name,
            ],
            [
                'label' => 'Jenis Kelamin',
                'value' => RegistrationSchema::GENDERS[$form['gender'] ?? ''] ?? '-',
            ],
            [
                'label' => 'Nomor WhatsApp',
                'value' => $phone !== '' ? '+62'.$phone : '-',
            ],
            [
                'label' => 'Jabatan',
                'value' => $form['position'] ?: '-',
            ],
            [
                'label' => 'Alamat',
                'value' => $form['address'] ?: '-',
            ],
        ];

        $documentRows = [];

        foreach (RegistrationSchema::DOCUMENTS as $key => $definition) {
            $document = $documents[$key] ?? [];

            $ready = isset($document['name'])
                && $document['name'] !== ''
                && ! ($document['simulated'] ?? true);

            $documentRows[] = [
                'key' => $key,
                'label' => $definition['label'],
                'required' => $definition['required'],
                'filename' => $ready
                    ? $document['name']
                    : ($definition['required'] ? 'Belum dipilih' : '-'),
                'ready_to_save' => $ready,
            ];
        }

        return [
            'name' => $name,
            'initial' => mb_strtoupper(mb_substr($name, 0, 1)),
            'position' => $form['position'] ?: '-',
            'email' => $email,
            'fingerprintSlot' => $slot !== '' ? $slot : '-',
            'biodata' => $biodata,
            'documents' => $documentRows,
        ];
    }
}