<?php

namespace App\Support\Drafts;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class EmployeeRegistrationDraft
{
    private const DIRECTORY = 'employee-registration-drafts';

    public const DOCUMENT_KEYS = [
        'pasfoto',
        'ktp',
        'kk',
    ];

    public const BIODATA_FIELDS = [
        'name',
        'gender',
        'phone',
        'position',
        'address',
    ];

    public function find(string $id): ?array
    {
        $disk = Storage::disk('local');
        $path = $this->path($id);

        if (! $disk->exists($path)) {
            return null;
        }

        $draft = json_decode(
            $disk->get($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (! is_array($draft)) {
            throw new RuntimeException('Format draft tidak valid.');
        }

        return $draft;
    }

    public function save(string $id, array $fields): void
    {
        $draft = $this->find($id) ?? $this->emptyDraft();

        $draft['fields'] = array_replace(
            $draft['fields'] ?? [],
            array_intersect_key(
                $fields,
                array_flip(self::BIODATA_FIELDS)
            )
        );

        $this->write($id, $draft);
    }

    public function updateField(
        string $id,
        string $field,
        mixed $value
    ): void {
        if (! in_array($field, self::BIODATA_FIELDS, true)) {
            throw new InvalidArgumentException('Field tidak dikenal.');
        }

        $this->save($id, [$field => $value]);
    }

    public function setStep(string $id, int $step): void
    {
        if ($step < 1 || $step > 4) {
            throw new InvalidArgumentException('Tahap tidak valid.');
        }

        $draft = $this->requireDraft($id);

        $draft['step'] = $step;

        $this->write($id, $draft);
    }

    public function saveDocumentSelection(
        string $id,
        string $type,
        string $name,
        int $size
    ): void {
        if (! in_array($type, self::DOCUMENT_KEYS, true)) {
            throw new InvalidArgumentException('Jenis dokumen tidak valid.');
        }

        $draft = $this->requireDraft($id);

        $draft['documents'][$type] = [
            'name' => $name,
            'size_bytes' => $size,
            'simulated' => true,
        ];

        $this->write($id, $draft);
    }

    // Hanya email yang disimpan.
    // Password tidak boleh masuk ke draft.
    public function saveAccountEmail(
        string $id,
        string $email
    ): void {
        $draft = $this->requireDraft($id);

        $draft['account']['email'] = $email;

        $this->write($id, $draft);
    }

    private function requireDraft(string $id): array
    {
        $draft = $this->find($id);

        if ($draft === null) {
            throw new RuntimeException('Draft tidak ditemukan.');
        }

        return $draft;
    }

    private function emptyDraft(): array
    {
        return [
            'version' => 3,
            'step' => 1,
            'fields' => [],
            'documents' => [],
            'account' => [
                'email' => '',
            ],
        ];
    }

    private function write(string $id, array $draft): void
    {
        $draft['version'] = 3;
        $draft['updated_at'] = now()->toIso8601String();

        $saved = Storage::disk('local')->put(
            $this->path($id),
            json_encode(
                $draft,
                JSON_THROW_ON_ERROR
            )
        );

        if (! $saved) {
            throw new RuntimeException('Gagal menyimpan draft.');
        }
    }

    private function path(string $id): string
    {
        if (! Str::isUuid($id)) {
            throw new InvalidArgumentException('ID draft tidak valid.');
        }

        return self::DIRECTORY . '/' . $id . '.json';
    }
}
