<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\Owner\OwnerPasswordResetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OwnerPasswordResetController extends Controller
{
    public function sendCode(Request $request, OwnerPasswordResetService $service): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
        ]);

        $result = $service->sendCode(Str::lower(trim($validated['email'])), (string) $request->ip());

        return response()->json(['message' => $result['message']], $result['status']);
    }

    public function reset(Request $request, OwnerPasswordResetService $service): JsonResponse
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

        $service->reset(
            Str::lower(trim($validated['email'])),
            $validated['code'],
            $validated['password'],
            (string) $request->ip(),
        );

        return response()->json([
            'message' => 'Password Owner berhasil diubah. Silakan masuk menggunakan password baru.',
            'redirect_url' => route('owner.password.success'),
        ]);
    }
}
