<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OwnerPasswordResetController extends Controller
{
    public function sendCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $key = $this->limiterKey('send', $email, $request);

        if (RateLimiter::tooManyAttempts($key, 3)) {
            return response()->json([
                'message' => 'Terlalu banyak permintaan kode. Silakan coba lagi nanti.',
            ], 429);
        }

        RateLimiter::hit($key, 900);

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return response()->json([
                'message' => 'Pengiriman email belum diaktifkan. Atur Gmail SMTP pada konfigurasi aplikasi terlebih dahulu.',
            ], 503);
        }

        $owner = User::query()
            ->where('email', $email)
            ->where('role', 'owner')
            ->where('is_active', true)
            ->first();

        // Selalu beri respons yang sama agar keberadaan email tidak dapat ditebak.
        if ($owner === null) {
            return response()->json([
                'message' => 'Jika email tersebut terdaftar sebagai akun Owner, kode verifikasi akan dikirim.',
            ]);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($code),
                'created_at' => now(),
            ],
        );

        try {
            Mail::send('emails.owner-password-reset-code', [
                'ownerName' => $owner->nama,
                'code' => $code,
            ], function ($message) use ($owner): void {
                $message->to($owner->email, $owner->nama)
                    ->subject('Kode Pemulihan Password Owner');
            });
        } catch (Throwable $exception) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            Log::error('Gagal mengirim kode reset password Owner.', [
                'owner_id' => $owner->id,
                'exception' => $exception::class,
            ]);

            return response()->json([
                'message' => 'Email belum dapat dikirim. Periksa konfigurasi email aplikasi dan coba kembali.',
            ], 503);
        }

        return response()->json([
            'message' => 'Jika email tersebut terdaftar sebagai akun Owner, kode verifikasi akan dikirim.',
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'code.required' => 'Kode verifikasi wajib diisi.',
            'code.digits' => 'Kode verifikasi harus terdiri dari 6 angka.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.regex' => 'Password baru harus mengandung huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password belum cocok.',
        ]);

        $email = Str::lower(trim($validated['email']));
        $key = $this->limiterKey('verify', $email, $request);

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'code' => 'Terlalu banyak percobaan. Minta kode baru dan coba kembali nanti.',
            ]);
        }

        RateLimiter::hit($key, 900);

        DB::transaction(function () use ($email, $validated): void {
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
                || ! Hash::check($validated['code'], $resetRecord->token)
            ) {
                throw ValidationException::withMessages([
                    'code' => 'Kode verifikasi tidak valid atau sudah kedaluwarsa.',
                ]);
            }

            $owner->password = $validated['password'];
            $owner->save();
            DB::table('password_reset_tokens')->where('email', $email)->delete();
        });

        RateLimiter::clear($key);

        return response()->json([
            'message' => 'Password Owner berhasil diubah. Silakan masuk menggunakan password baru.',
            'redirect_url' => route('owner.password.success'),
        ]);
    }

    private function limiterKey(string $action, string $email, Request $request): string
    {
        return 'owner-password-reset:' . $action . ':' . hash(
            'sha256',
            $email . '|' . $request->ip(),
        );
    }
}
