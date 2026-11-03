<?php

namespace App\Http\Requests\Api\Mobile\Profile;

use Illuminate\Foundation\Http\FormRequest;

final class UpdatePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // "foto" = nama field di multipart yang dikirim Flutter.
            // max:2048 -> satuan KILOBYTE (2 MB).
            // Laravel mengecek isi file asli (bukan sekadar ekstensi/header dari client).
            'foto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto.required' => 'Pilih foto terlebih dahulu.',
            'foto.uploaded' => 'Foto gagal diunggah. Ukuran file mungkin terlalu besar.',
            'foto.image' => 'File harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}