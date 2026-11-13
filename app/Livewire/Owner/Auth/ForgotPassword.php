<?php

namespace App\Livewire\Owner\Auth;

use App\Services\Owner\OwnerPasswordResetService;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('owner.auth.forgot-layout')]
class ForgotPassword extends Component
{
    public string $email = '';
    public string $code = '';
    public string $password = '';
    public string $passwordConfirmation = '';
    public bool $codeRequested = false;
    public string $feedback = '';
    public string $feedbackType = '';

    public function sendCode(OwnerPasswordResetService $service): void
    {
        $validated = $this->validate(['email' => ['required', 'email', 'max:100']], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $result = $service->sendCode(Str::lower(trim($validated['email'])), (string) Request::ip());
        $this->feedback = $result['message'];
        $this->feedbackType = $result['status'] === 200 ? 'success' : 'error';
        $this->codeRequested = $result['status'] === 200;
    }

    public function resendCode(OwnerPasswordResetService $service): void
    {
        $this->sendCode($service);
    }

    public function changeEmail(): void
    {
        $this->codeRequested = false;
        $this->code = '';
        $this->password = '';
        $this->passwordConfirmation = '';
        $this->feedback = '';
        $this->feedbackType = '';
        $this->resetValidation();
    }

    public function resetPassword(OwnerPasswordResetService $service)
    {
        $this->validate([
            'email' => ['required', 'email', 'max:100'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/'],
            'passwordConfirmation' => ['required', 'same:password'],
        ], [
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits' => 'Kode verifikasi harus terdiri dari 6 angka.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.regex' => 'Password baru harus mengandung huruf dan angka.',
            'passwordConfirmation.required' => 'Konfirmasi password belum diisi.',
            'passwordConfirmation.same' => 'Konfirmasi password belum cocok.',
        ]);

        try {
            $service->reset(
                Str::lower(trim($this->email)),
                $this->code,
                $this->password,
                (string) Request::ip(),
            );
        } catch (ValidationException $exception) {
            $this->feedback = $exception->validator->errors()->first();
            $this->feedbackType = 'error';
            return null;
        }

        return redirect()->route('owner.password.success');
    }

    public function clearFeedback(): void
    {
        $this->feedback = '';
        $this->feedbackType = '';
    }

    public function updatedEmail(): void
    {
        $this->clearFeedback();
    }

    public function render(): View
    {
        return view('livewire.owner.auth.forgot-password');
    }
}
