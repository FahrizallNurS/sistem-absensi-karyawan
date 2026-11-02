<?php

namespace App\Actions\Employees;

use App\Models\User;
use App\Services\Employees\EmployeeRegistrationDraft;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class FinalizeEmployeeRegistration
{
    public function __construct(private readonly EmployeeRegistrationDraft $drafts)
    {
    }

    public function handle(string $draftId, array $validatedInput, ?UploadedFile $photo = null): User
    {
        foreach (['biodata', 'documents', 'account'] as $section) {
            if (! isset($validatedInput[$section]) || ! is_array($validatedInput[$section])) {
                throw new InvalidArgumentException('Data pendaftaran tidak lengkap.');
            }
        }

        $biodata = $validatedInput['biodata'];
        $account = $validatedInput['account'];
        $photoPath = null;

        try {
            if ($photo !== null) {
                // Storage privat; file hanya dipertahankan jika akun berhasil dibuat.
                $photoPath = $photo->store('employee-profile-photos', 'local');
                if (! is_string($photoPath) || $photoPath === '') {
                    throw new RuntimeException('Gagal menyimpan pasfoto.');
                }
            }

            $user = new User();
            $user->nama = trim((string) $biodata['name']);
            $user->email = mb_strtolower(trim((string) $account['accountEmail']));
            $user->password = $account['password']; // Model User menggunakan cast "hashed".
            $user->role = 'karyawan';
            $user->is_active = true;
            $phone = trim((string) ($biodata['phone'] ?? ''));
            $address = trim((string) ($biodata['address'] ?? ''));
            $user->no_hp = $phone === '' ? null : '+62'.$phone;
            $user->alamat = $address === '' ? null : $address;
            $user->profil_foto_path = $photoPath;
            $user->save();
        } catch (UniqueConstraintViolationException $exception) {
            $this->discardPhoto($photoPath);
            throw ValidationException::withMessages([
                'accountEmail' => 'Email sudah digunakan akun lain.',
            ]);
        } catch (Throwable $exception) {
            $this->discardPhoto($photoPath);
            throw $exception;
        }

        // Draft hanya dibersihkan setelah INSERT berhasil; kegagalan cleanup
        // tidak boleh menjadikan pendaftaran sukses terlihat sebagai gagal.
        try {
            $this->drafts->delete($draftId);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $user;
    }

    private function discardPhoto(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}
