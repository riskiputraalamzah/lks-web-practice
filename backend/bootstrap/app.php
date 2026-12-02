<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\JwtAuthenticate;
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
        // (biasanya ditambahkan oleh "php artisan install:api", tapi perintah
        //  itu ikut memasang Sanctum, jadi di sini kita daftarkan manual)
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Alias middleware: supaya di routes cukup menulis 'jwt' dan 'role:admin'
        $middleware->alias([
            'jwt' => JwtAuthenticate::class,
            'role' => EnsureRole::class,
        ]);

        // Urutan eksekusi: cek token & role DULU, baru Route Model Binding
        // (SubstituteBindings = mengubah {tool} di URL jadi objek Tool).
        // Tanpa ini, request TANPA token ke /api/tools/999 menjawab 404,
        // padahal seharusnya 401 (jangan bocorkan info data ada/tidak).
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: JwtAuthenticate::class);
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
