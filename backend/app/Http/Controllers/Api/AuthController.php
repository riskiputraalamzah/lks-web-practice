<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * ============================================================================
 *  AuthController - login, cek user aktif (me), logout   (Laravel Sanctum)
 * ============================================================================
 *
 *  POST /api/auth/login   -> { message, token, token_type, expires_in, user }
 *  GET  /api/auth/me      -> { data: user }           (butuh token)
 *  POST /api/auth/logout  -> { message }              (butuh token)
 *
 *  Bentuk JSON-nya SAMA PERSIS dengan versi JWT manual di branch master,
 *  sehingga frontend tidak tahu (dan tidak perlu tahu) cara backend membuat
 *  token. Itulah gunanya kontrak API.
 */
class AuthController extends Controller
{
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

        // createToken() menyimpan HASH token ke tabel personal_access_tokens.
        // Parameternya hanya nama/label token (bebas).
        //
        // plainTextToken ("1|AbC...") adalah token asli. Nilai ini HANYA bisa
        // dibaca sekarang; sesudahnya server cuma punya hash-nya.
        $token = $user->createToken('frontend')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => config('sanctum.expiration') * 60, // menit -> detik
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
        // currentAccessToken() = baris token yang dipakai di request INI.
        // Barisnya dihapus -> token langsung tidak berlaku. Login di perangkat
        // lain (token lain) tidak ikut keluar.
        //
        // Untuk logout dari SEMUA perangkat:  $request->user()->tokens()->delete();
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logout berhasil.']);
    }
}
