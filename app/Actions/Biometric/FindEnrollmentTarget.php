<?php

namespace App\Actions\Biometric;

use App\Exceptions\Device\DeviceException;
use App\Models\RegistrasiBiometrik;

final class FindEnrollmentTarget
{
    public function __construct(private readonly ResolveFingerprintSlot $slots)
    {
    }

    /**
     * Slot yang boleh didaftarkan: ada, akun aktif, dan masih pending.
     */
    public function handle(int $slot, bool $lock = false): RegistrasiBiometrik
    {
        $registration = $this->slots->handle($slot, $lock);

        if (! $registration->isPending()) {
            throw DeviceException::slotAlreadyEnrolled([
                'slot' => (int) $registration->slot_fingerprint,
                'nama' => (string) $registration->karyawan->user->nama,
            ]);
        }

        return $registration;
    }
}