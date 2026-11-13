<?php

namespace App\Livewire\Owner\Admin;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('owner.layouts.app', ['title' => 'Detail Admin', 'livewirePage' => true])]
class Detail extends Component
{
    private const DEFAULT_ADMIN_PASSWORD = '@CROG2022';

    #[Locked]
    public int $adminId;

    #[Locked]
    public ?string $previewDocumentType = null;

    public bool $statusConfirmationOpen = false;
    public bool $passwordResetConfirmationOpen = false;
    public bool $passwordResetVisible = false;
    public bool $passwordResetConfirmationVisible = false;
    public string $resetPasswordValue = self::DEFAULT_ADMIN_PASSWORD;
    public string $resetPasswordConfirmation = self::DEFAULT_ADMIN_PASSWORD;

    public function boot(): void
    {
        abort_unless(Auth::user()?->canAccessOwnerPanel(), 403);
    }

    public function mount(int $adminId): void
    {
        $this->adminId = $adminId;
        $this->admin;
    }

    public function openStatusConfirmation(): void
    {
        $this->statusConfirmationOpen = true;
    }

    public function closeStatusConfirmation(): void
    {
        $this->statusConfirmationOpen = false;
    }

    public function openPasswordResetConfirmation(): void
    {
        $this->resetPasswordValue = self::DEFAULT_ADMIN_PASSWORD;
        $this->resetPasswordConfirmation = self::DEFAULT_ADMIN_PASSWORD;
        $this->passwordResetVisible = false;
        $this->passwordResetConfirmationVisible = false;
        $this->resetValidation('resetPasswordValue');
        $this->resetValidation('resetPasswordConfirmation');
        session()->forget('admin_password_reset_error');
        session()->forget('admin_password_reset_success');
        $this->passwordResetConfirmationOpen = true;
    }

    public function closePasswordResetConfirmation(): void
    {
        $this->passwordResetConfirmationOpen = false;
        $this->passwordResetVisible = false;
        $this->passwordResetConfirmationVisible = false;
        $this->resetPasswordValue = self::DEFAULT_ADMIN_PASSWORD;
        $this->resetPasswordConfirmation = self::DEFAULT_ADMIN_PASSWORD;
        $this->resetValidation('resetPasswordValue');
        $this->resetValidation('resetPasswordConfirmation');
    }

    public function togglePasswordResetVisibility(): void
    {
        $this->passwordResetVisible = ! $this->passwordResetVisible;
    }

    public function togglePasswordResetConfirmationVisibility(): void
    {
        $this->passwordResetConfirmationVisible = ! $this->passwordResetConfirmationVisible;
    }

    public function resetAdminPassword(): void
    {
        try {
            $validated = $this->validate([
                'resetPasswordValue' => ['required', 'string', 'min:8', 'max:100', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
                'resetPasswordConfirmation' => ['required', 'string', 'same:resetPasswordValue'],
            ], [
                'resetPasswordValue.required' => 'Password baru wajib diisi.',
                'resetPasswordValue.min' => 'Password harus memiliki minimal 8 karakter.',
                'resetPasswordValue.regex' => 'Password harus mengandung huruf dan angka.',
                'resetPasswordConfirmation.required' => 'Konfirmasi password wajib diisi.',
                'resetPasswordConfirmation.same' => 'Konfirmasi password tidak cocok dengan password baru.',
            ]);
        } catch (ValidationException $exception) {
            session()->flash('admin_password_reset_error', $exception->validator->errors()->first());

            throw $exception;
        }

        try {
            DB::transaction(function () use ($validated): void {
                $admin = User::query()
                    ->where('role', 'admin')
                    ->findOrFail($this->adminId);

                $admin->password = Hash::make($validated['resetPasswordValue']);
                $admin->setRememberToken(Str::random(60));
                $admin->save();
                $admin->tokens()->delete();
            });
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('admin_password_reset_error', 'Password Admin gagal direset. Silakan coba kembali.');

            return;
        }

        $this->closePasswordResetConfirmation();
        session()->forget('admin_password_reset_error');
        session()->flash('admin_password_reset_success', 'Password akun Admin berhasil direset.');
    }

    public function closeConfirmations(): void
    {
        $this->closeStatusConfirmation();
        $this->closePasswordResetConfirmation();
    }

    public function openDocument(string $type): void
    {
        abort_unless(in_array($type, ['photo', 'ktp', 'kk'], true), 404);
        abort_unless(($this->adminDocuments[$type]['available'] ?? false) === true, 404);

        $this->previewDocumentType = $type;
    }

    public function closeDocumentPreview(): void
    {
        $this->previewDocumentType = null;
    }

    #[Computed]
    public function admin(): array
    {
        $user = User::query()
            ->where('role', 'admin')
            ->with('karyawan.registrasiBiometrik')
            ->findOrFail($this->adminId);

        $nameParts = preg_split('/\s+/', trim((string) $user->nama), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $initials = mb_strtoupper(implode('', array_map(
            static fn (string $part): string => mb_substr($part, 0, 1),
            array_slice($nameParts, 0, 2)
        )));
        $slot = $user->karyawan?->registrasiBiometrik?->slot_fingerprint;

        return [
            'id' => $user->id,
            'name' => $user->nama,
            'initials' => $initials !== '' ? $initials : 'AD',
            'position' => $user->karyawan?->jabatan ?: 'Administrator',
            'email' => $user->email,
            'fingerprint_slot' => $slot !== null ? str_pad((string) $slot, 3, '0', STR_PAD_LEFT) : null,
            'status' => $user->is_active ? 'Aktif' : 'Nonaktif',
            'status_key' => $user->is_active ? 'aktif' : 'nonaktif',
        ];
    }

    #[Computed]
    public function adminDocuments(): array
    {
        $admin = $this->admin;
        $user = User::query()
            ->where('role', 'admin')
            ->with('karyawan')
            ->findOrFail($admin['id']);
        $definitions = [
            'photo' => ['label' => 'Pasfoto', 'field' => 'pas_foto_path', 'accept' => '.pdf,.jpg,.jpeg,.png'],
            'ktp' => ['label' => 'Foto KTP', 'field' => 'ktp_path', 'accept' => '.pdf,.jpg,.jpeg,.png'],
            'kk' => ['label' => 'Kartu Keluarga (KK)', 'field' => 'kk_path', 'accept' => '.pdf,.jpg,.jpeg,.png'],
        ];
        $documents = [];

        foreach ($definitions as $type => $definition) {
            $path = $user->karyawan?->{$definition['field']};
            $privatePath = is_string($path) && str_starts_with($path, 'admins/' . $admin['id'] . '/');
            $available = $privatePath && Storage::disk('owner_documents')->exists($path);
            $extension = $available ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';

            $documents[$type] = [
                'label' => $definition['label'],
                'accept' => $definition['accept'],
                'available' => $available,
                'filename' => $available ? basename($path) : null,
                'is_image' => $available && in_array($extension, ['jpg', 'jpeg', 'png'], true),
                'view_url' => route('owner.admin.document.view', ['adminId' => $admin['id'], 'type' => $type]),
                'download_url' => route('owner.admin.document.download', ['adminId' => $admin['id'], 'type' => $type]),
                'update_url' => route('owner.admin.document.update', ['adminId' => $admin['id'], 'type' => $type]),
                'extension' => $extension,
            ];
        }

        return $documents;
    }

    #[Computed]
    public function previewDocument(): ?array
    {
        $type = $this->previewDocumentType;

        return $type === null ? null : ($this->adminDocuments[$type] ?? null);
    }

    public function render(): View
    {
        return view('livewire.owner.admin.detail');
    }
}
