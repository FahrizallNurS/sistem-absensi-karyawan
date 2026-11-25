<?php

namespace App\Support\Submissions;

use App\Enums\JenisPengajuan;
use App\Exceptions\Mobile\MobileSubmissionException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class SubmissionAttachmentStorage
{
    private const DISK = 'public';

    public function store(UploadedFile $file, JenisPengajuan $jenis): string
    {
        $path = $file->store('pengajuan/'.$jenis->value, self::DISK);

        if (! is_string($path) || $path === '') {
            throw MobileSubmissionException::attachmentStoreFailed();
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if (blank($path)) {
            return;
        }

        $this->disk()->delete($path);
    }

    /** Apakah berkas lampiran benar-benar ada di penyimpanan. */
    public function exists(?string $path): bool
    {
        return filled($path) && $this->disk()->exists($path);
    }

    public function response(string $path): StreamedResponse
    {
        abort_unless($this->exists($path), 404, 'Lampiran tidak ditemukan.');

        return $this->disk()->response($path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    private function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(self::DISK);

        return $disk;
    }
}