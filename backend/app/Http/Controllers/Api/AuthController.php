<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\RevokedToken;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * ============================================================================
 *  AuthController - login, cek user aktif (me), logout
 * ============================================================================
 *
 *  POST /api/auth/login   -> { token, token_type, expires_in, user }
 *  GET  /api/auth/me      -> { data: user }           (butuh token)
 *  POST /api/auth/logout  -> { message }              (butuh token)
 */
class AuthController extends Controller
{
    /**
     * JwtService di-inject otomatis oleh Laravel (lihat AppServiceProvider).
     * Tidak perlu "new JwtService(...)" di sini.
     */
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function login(LoginRequest $request): JsonResponse
    {
        // $request->validated() = HANYA field yang lolos validasi (aman).
        $credentials = $request->validated();

        $user = User::where('email', $credentials['email'])->first();

        // Pesan error SENGAJA disamakan untuk "email tidak ada" dan
        // "password salah", supaya penyerang tidak bisa menebak email mana
        // yang terdaftar.
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 401);
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $this->jwt->issue($user),
            'token_type' => 'Bearer',
            'expires_in' => $this->jwt->ttlSeconds(), // detik
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Dipanggil frontend saat aplikasi pertama dibuka (refresh halaman)
     * untuk memastikan token di localStorage masih valid.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        // Payload disimpan oleh middleware JwtAuthenticate.
        $payload = $request->attributes->get('jwt_payload');

        // Masukkan jti ke daftar hitam sampai token aslinya kedaluwarsa.
        RevokedToken::firstOrCreate(
            ['jti' => $payload['jti']],
            ['expires_at' => now()->setTimestamp($payload['exp'])],
        );

        return response()->json(['message' => 'Logout berhasil.']);
    }
}
