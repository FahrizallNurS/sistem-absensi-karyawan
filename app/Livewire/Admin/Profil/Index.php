<?php

namespace App\Livewire\Admin\Profil;

use App\Mock\AdminProfileData;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::admin', [
    'title' => 'Profil Saya | Presensi Pintar',
])]
class Index extends Component
{
    public bool $isEditing = false;

    public bool $isPasswordEditing = false;

    public array $form = [];

    public array $passwordForm = [
        'current' => '',
        'new' => '',
        'confirmation' => '',
    ];

    public ?string $notice = null;

    public function mount(): void
    {
        $this->resetProfileForm();
    }

    private function resetProfileForm(): void
    {
        $profile = AdminProfileData::get();

        $this->form = array_intersect_key($profile, array_flip([
            'name', 'gender', 'phone', 'address',
        ]));

        $this->resetValidation();
    }

    public function startEditing(): void
    {
        if ($this->isPasswordEditing) {
            return;
        }

        $this->resetProfileForm();
        $this->notice = null;
        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        $this->resetProfileForm();
        $this->isEditing = false;
        $this->notice = null;
    }

    public function saveProfile(): void
    {
        if (! $this->isEditing || $this->isPasswordEditing) {
            return;
        }

        $data = $this->validate([
            'form.name' => ['required', 'string', 'min:2', 'max:150'],
            'form.gender' => ['required', 'in:Laki-laki,Perempuan'],
            'form.phone' => ['required', 'string', 'min:8', 'max:25', 'regex:/^[0-9+() .-]+$/'],
            'form.address' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'required' => ':attribute wajib diisi.',
            'in' => ':attribute tidak valid.',
            'regex' => 'Format :attribute tidak valid.',
        ], [
            'form.name' => 'Nama lengkap',
            'form.gender' => 'Jenis kelamin',
            'form.phone' => 'Nomor HP',
            'form.address' => 'Alamat',
        ])['form'];

        AdminProfileData::update([
            'name' => trim($data['name']),
            'gender' => $data['gender'],
            'phone' => trim($data['phone']),
            'address' => trim($data['address']),
        ]);

        // Full navigation memastikan header dan sidebar membaca session terbaru.
        session()->flash('admin_profile_notice', 'Biodata berhasil disimpan (simulasi frontend).');
        $this->redirectRoute('admin.profil.index');
    }

    public function startPasswordEditing(): void
    {
        if ($this->isEditing) {
            return;
        }

        $this->resetPasswordForm();
        $this->notice = null;
        $this->isPasswordEditing = true;
    }

    public function cancelPasswordEditing(): void
    {
        $this->isPasswordEditing = false;
        $this->resetPasswordForm();
        $this->notice = null;
    }

    public function savePassword(): void
    {
        if (! $this->isPasswordEditing || $this->isEditing) {
            return;
        }

        $this->validate([
            'passwordForm.current' => ['required', 'string'],
            'passwordForm.new' => [
                'required', 'string', 'min:8', 'max:128',
                'different:passwordForm.current',
            ],
            'passwordForm.confirmation' => [
                'required', 'same:passwordForm.new',
            ],
        ], [
            'required' => ':attribute wajib diisi.',
            'same' => 'Konfirmasi password baru tidak cocok.',
            'different' => 'Password baru harus berbeda dari password lama.',
            'min' => ':attribute minimal :min karakter.',
        ], [
            'passwordForm.current' => 'Password lama',
            'passwordForm.new' => 'Password baru',
            'passwordForm.confirmation' => 'Konfirmasi password baru',
        ]);

        // Tidak memverifikasi password lama dan tidak mengubah kredensial.
        // Nantinya pemrosesan sesungguhnya wajib dilakukan di backend.
        $this->isPasswordEditing = false;
        $this->resetPasswordForm();
        $this->notice = 'Format password valid (simulasi). Password akun belum diubah.';
    }

    private function resetPasswordForm(): void
    {
        $this->passwordForm = [
            'current' => '',
            'new' => '',
            'confirmation' => '',
        ];

        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.admin.profil.index', [
            'profile' => AdminProfileData::get(),
            'identity' => AdminProfileData::identity(),
        ]);
    }
}