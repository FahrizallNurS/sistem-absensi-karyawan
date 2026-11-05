<?php

namespace App\Services\Employees;

use App\Support\Employees\RegistrationSchema;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Draft pendaftaran karyawan milik satu Admin.
 *
 * Lokasi: employee-registration-drafts/{admin_id}/{draft_uuid}/draft.json
 *
 * Kepemilikan dijaga oleh path. Draft selalu dicari di bawah ID Admin yang
 * sedang login, sehingga UUID milik Admin lain tidak pernah dapat dibuka.
 * Password tidak pernah ditulis ke draft.
 */
final class EmployeeRegistrationDraft
{
    private const ROOT = 'employee-registration-drafts';

    private const FILE = 'draft.json';

    private const VERSION = 5;

    /** Draft tanpa aktivitas selama ini dianggap ditinggalkan. */
    private const TTL_HOURS = 24;

    private function __construct(
        private readonly int $adminId,
        private readonly string $id,
    ) {
        if ($adminId < 1) {
            throw new InvalidArgumentException('ID admin tidak valid.');
        }

        if (! Str::isUuid($id)) {
            throw new InvalidArgumentException('ID draft tidak valid.');
        }
    }

    /* ---------------------------------------------------------------
     | Pembuatan dan pencarian
     * ------------------------------------------------------------- */

    /** Membuat draft baru dan langsung menuliskannya ke disk. */
    public static function start(int $adminId): self
    {
        $draft = new self($adminId, (string) Str::uuid());

        $draft->write([
            'step' => RegistrationSchema::STEP_BIODATA,
            'fields' => [],
            'documents' => [],
            'account' => array_fill_keys(RegistrationSchema::ACCOUNT_FIELDS, ''),
        ]);

        return $draft;
    }

    /** Membuka draft milik Admin ini berdasarkan ID yang sudah diketahui. */
    public static function open(int $adminId, string $id): self
    {
        return new self($adminId, $id);
    }

    /** Draft terbaru milik Admin ini yang belum kedaluwarsa, atau null. */
    public static function activeFor(int $adminId): ?self
    {
        $latest = null;
        $latestModifiedAt = 0;

        foreach (self::disk()->directories(self::ROOT.'/'.$adminId) as $directory) {
            $id = basename($directory);
            $modifiedAt = self::modifiedAt($directory);

            if (! Str::isUuid($id) || $modifiedAt === null || self::isExpired($modifiedAt)) {
                continue;
            }

            if ($modifiedAt > $latestModifiedAt) {
                $latest = new self($adminId, $id);
                $latestModifiedAt = $modifiedAt;
            }
        }

        return $latest;
    }

    /**
     * Menghapus seluruh draft kedaluwarsa milik semua Admin beserta isinya.
     *
     * @return int jumlah draft yang dihapus
     */
    public static function purgeExpired(): int
    {
        $disk = self::disk();
        $purged = 0;

        foreach ($disk->directories(self::ROOT) as $adminDirectory) {
            foreach ($disk->directories($adminDirectory) as $directory) {
                $modifiedAt = self::modifiedAt($directory);

                // Folder tanpa draft.json tidak dapat dipulihkan: perlakukan sebagai kedaluwarsa.
                if (! Str::isUuid(basename($directory)) || ($modifiedAt !== null && ! self::isExpired($modifiedAt))) {
                    continue;
                }

                if (! $disk->deleteDirectory($directory)) {
                    report(new RuntimeException("Gagal menghapus draft kedaluwarsa: {$directory}"));

                    continue;
                }

                $purged++;
            }
        }

        return $purged;
    }

    /* ---------------------------------------------------------------
     | Membaca dan menulis draft
     * ------------------------------------------------------------- */

    public function id(): string
    {
        return $this->id;
    }

    public function data(): array
    {
        $contents = self::disk()->get($this->path());

        if (! is_string($contents)) {
            throw new RuntimeException('Draft tidak ditemukan.');
        }

        $draft = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($draft)) {
            throw new RuntimeException('Format draft tidak valid.');
        }

        return $draft;
    }

    public function saveFields(array $fields): void
    {
        $this->modify(function (array $draft) use ($fields): array {
            $draft['fields'] = array_replace(
                $draft['fields'] ?? [],
                array_intersect_key($fields, array_flip(RegistrationSchema::BIODATA_FIELDS))
            );

            return $draft;
        });
    }

    public function setStep(int $step): void
    {
        if ($step < 1 || $step > RegistrationSchema::totalSteps()) {
            throw new InvalidArgumentException('Tahap tidak valid.');
        }

        $this->modify(function (array $draft) use ($step): array {
            $draft['step'] = $step;

            return $draft;
        });
    }

    /** Sementara untuk simulasi KTP/KK; digantikan upload nyata pada Tahap 3. */
    public function saveDocumentSelection(string $type, string $name, int $size): void
    {
        RegistrationSchema::document($type);

        $this->modify(function (array $draft) use ($type, $name, $size): array {
            $draft['documents'][$type] = [
                'name' => $name,
                'size_bytes' => $size,
                'simulated' => true,
            ];

            return $draft;
        });
    }

    public function saveAccountData(array $data): void
    {
        $this->modify(function (array $draft) use ($data): array {
            $draft['account'] = array_replace(
                $draft['account'] ?? [],
                array_intersect_key($data, array_flip(RegistrationSchema::ACCOUNT_FIELDS))
            );

            return $draft;
        });
    }

    /** Menghapus draft beserta seluruh isi foldernya. */
    public function delete(): void
    {
        if (! self::disk()->deleteDirectory($this->directory())) {
            throw new RuntimeException('Gagal menghapus draft.');
        }
    }

    /* ---------------------------------------------------------------
     | Internal
     * ------------------------------------------------------------- */

    /** Baca draft, ubah, lalu tulis kembali. Penulisan memperbarui masa aktif draft. */
    private function modify(callable $change): void
    {
        $this->write($change($this->data()));
    }

    private function write(array $draft): void
    {
        $draft['version'] = self::VERSION;

        $saved = self::disk()->put(
            $this->path(),
            json_encode($draft, JSON_THROW_ON_ERROR)
        );

        if (! $saved) {
            throw new RuntimeException('Gagal menyimpan draft.');
        }
    }

    private function directory(): string
    {
        return self::ROOT.'/'.$this->adminId.'/'.$this->id;
    }

    private function path(): string
    {
        return $this->directory().'/'.self::FILE;
    }

    /** Waktu perubahan terakhir draft.json pada folder draft, atau null jika tidak ada. */
    private static function modifiedAt(string $directory): ?int
    {
        $path = $directory.'/'.self::FILE;

        return self::disk()->exists($path) ? self::disk()->lastModified($path) : null;
    }

    private static function isExpired(int $modifiedAt): bool
    {
        return Carbon::createFromTimestamp($modifiedAt)->addHours(self::TTL_HOURS)->isPast();
    }

    private static function disk(): Filesystem
    {
        return Storage::disk('local');
    }
}
