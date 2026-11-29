<?php

namespace App\Actions\Employees;

use App\Models\User;
use App\Services\Employees\EmployeeRecordFactory;
use App\Services\Employees\EmployeeRegistrationDraft;
use App\Support\Employees\EmployeeAccountData;
use App\Support\Employees\EmployeeRegistrationRules;
use App\Support\Employees\RegistrationUniqueViolation;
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
    public function __construct(private readonly EmployeeRecordFactory $records)
    {
    }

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

        $account = new EmployeeAccountData(
            role: User::ROLE_KARYAWAN,
            name: (string) $biodata['name'],
            email: (string) $validated['accountEmail'],
            password: (string) $validated['password'],
            gender: (string) $biodata['gender'],
            position: (string) $biodata['position'],
            phone: $biodata['phone'] ?? null,
            address: $biodata['address'] ?? null,
        );

        // "001" disimpan sebagai integer 1.
        $fingerprintSlot = (int) $validated['fingerprintSlot'];

        $photoPath = null;
        $ktpPath = null;
        $kkPath = null;

        try {
            $user = DB::transaction(function () use (
                $account,
                $fingerprintSlot,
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

                // profil_foto_path sengaja tidak diisi: foto profil akun
                // diunggah terpisah. Pasfoto hanya disimpan di karyawan.pas_foto_path.
                $user = $this->records->createUser($account);

                $karyawan = $this->records->createKaryawan($user, $account, [
                    'pas_foto_path' => $photoPath,
                    'ktp_path' => $ktpPath,
                    'kk_path' => $kkPath,
                ]);

                $this->records->createBiometrik($karyawan, $fingerprintSlot);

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
                'profilePhoto' => EmployeeRegistrationRules::document('pasfoto'),
                'ktpPhoto' => EmployeeRegistrationRules::document('ktp'),
                'kkPhoto' => EmployeeRegistrationRules::document('kk'),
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
        ?UploadedFile $file,
        string $directory,
        string $label
    ): ?string {
        if ($file === null) {
            return null;
        }

        $path = $file->store($directory, 'public');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException(
                'Gagal menyimpan dokumen '.$label.'.'
            );
        }

        return $path;
    }

    private function uniqueViolationField(
        UniqueConstraintViolationException $exception
    ): ?string {
        return match (RegistrationUniqueViolation::field($exception)) {
            RegistrationUniqueViolation::EMAIL => 'accountEmail',
            RegistrationUniqueViolation::SLOT => 'fingerprintSlot',
            default => null,
        };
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