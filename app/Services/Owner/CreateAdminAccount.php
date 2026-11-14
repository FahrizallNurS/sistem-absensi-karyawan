<?php

namespace App\Services\Owner;

use App\Models\Karyawan;
use App\Models\RegistrasiBiometrik;
use App\Models\User;
use App\Services\Employees\EmployeeRecordFactory;
use App\Support\Employees\AdminRegistrationRules;
use App\Support\Employees\EmployeeAccountData;
use App\Support\Employees\RegistrationSchema;
use App\Support\Employees\RegistrationUniqueViolation;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CreateAdminAccount
{
    private const DOCUMENT_DISK = 'owner_documents';

    private const DOCUMENT_DIRECTORY = 'admins';

    private const POSITION = 'Administrator';

    /** Field dokumen pada form => kolom pada tabel karyawan. */
    private const DOCUMENT_COLUMNS = [
        'photo' => 'pas_foto_path',
        'ktp' => 'ktp_path',
        'kk' => 'kk_path',
    ];

    public function __construct(private readonly EmployeeRecordFactory $records) {}

    /**
     * Membuat akun Admin yang sekaligus tercatat sebagai karyawan,
     * sehingga dapat masuk ke panel web maupun aplikasi mobile.
     *
     * @param  array<string, mixed>  $input
     * @param  array<string, UploadedFile|null>  $documents
     * @return array<string, mixed>
     */
    public function create(array $input, array $documents): array
    {
        $validated = $this->validate($input, $documents);
        $account = $this->toAccountData($validated);
        $slot = (int) $validated['fingerprintSlot'];
        $storedPaths = [];

        try {
            [$user, $employee, $biometric] = DB::transaction(
                function () use ($account, $slot, $validated, &$storedPaths): array {
                    return $this->register($account, $slot, $validated, $storedPaths);
                }
            );
        } catch (Throwable $exception) {
            $this->discardFiles($storedPaths);

            throw $this->translate($exception);
        }

        return $this->summarize($user, $employee, $biometric);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, UploadedFile|null>  $documents
     * @return array<string, mixed>
     */
    private function validate(array $input, array $documents): array
    {
        return Validator::make(
            [...$input, ...$documents],
            AdminRegistrationRules::all(),
            AdminRegistrationRules::messages(),
            AdminRegistrationRules::attributes(),
        )->validate();
    }

    /** @param array<string, mixed> $validated */
    private function toAccountData(array $validated): EmployeeAccountData
    {
        return new EmployeeAccountData(
            role: User::ROLE_ADMIN,
            name: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            gender: (string) array_search($validated['gender'], RegistrationSchema::GENDERS, true),
            position: self::POSITION,
            phone: $validated['phone'] ?? null,
            address: $validated['address'] ?? null,
        );
    }

    /**
     * @param  array<string, mixed>  $documents
     * @param  list<string>  $storedPaths  diisi agar file dapat dibersihkan bila transaksi gagal
     * @return array{0: User, 1: Karyawan, 2: RegistrasiBiometrik}
     */
    private function register(EmployeeAccountData $account, int $slot, array $documents, array &$storedPaths): array
    {
        $user = $this->records->createUser($account);
        $paths = $this->storeDocuments($user, $documents, $storedPaths);
        $employee = $this->records->createKaryawan($user, $account, $paths);
        $biometric = $this->records->createBiometrik($employee, $slot);

        return [$user, $employee, $biometric];
    }

    /**
     * @param  array<string, mixed>  $documents
     * @param  list<string>  $storedPaths
     * @return array{pas_foto_path: string, ktp_path: string, kk_path: string}
     */
    private function storeDocuments(User $user, array $documents, array &$storedPaths): array
    {
        $paths = [];

        foreach (self::DOCUMENT_COLUMNS as $field => $column) {
            $path = $documents[$field]->store(
                self::DOCUMENT_DIRECTORY.'/'.$user->id,
                self::DOCUMENT_DISK,
            );

            if (! is_string($path) || $path === '') {
                throw new RuntimeException("Gagal menyimpan dokumen {$field}.");
            }

            $storedPaths[] = $path;
            $paths[$column] = $path;
        }

        return $paths;
    }

    /** @param list<string> $paths */
    private function discardFiles(array $paths): void
    {
        if ($paths === []) {
            return;
        }

        try {
            Storage::disk(self::DOCUMENT_DISK)->delete($paths);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function translate(Throwable $exception): Throwable
    {
        if (! $exception instanceof UniqueConstraintViolationException) {
            return $exception;
        }

        return match (RegistrationUniqueViolation::field($exception)) {
            RegistrationUniqueViolation::SLOT => ValidationException::withMessages([
                'fingerprintSlot' => 'ID-Slot Fingerprint sudah digunakan karyawan lain.',
            ]),
            RegistrationUniqueViolation::EMAIL => ValidationException::withMessages([
                'email' => 'Email tersebut sudah digunakan oleh akun lain.',
            ]),
            default => $exception,
        };
    }

    /** @return array<string, mixed> */
    private function summarize(User $user, Karyawan $employee, RegistrasiBiometrik $biometric): array
    {
        return [
            'name' => $user->nama,
            'email' => $user->email,
            'user_id' => $user->id,
            'employee_id' => $employee->employee_code,
            'admin_id' => 'ADM-'.str_pad((string) $user->id, 3, '0', STR_PAD_LEFT),
            'fingerprint_slot' => RegistrationSchema::formatSlot($biometric->slot_fingerprint),
            'created_at' => $user->created_at->timezone('Asia/Jakarta')->format('d F Y H:i').' WIB',
        ];
    }
}