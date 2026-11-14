<?php

namespace App\Support\Employees;

use App\Models\RegistrasiBiometrik;

/**
 * Satu-satunya tempat yang menentukan apakah sebuah ID-Slot masih kosong.
 * Dipakai oleh daftar slot di wizard dan oleh aturan validasi.
 */
final class FingerprintSlotAvailability
{
    /**
     * @return array<int, bool> nomor slot => true jika masih kosong
     */
    public function all(): array
    {
        $used = array_flip($this->usedSlots());

        $slots = [];

        foreach (range(RegistrationSchema::SLOT_MIN, RegistrationSchema::SLOT_MAX) as $slot) {
            $slots[$slot] = ! isset($used[$slot]);
        }

        return $slots;
    }

    public function isAvailable(int $slot): bool
    {
        return $this->isWithinRange($slot)
            && ! RegistrasiBiometrik::query()
                ->where('slot_fingerprint', $slot)
                ->exists();
    }

    /** @return list<int> */
    private function usedSlots(): array
    {
        return RegistrasiBiometrik::query()
            ->whereNotNull('slot_fingerprint')
            ->pluck('slot_fingerprint')
            ->all();
    }

    private function isWithinRange(int $slot): bool
    {
        return $slot >= RegistrationSchema::SLOT_MIN
            && $slot <= RegistrationSchema::SLOT_MAX;
    }
}