<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class EmployeeDocumentController extends Controller
{
    private const DOCUMENTS = [
        'pasfoto' => ['field' => 'pas_foto_path', 'directory' => 'employee-profile-photos'],
        'ktp' => ['field' => 'ktp_path', 'directory' => 'employee-ktp'],
        'kk' => ['field' => 'kk_path', 'directory' => 'employee-kk'],
    ];

    public function view(Request $request, int $employeeId, string $type): BinaryFileResponse
    {
        return $this->stream($request, $employeeId, $type, false);
    }

    public function download(Request $request, int $employeeId, string $type): BinaryFileResponse
    {
        return $this->stream($request, $employeeId, $type, true);
    }

    private function stream(Request $request, int $employeeId, string $type, bool $download): BinaryFileResponse
    {
        abort_unless($request->user()?->canAccessOwnerPanel(), 403);

        $document = self::DOCUMENTS[$type] ?? abort(404);
        $employee = Karyawan::query()
            ->whereHas('user', fn ($query) => $query->where('role', 'karyawan'))
            ->findOrFail($employeeId);
        $path = $employee->{$document['field']};
        $prefix = $document['directory'].'/';

        abort_unless(
            is_string($path)
            && str_starts_with($path, $prefix)
            && ! str_contains($path, '..'),
            404,
        );

        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);

        $root = realpath($disk->path(''));
        $file = realpath($disk->path($path));

        abort_unless(
            $root !== false
            && $file !== false
            && str_starts_with($file, $root.DIRECTORY_SEPARATOR)
            && is_file($file),
            404,
        );

        $mime = mime_content_type($file) ?: 'application/octet-stream';
        abort_unless(in_array($mime, [
            'application/pdf',
            'image/jpeg',
            'image/png',
        ], true), 404);

        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ];

        return $download
            ? response()->download($file, basename($file), $headers)
            : response()->file($file, $headers);
    }
}
