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
                'status' => $done ? 'Selesai' : ($active ? 'Sedang Aktif' : $step['subtitle']),
            ];
        }

        // Garis progres membentang antar pusat lingkaran: (total - 1) segmen.
        $segment = intdiv(100, RegistrationSchema::totalSteps());
        $reached = $completed ? RegistrationSchema::totalSteps() : $currentStep;

        return ['steps' => $steps, 'width' => ($reached - 1) * $segment];
    }

    public function summary(array $form, array $documents, string $email, string $slot): array
    {
        $name = trim((string) ($form['name'] ?? ''));
        $name = $name !== '' ? $name : '-';

        $biodata = [
            ['label' => 'Nama Lengkap', 'value' => $name],
            ['label' => 'Jenis Kelamin', 'value' => RegistrationSchema::GENDERS[$form['gender'] ?? ''] ?? '-'],
            ['label' => 'Nomor WhatsApp', 'value' => $form['phone'] ? '+62'.$form['phone'] : '-'],
            ['label' => 'Jabatan', 'value' => $form['position'] ?: '-'],
            ['label' => 'Alamat', 'value' => $form['address'] ?: '-'],
        ];

        $documentRows = [];
        foreach (RegistrationSchema::DOCUMENTS as $key => $definition) {
            $documentRows[] = [
                'label' => $definition['label'],
                'filename' => (string) ($documents[$key]['name'] ?? 'Belum dipilih'),
                'persisted' => $key === 'pasfoto' && isset($documents[$key]) && ! ($documents[$key]['simulated'] ?? true),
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
