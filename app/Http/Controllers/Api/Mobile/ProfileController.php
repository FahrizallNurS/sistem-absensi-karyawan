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
    private const PHOTO_DIR = 'user-profile-photos';

    public function update(UpdateProfileRequest $request): UserResource
    {
        $user = $request->user();
        $data = $request->validated();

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
        $user->email = $data['email'];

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

        // Hapus foto profil lama (file ini milik foto profil saja).
        if ($oldPath && $oldPath !== $newPath) {
            Storage::disk(self::PHOTO_DISK)->delete($oldPath);
        }

        return new UserResource($user);
    }

    /**
     * GET /api/v1/mobile/me/photo
     */
    public function photo(Request $request): StreamedResponse
    {
        $path = $request->user()->profil_foto_path;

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