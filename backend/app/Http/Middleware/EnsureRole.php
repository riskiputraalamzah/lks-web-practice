<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware "role" - membatasi route berdasarkan role user.
 *
 * Contoh pemakaian di routes/api.php:
 *   ->middleware('role:admin')            // hanya admin
 *   ->middleware('role:student')          // hanya siswa
 *   ->middleware('role:admin,student')    // keduanya
 *
 * WAJIB dipasang SETELAH middleware 'auth:sanctum', karena butuh $request->user().
 *
 * Bedakan status code:
 *   401 Unauthorized = belum login / token salah   (siapa kamu?)
 *   403 Forbidden    = sudah login tapi tidak berhak (kamu tidak boleh ke sini)
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role->value, $roles, true)) {
            return response()->json(
                ['message' => 'Anda tidak memiliki akses ke fitur ini.'],
                Response::HTTP_FORBIDDEN
            );
        }

        return $next($request);
    }
}
