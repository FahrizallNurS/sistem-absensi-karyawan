<?php

namespace App\Actions\Biometric;

use App\Exceptions\Device\DeviceException;
use App\Models\RegistrasiBiometrik;

final class ResolveFingerprintSlot
{
    /**
     * Slot => registrasi (beserta karyawan dan akunnya).
     * $lock = true hanya boleh dipakai di dalam transaksi.
     */
    public function handle(int $slot, bool $lock = false): RegistrasiBiometrik
    {
        $registration = RegistrasiBiometrik::query()
            ->with('karyawan.user')
            ->where('slot_fingerprint', $slot)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        if ($registration === null) {
            throw DeviceException::slotNotFound();
        }

        if ($registration->karyawan === null || $registration->karyawan->user === null) {
            throw DeviceException::slotNotFound();
        }

        if (! $registration->karyawan->user->is_active) {
            throw DeviceException::accountInactive();
        }

        return $registration;
    }
}
