<?php

namespace App\Http\Middleware;

use App\Exceptions\JwtException;
use App\Models\RevokedToken;
use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * ============================================================================
 *  Middleware "jwt" - satpam untuk semua route yang butuh login
 * ============================================================================
 *
 * Dipakai di routes/api.php:
 *   Route::middleware('jwt')->group(function () { ... });
 *
 * Alur:
 *   1. Ambil token dari header:   Authorization: Bearer <token>
 *   2. Verifikasi token (signature + exp) lewat JwtService
 *   3. Pastikan token belum di-logout (cek tabel revoked_tokens)
 *   4. Cari user berdasarkan "sub" di payload
 *   5. Set user sebagai user yang sedang login -> $request->user() bisa dipakai
 *
 * Kalau salah satu langkah gagal -> 401 Unauthorized (JSON).
 * Frontend yang menerima 401 akan otomatis logout & ke halaman login.
 */
class JwtAuthenticate
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        // bearerToken() adalah helper bawaan Laravel untuk membaca
        // "Authorization: Bearer xxx" dan mengembalikan "xxx".
        $token = $request->bearerToken();

        if (! $token) {
            return $this->unauthorized('Token tidak ditemukan. Silakan login terlebih dahulu.');
        }

        try {
            $payload = $this->jwt->decode($token);
        } catch (JwtException $e) {
            return $this->unauthorized($e->getMessage());
        }

        if (RevokedToken::whereKey($payload['jti'] ?? '')->exists()) {
            return $this->unauthorized('Token sudah tidak berlaku (sudah logout).');
        }

        $user = User::find($payload['sub'] ?? null);

        if (! $user) {
            return $this->unauthorized('User pemilik token tidak ditemukan.');
        }

        // Daftarkan user ke sistem Auth Laravel untuk request ini saja.
        // Setelah ini, di controller cukup: $request->user() atau auth()->user()
        Auth::setUser($user);

        // Simpan payload supaya bisa dipakai controller (misal saat logout butuh jti & exp).
        $request->attributes->set('jwt_payload', $payload);

        return $next($request);
    }

    private function unauthorized(string $message): Response
    {
        return response()->json(['message' => $message], Response::HTTP_UNAUTHORIZED);
    }
}
