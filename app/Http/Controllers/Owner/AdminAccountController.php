<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\RegistrasiBiometrik;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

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
    
    public function store(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()?->canAccessOwnerPanel(),
            403
        );

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'phone' => ['nullable', 'string', 'regex:/^8\d{7,12}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'fingerprint_slot' => [
                'bail',
                'required',
                'regex:/^[0-9]{3}$/',
                'numeric',
                'between:1,127',
                function ($attribute, $value, $fail): void {
                    $exists = RegistrasiBiometrik::query()
                        ->where('slot_fingerprint', (int) $value)
                        ->exists();

                    if ($exists) {
                        $fail('ID-Slot Fingerprint sudah digunakan karyawan lain.');
                    }
                },
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
                'confirmed',
            ],
            'documents.photo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
            'documents.ktp' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'documents.kk' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'phone.regex' => 'Nomor HP harus 8–13 digit dan diawali angka 8. Masukkan tanpa 0 atau +62.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'documents.photo.required' => 'Pas foto wajib diunggah.',
            'documents.ktp.required' => 'KTP wajib diunggah.',
            'documents.kk.required' => 'Kartu Keluarga wajib diunggah.',
            'fingerprint_slot.required' => 'ID-Slot Fingerprint wajib diisi.',
            'fingerprint_slot.regex' => 'ID-Slot harus 3 digit angka, contoh: 025.',
            'fingerprint_slot.between' => 'ID-Slot harus antara 001 dan 127.',
        ]);

        $storedPaths = [];

        try {
            $result = DB::transaction(function () use (
                $validated,
                $request,
                &$storedPaths
            ) {
                // 1. Buat akun login Admin.
                $user = new User();

                $user->nama = trim($validated['name']);
                $user->email = mb_strtolower(trim($validated['email']));
                $user->password = $validated['password'];
                $user->role = 'admin';
                $user->is_active = true;
                $user->no_hp = filled($validated['phone'] ?? null)
                    ? '+62' . $validated['phone']
                    : null;
                $user->alamat = filled($validated['address'] ?? null)
                    ? trim($validated['address'])
                    : null;

                $user->save();

                // 2. Simpan dokumen ke penyimpanan privat.
                $directory = 'admins/' . $user->id;

                foreach ([
                    'photo',
                    'ktp',
                    'kk',
                ] as $document) {
                    $path = $request->file("documents.{$document}")
                        ->store($directory, 'owner_documents');

                    if (! is_string($path)) {
                        throw new RuntimeException(
                            "Gagal menyimpan dokumen {$document}."
                        );
                    }

                    $storedPaths[] = $path;
                }

                // Foto profil menggunakan pas foto Admin.
                $user->profil_foto_path = $storedPaths[0];
                $user->save();

                // 3. Buat profil Karyawan yang terhubung ke User.
                $employee = $user->karyawan()->create([
                    'jk_karyawan' => $validated['gender'] === 'Laki-laki'
                        ? 'L'
                        : 'P',
                    'jabatan' => 'Administrator',
                    'pas_foto_path' => $storedPaths[0],
                    'ktp_path' => $storedPaths[1],
                    'kk_path' => $storedPaths[2],
                ]);

                $employee->registrasiBiometrik()->create([
                    'slot_fingerprint' => (int) $validated['fingerprint_slot'],
                    'status' => RegistrasiBiometrik::STATUS_PENDING,
                ]);

                return [
                    'user' => $user,
                    'employee' => $employee,
                ];
            });

        } catch (UniqueConstraintViolationException $exception) {
            if (! empty($storedPaths)) {
                Storage::disk('owner_documents')->delete($storedPaths);
            }

            if (str_contains(
                strtolower($exception->getMessage()),
                'slot_fingerprint'
            )) {
                throw ValidationException::withMessages([
                    'fingerprint_slot' =>
                        'ID-Slot Fingerprint sudah digunakan karyawan lain.',
                ]);
            }

            throw $exception;
        } catch (Throwable $exception) {
            // Hapus file apabila transaksi database gagal.
            if (! empty($storedPaths)) {
                Storage::disk('owner_documents')->delete($storedPaths);
            }

            throw $exception;
        }

        return response()->json([
            'message' => 'Akun Admin dan data Karyawan berhasil dibuat.',
            'data' => [
                'name' => $result['user']->nama,
                'email' => $result['user']->email,
                'user_id' => $result['user']->id,
                'employee_id' => 'EMP-' . str_pad(
                    (string) $result['employee']->id,
                    3,
                    '0',
                    STR_PAD_LEFT
                ),
                'admin_id' => 'ADM-' . str_pad(
                    (string) $result['user']->id,
                    3,
                    '0',
                    STR_PAD_LEFT
                ),

                'fingerprint_slot' => str_pad(
                    (string) $result['employee']->registrasiBiometrik->slot_fingerprint,
                    3,
                    '0',
                    STR_PAD_LEFT
                ),

                'created_at' => $result['user']->created_at
                    ->timezone('Asia/Jakarta')
                    ->format('d F Y H:i') . ' WIB',
            ],
        ], 201);
    }

    
    public function updateStatus(Request $request, int $adminId): JsonResponse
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
