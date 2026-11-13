<?php

namespace App\Livewire\Owner\Employee;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('owner.layouts.app', ['title' => 'Detail Karyawan', 'livewirePage' => true])]
class Detail extends Component
{
    #[Locked]
    public array $employee = [];

    #[Locked]
    public array $documents = [];

    #[Locked]
    public ?int $previewDocumentIndex = null;

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(string $employeeId): void
    {
        $samples = require resource_path('data/owner-panel-samples.php');
        $employee = collect($samples['employees'])->firstWhere('id', $employeeId);

        abort_unless($employee !== null && ($employee['office'] ?? null) === 'crog', 404);

        $this->employee = $employee;
        $this->documents = $this->prepareDocuments($employee);
    }

    public function showDocument(int $index): void
    {
        abort_unless(isset($this->documents[$index]), 404);

        $this->previewDocumentIndex = $index;
    }

    public function closeDocumentPreview(): void
    {
        $this->previewDocumentIndex = null;
    }

    #[Computed]
    public function previewDocument(): ?array
    {
        return $this->previewDocumentIndex === null
            ? null
            : ($this->documents[$this->previewDocumentIndex] ?? null);
    }

    public function render(): View
    {
        return view('livewire.owner.employee.detail');
    }

    private function prepareDocuments(array $employee): array
    {
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $employee['name'] ?? 'karyawan'), '-'));
        $fallbacks = [
            ['filename' => "pasfoto-{$slug}-dummy.jpg", 'path' => 'owner/documents/dummy/pasfoto-sample.jpg'],
            ['filename' => "foto-ktp-{$slug}-dummy.jpg", 'path' => 'owner/documents/dummy/foto-ktp-sample.jpg'],
            ['filename' => "kartu-keluarga-{$slug}-dummy.jpg", 'path' => 'owner/documents/dummy/kartu-keluarga-preview.jpg'],
        ];

        return array_map(function (array $document, int $index) use ($fallbacks): array {
            $fallback = $fallbacks[$index] ?? $fallbacks[0];
            $path = $document['path'] ?? $fallback['path'];
            $filename = $document['filename'] ?? (isset($document['path']) ? basename($path) : $fallback['filename']);
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $rawType = strtolower((string) ($document['type'] ?? ''));
            $type = in_array($rawType, ['pdf', 'application/pdf'], true) || $extension === 'pdf' ? 'pdf' : 'image';
            $previewPath = $document['preview'] ?? ($type === 'pdf' ? $fallback['path'] : $path);
            $url = $document['url'] ?? asset($path);

            return [
                'name' => $document['name'] ?? 'Dokumen Pendukung',
                'filename' => $filename,
                'type' => $type,
                'url' => $url,
                'preview_url' => $document['preview_url'] ?? asset($previewPath),
                'download_url' => $document['download_url'] ?? $url,
            ];
        }, $employee['documents'] ?? [], array_keys($employee['documents'] ?? []));
    }
}
