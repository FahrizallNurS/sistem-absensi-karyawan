<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\AdminDocument;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDocumentController extends Controller
{
    private const DOCUMENTS = [
        'photo' => [
            'field' => 'pas_foto_path',
            'label' => 'Pasfoto',
            'rules' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ],
        'ktp' => [
            'field' => 'ktp_path',
            'label' => 'KTP',
            'rules' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ],
        'kk' => [
            'field' => 'kk_path',
            'label' => 'Kartu Keluarga (KK)',
            'rules' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ],
    ];

    public function update(Request $request, int $adminId, string $type): RedirectResponse
    {
        abort_unless($request->user()?->canAccessOwnerPanel(), 403);
        $document = self::DOCUMENTS[$type] ?? abort(404);
        $admin = User::query()->where('role', 'admin')->findOrFail($adminId);
        $validated = $request->validate(['file' => $document['rules']], [
            'file.required' => 'Pilih file dokumen terlebih dahulu.',
            'file.mimes' => 'Format dokumen tidak didukung.',
            'file.max' => $type === 'photo'
                ? 'Ukuran pasfoto maksimal 2 MB.'
                : 'Ukuran dokumen maksimal 5 MB.',
        ]);

        $employee = $admin->karyawan;
        $adminDocuments = AdminDocument::query()->firstOrNew(['user_id' => $admin->id]);
        $field = $document['field'];
        $oldPath = $employee?->{$field}
            ?: $adminDocuments->{$field}
            ?: ($type === 'photo' ? $admin->profil_foto_path : null);
        $directory = 'admins/' . $admin->id;
        $newPath = $validated['file']->store($directory, 'owner_documents');

        if (! is_string($newPath) || $newPath === '') {
            throw ValidationException::withMessages([
                'file' => 'Dokumen gagal disimpan. Silakan coba kembali.',
            ]);
        }

        try {
            DB::transaction(function () use ($admin, $employee, $adminDocuments, $field, $type, $newPath): void {
                if ($employee !== null) {
                    $employee->{$field} = $newPath;
                    $employee->save();
                } else {
                    $adminDocuments->{$field} = $newPath;
                    $adminDocuments->save();
                }

                if ($type === 'photo') {
                    $admin->profil_foto_path = $newPath;
                    $admin->save();
                }
            });
        } catch (\Throwable $exception) {
            Storage::disk('owner_documents')->delete($newPath);
            throw $exception;
        }

        if (
            is_string($oldPath)
            && str_starts_with($oldPath, $directory . '/')
            && $oldPath !== $newPath
        ) {
            Storage::disk('owner_documents')->delete($oldPath);
        }

        return back()->with('admin_document_success', $document['label'] . ' berhasil disimpan.');
    }

    public function view(Request $request, int $adminId, string $type): StreamedResponse
    {
        return $this->stream($request, $adminId, $type, false);
    }

    public function download(Request $request, int $adminId, string $type): StreamedResponse
    {
        return $this->stream($request, $adminId, $type, true);
    }

    private function stream(Request $request, int $adminId, string $type, bool $download): StreamedResponse
    {
        abort_unless($request->user()?->canAccessOwnerPanel(), 403);
        $document = self::DOCUMENTS[$type] ?? abort(404);
        $admin = User::query()->where('role', 'admin')->with('karyawan')->findOrFail($adminId);
        $adminDocuments = AdminDocument::query()->where('user_id', $admin->id)->first();
        $field = $document['field'];
        $path = $admin->karyawan?->{$field}
            ?: $adminDocuments?->{$field}
            ?: ($type === 'photo' ? $admin->profil_foto_path : null);

        abort_unless(is_string($path) && str_starts_with($path, 'admins/' . $admin->id . '/'), 404);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('owner_documents');
        abort_unless($disk->exists($path), 404);

        $filename = basename($path);
        $headers = [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        return $download
            ? $disk->download($path, $filename, $headers)
            : $disk->response($path, $filename, $headers, 'inline');
    }
}
