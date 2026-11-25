<?php

namespace App\Livewire\Owner\Employee;

use App\Models\Karyawan;
use App\Support\Profile\ProfilePhoto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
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
        abort_unless(ctype_digit($employeeId), 404);

        $employee = Karyawan::query()
            ->with(['user', 'registrasiBiometrik'])
            ->whereHas('user', fn ($query) => $query->where('role', 'karyawan'))
            ->findOrFail((int) $employeeId);

        $user = $employee->user;

        abort_if($user === null, 404);

        $nameParts = preg_split('/\s+/', trim((string) $user->nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = mb_strtoupper(implode('', array_map(
            static fn (string $part): string => mb_substr($part, 0, 1),
            array_slice($nameParts, 0, 2)
        )));

        $this->employee = [
            'id' => $employee->id,
            'employee_code' => $employee->employee_code,
            'name' => $user->nama,
            'initials' => $initials !== '' ? $initials : 'KY',
            'photo_url' => ProfilePhoto::ownerUrl($user),
            'email' => $user->email,
            'role' => 'Karyawan',
            'status_key' => $user->is_active ? 'aktif' : 'nonaktif',
            'status' => $user->is_active ? 'Aktif' : 'Nonaktif',
            'phone' => $user->no_hp ?: '—',
            'address' => $user->alamat ?: '—',
            'position' => $employee->jabatan ?: '—',
            'gender' => match ($employee->jk_karyawan) {
                'L' => 'Laki-laki',
                'P' => 'Perempuan',
                default => '—',
            },
            'fingerprint_slot' => $employee->registrasiBiometrik?->slot_fingerprint,
        ];

        $this->documents = $this->prepareDocuments($employee);
    }

    public function showDocument(int $index): void
    {
        abort_unless(($this->documents[$index]['available'] ?? false) === true, 404);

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

    private function prepareDocuments(Karyawan $employee): array
    {
        $definitions = [
            'pasfoto' => ['name' => 'Pasfoto', 'path' => $employee->pas_foto_path, 'directory' => 'employee-profile-photos'],
            'ktp' => ['name' => 'Foto KTP', 'path' => $employee->ktp_path, 'directory' => 'employee-ktp'],
            'kk' => ['name' => 'Kartu Keluarga (KK)', 'path' => $employee->kk_path, 'directory' => 'employee-kk'],
        ];

        return array_map(function (string $type, array $document): array {
            $path = $document['path'];
            $available = is_string($path)
                && $path !== ''
                && str_starts_with($path, $document['directory'].'/')
                && ! str_contains($path, '..')
                && Storage::disk('public')->exists($path);
            $filename = $available ? basename($path) : null;
            $extension = strtolower(pathinfo((string) $filename, PATHINFO_EXTENSION));

            return [
                'type' => $type,
                'name' => $document['name'],
                'filename' => $filename,
                'file_type' => $extension === 'pdf' ? 'pdf' : 'image',
                'available' => $available,
                'view_url' => $available
                    ? route('owner.karyawan.document.view', ['employeeId' => $this->employee['id'], 'type' => $type])
                    : null,
                'download_url' => $available
                    ? route('owner.karyawan.document.download', ['employeeId' => $this->employee['id'], 'type' => $type])
                    : null,
            ];
        }, array_keys($definitions), array_values($definitions));
    }
}
