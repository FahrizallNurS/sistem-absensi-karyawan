<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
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

    public function userPhoto(Request $request, int $userId): StreamedResponse
    {
        abort_unless($request->user()?->canAccessOwnerPanel(), 403);

        $user = User::query()->findOrFail($userId);
        $path = $user->profil_foto_path;
        abort_unless(is_string($path) && $path !== '', 404);

        if (
            str_starts_with($path, 'user-profile-photos/')
            || str_starts_with($path, 'profile-photos/')
        ) {
            $disk = Storage::disk('public');
        } elseif (
            ($user->role === 'owner' && str_starts_with($path, 'owner-profiles/'.$user->id.'/'))
            || ($user->role === 'admin' && str_starts_with($path, 'admins/'.$user->id.'/'))
        ) {
            $disk = Storage::disk('owner_documents');
        } else {
            abort(404);
        }

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
