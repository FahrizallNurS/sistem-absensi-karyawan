<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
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
}
