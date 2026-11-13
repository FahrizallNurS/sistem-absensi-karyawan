<?php

namespace App\Services\Owner;

use App\Models\RegistrasiBiometrik;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CreateAdminAccount
{
    /** @param array<string, mixed> $input @param array<string, UploadedFile> $documents */
    public function create(array $input, array $documents): array
    {
        $validated = Validator::make([
            ...$input,
            'documents' => $documents,
        ], [
            'name' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'phone' => ['nullable', 'string', 'regex:/^8\d{7,12}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'fingerprint_slot' => ['bail', 'required', 'regex:/^[0-9]{3}$/', 'numeric', 'between:1,127', function ($attribute, $value, $fail): void {
                if (RegistrasiBiometrik::query()->where('slot_fingerprint', (int) $value)->exists()) {
                    $fail('ID-Slot Fingerprint sudah digunakan karyawan lain.');
                }
            }],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'confirmed'],
            'documents.photo' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'documents.ktp' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'documents.kk' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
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
        ])->validate();

        $storedPaths = [];

        try {
            $result = DB::transaction(function () use ($validated, &$storedPaths): array {
                $user = new User();
                $user->nama = trim($validated['name']);
                $user->email = mb_strtolower(trim($validated['email']));
                $user->password = $validated['password'];
                $user->role = 'admin';
                $user->is_active = true;
                $user->no_hp = filled($validated['phone'] ?? null) ? '+62'.$validated['phone'] : null;
                $user->alamat = filled($validated['address'] ?? null) ? trim($validated['address']) : null;
                $user->save();

                foreach (['photo', 'ktp', 'kk'] as $document) {
                    $path = $validated['documents'][$document]->store('admins/'.$user->id, 'owner_documents');
                    if (! is_string($path)) {
                        throw new RuntimeException("Gagal menyimpan dokumen {$document}.");
                    }
                    $storedPaths[] = $path;
                }

                $photoExtension = strtolower($validated['documents']['photo']->getClientOriginalExtension());
                $user->profil_foto_path = in_array($photoExtension, ['jpg', 'jpeg', 'png'], true)
                    ? $storedPaths[0]
                    : null;
                $user->save();

                $employee = $user->karyawan()->create([
                    'jk_karyawan' => $validated['gender'] === 'Laki-laki' ? 'L' : 'P',
                    'jabatan' => 'Administrator',
                    'pas_foto_path' => $storedPaths[0],
                    'ktp_path' => $storedPaths[1],
                    'kk_path' => $storedPaths[2],
                ]);
                $biometric = $employee->registrasiBiometrik()->create([
                    'slot_fingerprint' => (int) $validated['fingerprint_slot'],
                    'status' => RegistrasiBiometrik::STATUS_PENDING,
                ]);

                return compact('user', 'employee', 'biometric');
            });
        } catch (UniqueConstraintViolationException $exception) {
            if ($storedPaths !== []) {
                Storage::disk('owner_documents')->delete($storedPaths);
            }
            if (str_contains(strtolower($exception->getMessage()), 'slot_fingerprint')) {
                throw ValidationException::withMessages(['fingerprint_slot' => 'ID-Slot Fingerprint sudah digunakan karyawan lain.']);
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('owner_documents')->delete($storedPaths);
            }
            throw $exception;
        }

        return [
            'name' => $result['user']->nama,
            'email' => $result['user']->email,
            'user_id' => $result['user']->id,
            'employee_id' => 'EMP-'.str_pad((string) $result['employee']->id, 3, '0', STR_PAD_LEFT),
            'admin_id' => 'ADM-'.str_pad((string) $result['user']->id, 3, '0', STR_PAD_LEFT),
            'fingerprint_slot' => str_pad((string) $result['biometric']->slot_fingerprint, 3, '0', STR_PAD_LEFT),
            'created_at' => $result['user']->created_at->timezone('Asia/Jakarta')->format('d F Y H:i').' WIB',
        ];
    }
}
