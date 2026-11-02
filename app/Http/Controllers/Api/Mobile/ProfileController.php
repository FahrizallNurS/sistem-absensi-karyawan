<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Mobile\UpdatePhotoRequest;
use App\Http\Requests\Api\Mobile\UpdateProfileRequest;
use App\Http\Resources\Api\Mobile\UserResource;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class ProfileController extends Controller
{
    private const PHOTO_DISK = 'local';                       
    private const PHOTO_DIR = 'employee-profile-photos';

    /**
     * PATCH /api/v1/mobile/me
     * Ubah nama, email, no_hp, alamat, dan (opsional) password.
     */
    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $data = $request->validated(); // hanya field yang lolos rules()

        $passwordChanged = ! empty($data['password']);

        if ($passwordChanged) {
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['Password saat ini tidak sesuai.'],
                ]);
            }

            
            $user->password = $data['password'];
        }

        $user->nama = trim($data['nama']);
        $user->email = $data['email']; // sudah lowercase dari prepareForValidation()

        if (array_key_exists('no_hp', $data)) {
            $user->no_hp = $data['no_hp'];
        }
        if (array_key_exists('alamat', $data)) {
            $user->alamat = $data['alamat'];
        }

        $user->save();

        if ($passwordChanged) {
            $user->tokens()
                ->where('id', '!=', $user->currentAccessToken()->id)
                ->delete();
        }

        return new UserResource($user);
    }

    /**
     * POST /api/v1/mobile/me/photo   (multipart/form-data, field: foto)
     */
    public function updatePhoto(UpdatePhotoRequest $request): UserResource
    {
        $user = $request->user();
        $oldPath = $user->profil_foto_path;

        $newPath = $request->file('foto')->store(self::PHOTO_DIR, self::PHOTO_DISK);

        if (! is_string($newPath) || $newPath === '') {
            throw ValidationException::withMessages([
                'foto' => ['Foto gagal disimpan. Coba lagi.'],
            ]);
        }

        try {
            $user->profil_foto_path = $newPath;
            $user->save();
        } catch (Throwable $e) {
            // DB gagal -> jangan tinggalkan file yatim di storage.
            Storage::disk(self::PHOTO_DISK)->delete($newPath);
            throw $e;
        }

        if ($oldPath && $oldPath !== $newPath) {
            $stillUsedAsPasFoto = $user->karyawan()
                ->where('pas_foto_path', $oldPath)
                ->exists();

            if (! $stillUsedAsPasFoto) {
                Storage::disk(self::PHOTO_DISK)->delete($oldPath);
            }
        }

        return new UserResource($user);
    }

    public function photo(Request $request): StreamedResponse
    {
        $path = $request->user()->profil_foto_path;

        // Storage::disk() di-type sebagai interface Filesystem yang tidak punya
        // response(). Anotasi ini memberi tahu editor tipe aslinya.
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(self::PHOTO_DISK);

        abort_if(
            ! $path || ! $disk->exists($path),
            404,
            'Foto profil belum ada.'
        );

        return $disk->response($path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}