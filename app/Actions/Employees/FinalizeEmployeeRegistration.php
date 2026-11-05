<?php

namespace App\Actions\Employees;

use App\Models\Karyawan;
use App\Models\RegistrasiBiometrik;
use App\Models\User;
use App\Services\Employees\EmployeeRegistrationDraft;
use App\Support\Employees\EmployeeRegistrationRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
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

        $validated = $this->validateInput(
            $validatedInput,
            $photo,
            $ktp,
            $kk
        );

        $biodata = $validated['form'];
        $account = [
            'accountEmail' => $validated['accountEmail'],
            // "001" disimpan sebagai integer 1.
            'fingerprintSlot' => (int) $validated['fingerprintSlot'],
            'password' => $validated['password'],
        ];

        $photoPath = null;
        $ktpPath = null;
        $kkPath = null;

        try {
            $user = DB::transaction(function () use (
                $biodata,
                $account,
                $photo,
                $ktp,
                $kk,
                &$photoPath,
                &$ktpPath,
                &$kkPath
            ): User {
                $photoPath = $this->storeFile(
                    $photo,
                    'employee-profile-photos',
                    'pasfoto'
                );

                $ktpPath = $this->storeFile(
                    $ktp,
                    'employee-ktp',
                    'KTP'
                );

                $kkPath = $this->storeFile(
                    $kk,
                    'employee-kk',
                    'KK'
                );

                $user = $this->createUser(
                    $biodata,
                    $account
                );

                $karyawan = $this->createKaryawan(
                    $user->id,
                    $biodata,
                    $photoPath,
                    $ktpPath,
                    $kkPath
                );

                $this->createBiometrik(
                    $karyawan->id,
                    $account['fingerprintSlot']
                );

                return $user;
            });
        } catch (UniqueConstraintViolationException $exception) {
            $this->discardFiles([
                $photoPath,
                $ktpPath,
                $kkPath,
            ]);

            $field = $this->uniqueViolationField($exception);

            if ($field === null) {
                throw $exception;
            }

            $message = $field === 'accountEmail'
                ? 'Email sudah digunakan akun lain.'
                : 'ID-Slot Fingerprint sudah digunakan karyawan lain.';

            throw ValidationException::withMessages([
                $field => $message,
            ]);
        } catch (Throwable $exception) {
            $this->discardFiles([
                $photoPath,
                $ktpPath,
                $kkPath,
            ]);

            throw $exception;
        }

        // Hanya hapus draft setelah transaksi database berhasil commit.
        $this->clearDraft($draft);

        return $user;
    }

    private function validateInputStructure(array $input): void
    {
        foreach (['biodata', 'documents', 'account'] as $section) {
            if (! isset($input[$section]) || ! is_array($input[$section])) {
                throw new InvalidArgumentException(
                    'Data pendaftaran tidak lengkap.'
                );
            }
        }
    }

    private function validateInput(
        array $input,
        ?UploadedFile $photo,
        ?UploadedFile $ktp,
        ?UploadedFile $kk
    ): array {
        $data = [
            'form' => $input['biodata'],

            'accountEmail' => $input['account']['accountEmail'] ?? null,
            'fingerprintSlot' => $input['account']['fingerprintSlot'] ?? null,

            'password' => $input['account']['password'] ?? null,
            'passwordConfirmation' => $input['account']['passwordConfirmation'] ?? null,

            'profilePhoto' => $photo,
            'ktpPhoto' => $ktp,
            'kkPhoto' => $kk,
        ];

        $rules = array_merge(
            EmployeeRegistrationRules::biodata(),
            EmployeeRegistrationRules::account(),
            [
                'profilePhoto' => EmployeeRegistrationRules::document('pasfoto', true),
                'ktpPhoto' => EmployeeRegistrationRules::document('ktp', true),
                'kkPhoto' => EmployeeRegistrationRules::document('kk', true),
            ]
        );

        return Validator::make(
            $data,
            $rules,
            EmployeeRegistrationRules::messages(),
            EmployeeRegistrationRules::attributes()
        )->validate();
    }

    private function storeFile(
        UploadedFile $file,
        string $directory,
        string $label
    ): string {
        $path = $file->store($directory, 'public');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException(
                'Gagal menyimpan dokumen '.$label.'.'
            );
        }

        return $path;
    }

    private function createUser(
        array $biodata,
        array $account
    ): User {
        $user = new User();

        $user->nama = trim((string) $biodata['name']);

        $user->email = mb_strtolower(
            trim((string) $account['accountEmail'])
        );

        // Model User menggunakan cast password => hashed.
        $user->password = $account['password'];

        $user->role = 'karyawan';
        $user->is_active = true;

        $phone = trim((string) ($biodata['phone'] ?? ''));
        $address = trim((string) ($biodata['address'] ?? ''));

        $user->no_hp = $phone !== ''
            ? '+62'.$phone
            : null;

        $user->alamat = $address !== ''
            ? $address
            : null;

        // profil_foto_path sengaja tidak diisi: foto profil akun
        // diunggah terpisah. Pasfoto hanya disimpan di karyawan.pas_foto_path.

        $user->save();

        return $user;
    }

    private function createKaryawan(
        int $userId,
        array $biodata,
        string $photoPath,
        string $ktpPath,
        string $kkPath
    ): Karyawan {
        $karyawan = new Karyawan();

        $karyawan->users_id = $userId;
        $karyawan->jk_karyawan = $biodata['gender'];
        $karyawan->jabatan = $biodata['position'];

        $karyawan->pas_foto_path = $photoPath;
        $karyawan->ktp_path = $ktpPath;
        $karyawan->kk_path = $kkPath;

        $karyawan->save();

        return $karyawan;
    }

    private function createBiometrik(
        int $karyawanId,
        int $fingerprintSlot
    ): void {
        $biometrik = new RegistrasiBiometrik();

        $biometrik->karyawan_id = $karyawanId;
        $biometrik->slot_fingerprint = $fingerprintSlot;

        $biometrik->save();
    }

    private function uniqueViolationField(
        UniqueConstraintViolationException $exception
    ): ?string {
        $message = strtolower($exception->getMessage());

        if (str_contains($message, 'slot_fingerprint')) {
            return 'fingerprintSlot';
        }

        if (str_contains($message, 'email')) {
            return 'accountEmail';
        }

        return null;
    }

    private function discardFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if ($path === null) {
                continue;
            }

            try {
                Storage::disk('public')->delete($path);
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    private function clearDraft(
        EmployeeRegistrationDraft $draft
    ): void {
        try {
            $draft->delete();
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}