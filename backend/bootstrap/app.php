<?php

use App\Http\Middleware\EnsureRole;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/*
|--------------------------------------------------------------------------
| Konfigurasi utama aplikasi (Laravel 11 ke atas, termasuk Laravel 13)
|--------------------------------------------------------------------------
| Di Laravel versi baru tidak ada lagi Kernel.php. Routing, middleware, dan
| penanganan exception semuanya diatur di file ini.
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // Daftarkan routes/api.php. Semua route di dalamnya otomatis
        // diberi prefix "/api" -> contoh: /api/auth/login
        // (di project baru, baris ini ditambahkan oleh "php artisan install:api")
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias middleware: supaya di routes cukup menulis 'role:admin'.
        // ('auth' untuk 'auth:sanctum' sudah jadi alias bawaan Laravel)
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);

        // SENGAJA TIDAK memanggil $middleware->statefulApi().
        // Itu hanya untuk mode SPA cookie. Kita memakai mode API token (Bearer),
        // jadi tidak butuh session, cookie, maupun CSRF. Alasan lengkapnya ada
        // di config/sanctum.php.

        // Middleware 'auth' bawaan Laravel akan me-redirect tamu ke route('login')
        // jika request tidak meminta JSON (tanpa header Accept). API ini tidak
        // punya route bernama 'login', jadi hasilnya error 500:
        //   "Route [login] not defined."
        // null = jangan redirect. Cukup lempar AuthenticationException, yang
        // diubah menjadi 401 JSON di withExceptions() di bawah.
        $middleware->redirectGuestsTo(fn () => null);

        // Urutan eksekusi: cek token & role DULU, baru Route Model Binding
        // (SubstituteBindings = mengubah {tool} di URL jadi objek Tool).
        // Tanpa ini, request TANPA token ke /api/tools/999 menjawab 404,
        // padahal seharusnya 401 (jangan bocorkan info data ada/tidak).
        //
        // Middleware 'auth' (auth:sanctum) sudah ada di daftar prioritas bawaan
        // Laravel SEBELUM SubstituteBindings, jadi yang perlu ditambahkan hanya
        // EnsureRole. Urutan akhirnya: auth:sanctum -> role -> binding.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: EnsureRole::class);

        // CATATAN CORS: middleware HandleCors sudah aktif secara GLOBAL bawaan
        // Laravel. Pengaturannya ada di config/cors.php.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Semua error di /api/* SELALU dikembalikan sebagai JSON (bukan halaman HTML).
        // Contoh: error validasi otomatis menjadi
        //   422 { "message": "...", "errors": { "name": ["..."] } }
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // 401: auth:sanctum menolak request (token tidak ada / salah / kedaluwarsa /
        // sudah logout). Tanpa ini pesannya "Unauthenticated." (bahasa Inggris).
        // Sanctum tidak membedakan alasan token ditolak, jadi pesannya satu saja.
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => $request->bearerToken()
                        ? 'Token tidak valid atau sudah kedaluwarsa. Silakan login ulang.'
                        : 'Token tidak ditemukan. Silakan login terlebih dahulu.',
                ], 401);
            }
        });

        // Pesan 404 yang ramah. Muncul saat route tidak ada, atau saat
        // route model binding gagal (misal GET /api/tools/9999).
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Data atau endpoint tidak ditemukan.'], 404);
            }
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Method HTTP tidak diizinkan untuk endpoint ini.'], 405);
            }
        });
    })->create();
