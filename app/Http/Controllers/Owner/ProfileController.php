<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        abort_unless($user?->canAccessOwnerPanel(), 403);

        $gender = match ($user->jenis_kelamin) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '',
        };
        $phone = preg_replace('/\D+/', '', (string) $user->no_hp);
        if (str_starts_with($phone, '62')) {
            $phone = substr($phone, 2);
        }
        $phone = ltrim($phone, '0');

        return view('owner.pages.kelola-profil', [
            'profile' => [
                'display_name' => $user->nama,
                'full_name' => $user->nama,
                'email' => $user->email,
                'gender' => $gender,
                'phone' => $phone,
                'address' => $user->alamat ?? '',
                'position' => 'Owner',
                'photo_url' => $user->profil_foto_path
                    ? route('owner.profil.photo', ['v' => $user->updated_at?->timestamp])
                    : '',
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->canAccessOwnerPanel(), 403);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['Laki-laki', 'Perempuan'])],
            'phone' => ['nullable', 'string', 'regex:/^8[0-9]{7,12}$/'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'full_name.required' => 'Nama lengkap wajib diisi.',
            'gender.in' => 'Jenis kelamin yang dipilih tidak valid.',
            'phone.regex' => 'Nomor HP harus 8–13 digit dan diawali angka 8. Masukkan tanpa 0 atau +62.',
        ]);

        $user->nama = trim($validated['full_name']);
        $user->jenis_kelamin = match ($validated['gender'] ?? null) {
            'Laki-laki' => 'L',
            'Perempuan' => 'P',
            default => null,
        };
        $user->no_hp = filled($validated['phone'] ?? null)
            ? '+62' . trim($validated['phone'])
            : null;
        $user->alamat = filled($validated['address'] ?? null)
            ? trim($validated['address'])
            : null;
        $user->save();

        return response()->json([
            'message' => 'Perubahan profil berhasil disimpan.',
            'data' => [
                'full_name' => $user->nama,
                'gender' => match ($user->jenis_kelamin) {
                    'L' => 'Laki-laki',
                    'P' => 'Perempuan',
                    default => '',
                },
                'phone' => $validated['phone'] ?? '',
                'address' => $user->alamat ?? '',
            ],
        ]);
    }

    public function updatePhoto(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->canAccessOwnerPanel(), 403);

        $validated = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'photo.required' => 'Pilih foto profil terlebih dahulu.',
            'photo.image' => 'File yang dipilih harus berupa gambar.',
            'photo.mimes' => 'Foto profil harus berformat JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $disk = Storage::disk('owner_documents');
        $oldPath = $user->profil_foto_path;
        $directory = 'owner-profiles/' . $user->id;
        $newPath = $validated['photo']->store($directory, 'owner_documents');

        if (! is_string($newPath) || $newPath === '') {
            return response()->json([
                'message' => 'Foto profil gagal disimpan. Silakan coba kembali.',
            ], 500);
        }

        try {
            $user->profil_foto_path = $newPath;
            $user->save();
        } catch (\Throwable $exception) {
            $disk->delete($newPath);
            throw $exception;
        }

        if (
            is_string($oldPath)
            && str_starts_with($oldPath, $directory . '/')
            && $oldPath !== $newPath
        ) {
            $disk->delete($oldPath);
        }

        return response()->json([
            'message' => 'Foto profil berhasil disimpan.',
            'data' => [
                'photo_url' => route('owner.profil.photo', ['v' => $user->updated_at?->timestamp]),
            ],
        ]);
    }

    public function photo(Request $request): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user?->canAccessOwnerPanel(), 403);

        $path = $user->profil_foto_path;
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('owner_documents');

        abort_if(! $path || ! $disk->exists($path), 404, 'Foto profil belum tersedia.');

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->canAccessOwnerPanel(), 403);

        $validated = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => [
                'required',
                'string',
                'min:8',
                'max:72',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
                'confirmed',
            ],
        ], [
            'current_password' => 'Password saat ini tidak sesuai.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.regex' => 'Password baru harus mengandung huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user->password = $validated['password'];
        $user->save();

        return response()->json([
            'message' => 'Password akun berhasil diperbarui.',
        ]);
    }
}
