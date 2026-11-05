<?php

namespace App\Actions\Biometric;

use App\Exceptions\Device\DeviceException;
use App\Models\DataBiometrik;
use App\Models\RegistrasiBiometrik;
use Illuminate\Support\Facades\DB;

final class CompleteEnrollment
{
    public function __construct(private readonly FindEnrollmentTarget $target)
    {
    }

    public function handle(
        int $slot,
        string $template,
        ?string $format = null,
        ?string $sensorModel = null,
        ?string $firmware = null,
    ): RegistrasiBiometrik {
        $this->assertValidTemplate($template);

        return DB::transaction(function () use ($slot, $template, $format, $sensorModel, $firmware): RegistrasiBiometrik {
            $registration = $this->target->handle($slot, lock: true);

            DataBiometrik::updateOrCreate(
                ['registrasi_biometrik_id' => $registration->id],
                [
                    'template_terenkripsi' => $template,
                    'format_template' => $format,
                    'model_sensor' => $sensorModel,
                    'versi_firmware' => $firmware,
                    'dicadangkan_pada' => now(),
                ]
            );

            $registration->update([
                'status' => RegistrasiBiometrik::STATUS_TERDAFTAR,
                'didaftarkan_pada' => now(),
            ]);

            return $registration;
        });
    }

    private function assertValidTemplate(string $template): void
    {
        $binary = base64_decode($template, true);

        if ($binary === false || $binary === '') {
            throw DeviceException::invalidTemplate();
        }
    }
}