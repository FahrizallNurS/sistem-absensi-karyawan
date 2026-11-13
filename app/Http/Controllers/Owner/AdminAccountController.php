<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\User;
use App\Services\Owner\CreateAdminAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\RegistrasiBiometrik;

class AdminAccountController extends Controller
{
    public function checkFingerprintSlot(string $slot): JsonResponse
    {
        if (
            ! preg_match('/^[0-9]{3}$/', $slot)
            || (int) $slot < 1
            || (int) $slot > 127
        ) {
            return response()->json([
                'available' => false,
                'message' => 'ID-Slot harus 3 digit angka antara 001 dan 127.',
            ], 422);
        }

        $exists = RegistrasiBiometrik::query()
            ->where('slot_fingerprint', (int) $slot)
            ->exists();

        return response()->json([
            'available' => ! $exists,
            'message' => $exists
                ? 'ID-Slot Fingerprint sudah digunakan karyawan lain.'
                : 'ID-Slot Fingerprint tersedia.',
        ]);
    }
    
    public function store(Request $request, CreateAdminAccount $creator): JsonResponse
    {
        abort_unless($request->user()?->canAccessOwnerPanel(), 403);

        $data = $creator->create(
            $request->all(),
            $request->file('documents', [])
        );

        return response()->json([
            'message' => 'Akun Admin dan data Karyawan berhasil dibuat.',
            'data' => $data,
        ], 201);
    }
    public function updateStatus(Request $request, int $adminId): JsonResponse|RedirectResponse
    {
        abort_unless(
            $request->user()?->canAccessOwnerPanel(),
            403
        );

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $admin = User::query()
            ->where('role', 'admin')
            ->findOrFail($adminId);

        $admin->is_active = (bool) $validated['is_active'];
        $admin->save();

        $status = $admin->is_active ? 'aktif' : 'nonaktif';

        if (! $request->expectsJson()) {
            return redirect()
                ->route('owner.admin.detail', ['adminId' => $admin->id])
                ->with('admin_status_success', 'Status akun Admin berhasil diperbarui.');
        }

        return response()->json([
            'message' => 'Status akun Admin berhasil diperbarui.',
            'data' => [
                'user_id' => $admin->id,
                'is_active' => (bool) $admin->is_active,
                'status' => $status,
                'status_label' => $status === 'aktif' ? 'Aktif' : 'Nonaktif',
            ],
        ]);
    }

    public function destroy(Request $request, int $adminId): RedirectResponse
    {
        abort_unless(
            $request->user()?->canAccessOwnerPanel(),
            403
        );

        $admin = User::query()
            ->withTrashed()
            ->where('role', 'admin')
            ->findOrFail($adminId);

        DB::transaction(function () use ($admin): void {
            $admin->is_active = false;
            $admin->save();
            $admin->tokens()->delete();

            $employee = Karyawan::withTrashed()
                ->where('users_id', $admin->id)
                ->first();

            if ($employee !== null) {
                if (! $employee->trashed()) {
                    $employee->delete();
                }

                // Lepaskan FK akun agar riwayat dan data presensi tetap tersimpan.
                $employee->users_id = null;
                $employee->save();
            }

            $admin->forceDelete();
        });

        return redirect()
            ->route('owner.admin')
            ->with('success', 'Akun Admin berhasil dihapus permanen. Riwayat presensi tetap tersimpan.');
    }

}
