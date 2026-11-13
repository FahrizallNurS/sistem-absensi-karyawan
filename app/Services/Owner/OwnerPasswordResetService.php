<?php

namespace App\Services\Owner;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OwnerPasswordResetService
{
    /** @return array{message: string, status: int} */
    public function sendCode(string $email, string $ip): array
    {
        $email = Str::lower(trim($email));
        $key = $this->limiterKey('send', $email, $ip);

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return ['message' => 'Terlalu banyak permintaan kode. Silakan coba lagi nanti.', 'status' => 429];
        }

        RateLimiter::hit($key, 900);

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return ['message' => 'Pengiriman email belum diaktifkan. Atur Gmail SMTP pada konfigurasi aplikasi terlebih dahulu.', 'status' => 503];
        }

        $owner = User::query()
            ->where('email', $email)
            ->where('role', 'owner')
            ->where('is_active', true)
            ->first();

        $genericResponse = 'Jika email tersebut terdaftar sebagai akun Owner, kode verifikasi akan dikirim.';
        if ($owner === null) {
            return ['message' => $genericResponse, 'status' => 200];
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            ['token' => Hash::make($code), 'created_at' => now()],
        );

        try {
            Mail::send('emails.owner-password-reset-code', [
                'ownerName' => $owner->nama,
                'code' => $code,
            ], function ($message) use ($owner): void {
                $message->to($owner->email, $owner->nama)->subject('Kode Pemulihan Password Owner');
            });
        } catch (Throwable $exception) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            Log::error('Gagal mengirim kode reset password Owner.', [
                'owner_id' => $owner->id,
                'exception' => $exception::class,
            ]);

            return ['message' => 'Email belum dapat dikirim. Periksa konfigurasi email aplikasi dan coba kembali.', 'status' => 503];
        }

        return ['message' => $genericResponse, 'status' => 200];
    }

    public function reset(string $email, string $code, string $password, string $ip): void
    {
        $email = Str::lower(trim($email));
        $key = $this->limiterKey('verify', $email, $ip);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Minta kode baru dan coba kembali nanti.',
            ]);
        }

        RateLimiter::hit($key, 900);

        DB::transaction(function () use ($email, $code, $password): void {
            $owner = User::query()
                ->where('email', $email)
                ->where('role', 'owner')
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();
            $resetRecord = DB::table('password_reset_tokens')
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if (
                $owner === null
                || $resetRecord === null
                || $resetRecord->created_at === null
                || now()->subMinutes(10)->greaterThan($resetRecord->created_at)
                || ! Hash::check($code, $resetRecord->token)
            ) {
                throw ValidationException::withMessages([
                    'code' => 'Kode verifikasi tidak valid atau sudah kedaluwarsa.',
                ]);
            }

            $owner->password = $password;
            $owner->save();
            DB::table('password_reset_tokens')->where('email', $email)->delete();
        });

        RateLimiter::clear($key);
    }

    private function limiterKey(string $action, string $email, string $ip): string
    {
        return 'owner-password-reset:'.$action.':'.hash('sha256', $email.'|'.$ip);
    }
}
