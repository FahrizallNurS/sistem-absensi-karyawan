<?php

namespace App\Services\Employees;

use App\Support\Employees\RegistrationSchema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

final class EmployeeRegistrationDraft
{
    private const DIRECTORY = 'employee-registration-drafts';

    public function find(string $id): ?array
    {
        $disk = Storage::disk('local');
        $path = $this->path($id);

        if (! $disk->exists($path)) {
            return null;
        }

        $draft = json_decode($disk->get($path), true, 512, JSON_THROW_ON_ERROR);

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
            array_intersect_key($fields, array_flip(RegistrationSchema::BIODATA_FIELDS))
        );

        $this->write($id, $draft);
    }

    public function updateField(string $id, string $field, mixed $value): void
    {
        $this->assertKnown($field, RegistrationSchema::BIODATA_FIELDS, 'Field tidak dikenal.');

        $this->save($id, [$field => $value]);
    }

    public function setStep(string $id, int $step): void
    {
        if ($step < 1 || $step > RegistrationSchema::totalSteps()) {
            throw new InvalidArgumentException('Tahap tidak valid.');
        }

        $this->modify($id, function (array $draft) use ($step): array {
            $draft['step'] = $step;

            return $draft;
        });
    }

    public function saveDocumentSelection(string $id, string $type, string $name, int $size): void
    {
        $this->assertKnown($type, RegistrationSchema::documentKeys(), 'Jenis dokumen tidak valid.');

        $this->modify($id, function (array $draft) use ($type, $name, $size): array {
            $draft['documents'][$type] = [
                'name' => $name,
                'size_bytes' => $size,
                'simulated' => true,
            ];

            return $draft;
        });
    }

    public function updateAccountField(string $id, string $field, string $value): void
    {
        $this->assertKnown($field, RegistrationSchema::ACCOUNT_FIELDS, 'Field akun tidak dikenal.');

        $this->saveAccountData($id, [$field => $value]);
    }

    public function saveAccountData(string $id, array $data): void
    {
        $this->modify($id, function (array $draft) use ($data): array {
            // Password tidak pernah disimpan ke file draft.
            $draft['account'] = array_replace(
                $draft['account'] ?? [],
                array_intersect_key($data, array_flip(RegistrationSchema::ACCOUNT_FIELDS))
            );

            return $draft;
        });
    }

    public function delete(string $id): void
    {
        $disk = Storage::disk('local');
        $path = $this->path($id);

        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('Gagal menyelesaikan draft.');
        }
    }

    /** Baca draft yang sudah ada, ubah, lalu tulis kembali. */
    private function modify(string $id, callable $change): void
    {
        $this->write($id, $change($this->requireDraft($id)));
    }

    private function assertKnown(string $value, array $allowed, string $message): void
    {
        if (! in_array($value, $allowed, true)) {
            throw new InvalidArgumentException($message);
        }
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
            'version' => RegistrationSchema::DRAFT_VERSION,
            'step' => RegistrationSchema::STEP_BIODATA,
            'fields' => [],
            'documents' => [],
            'account' => array_fill_keys(RegistrationSchema::ACCOUNT_FIELDS, ''),
        ];
    }

    private function write(string $id, array $draft): void
    {
        $draft['version'] = RegistrationSchema::DRAFT_VERSION;
        $draft['updated_at'] = now()->toIso8601String();

        $saved = Storage::disk('local')->put(
            $this->path($id),
            json_encode($draft, JSON_THROW_ON_ERROR)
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

        return self::DIRECTORY.'/'.$id.'.json';
    }
}
