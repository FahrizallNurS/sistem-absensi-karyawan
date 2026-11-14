<?php

namespace App\Actions\Biometric;

use App\Models\Karyawan;

final class ReleaseFingerprintSlot
{

    public function handle(Karyawan $karyawan): void
    {
        $registration = $karyawan->registrasiBiometrik;

        if ($registration === null) {
            return;
        }

        $registration->dataBiometrik()->delete();

        $registration->update(['slot_fingerprint' => null]);
    }
}