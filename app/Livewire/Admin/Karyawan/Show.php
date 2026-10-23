<?php

namespace App\Livewire\Admin\Karyawan;

use App\Support\Mock\EmployeeData;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts::admin', [
    'title' => 'Detail Karyawan | Presensi Pintar',
])]
class Show extends Component
{
    #[Locked]
    public int $employeeId;

    #[Locked]
    public string $backUrl;

    public bool $isEditing = false;

    public array $form = [];

    // Hanya nama file simulasi, bukan isi file.
    public array $replacementNames = [];

    public ?string $notice = null;

    public function mount(string $employee): void
    {
        abort_unless(ctype_digit($employee), 404);

        $this->employeeId = (int) $employee;

        abort_if(
            EmployeeData::find($this->employeeId) === null,
            404
        );

        $this->backUrl = $this->buildBackUrl();

        $this->loadForm();
    }

    private function loadForm(): void
    {
        $employee = EmployeeData::find($this->employeeId);

        abort_if($employee === null, 404);

        $fields = [
            'name',
            'address',
            'gender',
            'phone',
            'position',
            'email',
        ];

        $this->form = array_intersect_key(
            $employee,
            array_flip($fields)
        );

        $this->replacementNames = [];

        $this->resetValidation();
    }

    public function startEditing(): void
    {
        $this->loadForm();

        $this->notice = null;
        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->loadForm();

        $this->notice = null;
        $this->isEditing = false;
    }

    public function saveChanges(): void
    {
        if (! $this->isEditing) {
            return;
        }

        $validated = $this->validate([
            'form.name' => [
                'required', 'string', 'min:2', 'max:150',
            ],
            'form.address' => [
                'required', 'string', 'max:500',
            ],
            'form.gender' => [
                'required', 'in:Laki-laki,Perempuan',
            ],
            'form.phone' => [
                'required', 'string', 'min:8', 'max:25',
            ],
            'form.position' => [
                'required', 'string', 'max:150',
            ],
            'form.email' => [
                'required', 'email:rfc', 'max:255',
            ],
            'replacementNames' => [
                'array',
            ],
            'replacementNames.*' => [
                'string', 'max:255',
            ],
        ], [
            'required' => ':attribute wajib diisi.',
            'email' => 'Format email tidak valid.',
            'min' => ':attribute terlalu pendek.',
            'max' => ':attribute terlalu panjang.',
            'in' => ':attribute tidak valid.',
        ], [
            'form.name' => 'Nama lengkap',
            'form.address' => 'Alamat',
            'form.gender' => 'Jenis kelamin',
            'form.phone' => 'Nomor HP',
            'form.position' => 'Jabatan',
            'form.email' => 'Email login',
        ]);

        // Periksa email tidak digunakan karyawan lain.
        $email = mb_strtolower(
            trim($validated['form']['email'])
        );

        foreach (EmployeeData::all() as $employee) {
            if (
                $employee['id'] !== $this->employeeId
                && mb_strtolower($employee['email']) === $email
            ) {
                $this->addError(
                    'form.email',
                    'Email sudah digunakan karyawan lain.'
                );

                return;
            }
        }

        $data = $validated['form'];

        $data['name'] = trim($data['name']);
        $data['address'] = trim($data['address']);
        $data['position'] = trim($data['position']);
        $data['phone'] = trim($data['phone']);
        $data['email'] = $email;

        $existing = EmployeeData::find($this->employeeId);

        abort_if($existing === null, 404);

        $documentNames = $existing['document_names'] ?? [];

        // Hanya menyimpan nama berkas, tanpa upload.
        foreach (
            ($validated['replacementNames'] ?? [])
            as $key => $filename
        ) {
            if (! in_array(
                $key,
                ['pasfoto', 'ktp', 'kk'],
                true
            )) {
                continue;
            }

            if (trim($filename) !== '') {
                $documentNames[$key] = basename(
                    str_replace('\\', '/', $filename)
                );
            }
        }

        $data['document_names'] = $documentNames;

        EmployeeData::update(
            $this->employeeId,
            $data
        );

        $this->loadForm();

        $this->isEditing = false;

        $this->notice = 'Perubahan berhasil disimpan '
            . 'dalam session simulasi.';
    }

    private function buildBackUrl(): string
    {
        $search = request()->query('search', '');
        $status = request()->query('status', 'semua');
        $page = request()->query('page', 1);

        $search = is_string($search)
            ? mb_substr(trim($search), 0, 120)
            : '';

        $status = is_string($status)
            && in_array(
                $status,
                ['semua', 'aktif', 'nonaktif'],
                true
            )
            ? $status
            : 'semua';

        $page = filter_var(
            $page,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        ) ?: 1;

        return route('admin.karyawan.index', [
            'search' => $search,
            'status' => $status,
            'page' => $page,
        ]);
    }

    public function render(): View
    {
        $employee = EmployeeData::find($this->employeeId);

        abort_if($employee === null, 404);

        return view('livewire.admin.karyawan.show', [
            'employee' => $employee,
            'backUrl' => $this->backUrl,
        ]);
    }
}
