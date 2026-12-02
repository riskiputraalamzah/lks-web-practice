<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ============================================================================
 *  FormRequest = class khusus validasi.
 * ============================================================================
 * Kenapa tidak validasi langsung di controller?
 *   - Controller jadi pendek & fokus ke logika.
 *   - Aturan validasi bisa dipakai ulang.
 *
 * Cara kerja: cukup jadikan type-hint di parameter controller:
 *   public function login(LoginRequest $request) { ... }
 * Laravel menjalankan validasi SEBELUM method controller dipanggil.
 * Kalau gagal -> otomatis response 422:
 *   {
 *     "message": "Email wajib diisi. (and 1 more error)",
 *     "errors": { "email": ["Email wajib diisi."], "password": ["..."] }
 *   }
 * Format "errors" inilah yang dibaca frontend untuk menampilkan
 * pesan error di bawah masing-masing input.
 */
class LoginRequest extends FormRequest
{
    /** Siapa yang boleh mengirim request ini. Login = semua orang. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }
}
