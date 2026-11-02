<?php

namespace App\Actions\Employees;

use App\Models\Karyawan;
use App\Models\RegistrasiBiometrik;
use App\Models\User;
use App\Services\Employees\EmployeeRegistrationDraft;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class FinalizeEmployeeRegistration
{
    public function handle(
        EmployeeRegistrationDraft $draft,
        array $validatedInput,
        ?UploadedFile $photo = null,
        ?UploadedFile $ktp = null,
        ?UploadedFile $kk = null
    ): User {
        $this->validateInputStructure($validatedInput);

        $biodata = $validatedInput['biodata'];
        $account = $validatedInput['account'];
        
        $photoPath = null;
        $ktpPath = null;
        $kkPath = null;

        try {
            return DB::transaction(function () use ($draft, $biodata, $account, $photo, $ktp, $kk, &$photoPath, &$ktpPath, &$kkPath) {
                
                if ($photo !== null) {
                    $photoPath = $photo->store('employee-profile-photos', 'public');
                    if (! is_string($photoPath) || $photoPath === '') {
                        throw new RuntimeException('Gagal menyimpan pasfoto.');
                    }
                }

                if ($ktp !== null) {
                    $ktpPath = $ktp->store('employee-ktp', 'public');
                    if (! is_string($ktpPath) || $ktpPath === '') {
                        throw new RuntimeException('Gagal menyimpan dokumen KTP.');
                    }
                }

                if ($kk !== null) {
                    $kkPath = $kk->store('employee-kk', 'public');
                    if (! is_string($kkPath) || $kkPath === '') {
                        throw new RuntimeException('Gagal menyimpan dokumen KK.');
                    }
                }

                $user = $this->createUser($biodata, $account, $photoPath);
                $karyawan = $this->createKaryawan($user->id, $biodata, $ktpPath, $kkPath, $photoPath);

                if (! empty($account['fingerprintSlot'])) {
                    $this->createBiometrik($karyawan->id, $account['fingerprintSlot']);
                }

                $this->clearDraft($draft);

                return $user;
            });
            
        } catch (UniqueConstraintViolationException $exception) {
            // Rollback files jika database constraints (e.g. Email Unik) gagal
            $this->discardFiles([$photoPath, $ktpPath, $kkPath]);
            
            throw ValidationException::withMessages([
                'accountEmail' => 'Email sudah digunakan akun lain.',
            ]);
        } catch (Throwable $exception) {
            $this->discardFiles([$photoPath, $ktpPath, $kkPath]);
            throw $exception;
        }
    }

    private function validateInputStructure(array $input): void
    {
        foreach (['biodata', 'documents', 'account'] as $section) {
            if (! isset($input[$section]) || ! is_array($input[$section])) {
                throw new InvalidArgumentException('Data pendaftaran tidak lengkap.');
            }
        }
    }

    private function createUser(array $biodata, array $account, ?string $photoPath): User
    {
        $user = new User();
        $user->nama = trim((string) $biodata['name']);
        $user->email = mb_strtolower(trim((string) $account['accountEmail']));
        $user->password = $account['password']; 
        $user->role = 'karyawan';
        $user->is_active = true;
        
        $phone = trim((string) ($biodata['phone'] ?? ''));
        $address = trim((string) ($biodata['address'] ?? ''));
        $user->no_hp = $phone === '' ? null : '+62'.$phone;
        $user->alamat = $address === '' ? null : $address;
        $user->profil_foto_path = $photoPath;
        $user->save();

        return $user;
    }

    private function createKaryawan(int $userId, array $biodata, ?string $ktpPath, ?string $kkPath, ?string $photoPath): Karyawan
    {
        $karyawan = new Karyawan();
        $karyawan->users_id = $userId;
        $karyawan->jk_karyawan = $biodata['gender'] ?? null;
        $karyawan->jabatan = $biodata['position'] ?? null;
        
        // Simpan referensi file fisik yang berhasil di-upload
        $karyawan->pas_foto_path = $photoPath;
        $karyawan->ktp_path = $ktpPath;
        $karyawan->kk_path = $kkPath;
        
        $karyawan->save();

        return $karyawan;
    }

    private function createBiometrik(int $karyawanId, string $fingerprintSlot): void
    {
        $biometrik = new RegistrasiBiometrik();
        $biometrik->karyawan_id = $karyawanId;
        $biometrik->slot_fingerprint = $fingerprintSlot;
        $biometrik->save();
    }

    private function clearDraft(EmployeeRegistrationDraft $draft): void
    {
        try {
            $draft->delete();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function discardFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
        }
    }
}