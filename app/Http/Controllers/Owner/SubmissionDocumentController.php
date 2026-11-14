<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\PengajuanCuti;
use App\Models\PengajuanIzin;
use App\Models\PengajuanLembur;
use App\Models\PengajuanReimbursement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class SubmissionDocumentController extends Controller
{
    private const TYPES = ['izin', 'cuti', 'lembur', 'reimbursement'];

    public function view(Request $request, string $type, int $requestId, string $attachmentType): BinaryFileResponse
    {
        abort_unless($request->user()?->canAccessOwnerPanel(), 403);
        abort_unless(in_array($type, self::TYPES, true), 404);
        abort_unless(in_array($attachmentType, ['employee', 'approval'], true), 404);

        $model = match ($type) {
            'izin' => PengajuanIzin::class,
            'cuti' => PengajuanCuti::class,
            'lembur' => PengajuanLembur::class,
            'reimbursement' => PengajuanReimbursement::class,
        };

        abort_if($attachmentType === 'approval' && $type !== 'reimbursement', 404);

        $submission = $model::query()
            ->whereHas('karyawan.user', fn ($user) => $user->whereIn('role', ['admin', 'karyawan']))
            ->findOrFail($requestId);

        $path = $attachmentType === 'approval'
            ? $submission->bukti_transfer_path
            : $submission->file_lampiran_path;

        abort_unless(is_string($path) && $path !== '' && ! str_contains($path, '..'), 404);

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
        abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true), 404);

        return response()->file($file, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }
}
