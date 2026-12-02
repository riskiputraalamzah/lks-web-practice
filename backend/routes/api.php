<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\ToolController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes  (semua otomatis berprefix /api)
|--------------------------------------------------------------------------
| Cek daftar lengkap route dengan:   php artisan route:list --path=api
|
| Lapisan keamanan (dibaca dari luar ke dalam):
|   1. 'auth:sanctum'  -> harus login (token valid)       gagal = 401
|   2. 'role:admin'    -> harus role tertentu             gagal = 403
|   3. cek di controller (misal: hanya pemilik data)      gagal = 403
*/

// ---------- PUBLIC (tanpa token) ----------
// throttle:10,1 = maksimal 10 percobaan login per menit per IP (anti brute force)
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// ---------- BUTUH LOGIN ----------
// 'auth:sanctum' = middleware 'auth' bawaan Laravel dengan guard 'sanctum':
// membaca header "Authorization: Bearer <token>", mencocokkannya dengan tabel
// personal_access_tokens, lalu mengisi $request->user().
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Admin & siswa boleh MELIHAT kategori dan alat
    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
    Route::apiResource('tools', ToolController::class)->only(['index', 'show']);

    // Admin & siswa boleh melihat peminjaman (isi dibatasi di controller)
    Route::get('/loans', [LoanController::class, 'index']);
    Route::get('/loans/{loan}', [LoanController::class, 'show']);

    // ---------- KHUSUS SISWA ----------
    Route::middleware('role:student')->group(function () {
        Route::post('/loans', [LoanController::class, 'store']);
        Route::delete('/loans/{loan}', [LoanController::class, 'destroy']);
    });

    // ---------- KHUSUS ADMIN ----------
    Route::middleware('role:admin')->group(function () {
        // apiResource ...->except(['index','show']) = store, update, destroy
        Route::apiResource('categories', CategoryController::class)->except(['index', 'show']);
        Route::apiResource('tools', ToolController::class)->except(['index', 'show']);

        Route::patch('/loans/{loan}/approve', [LoanController::class, 'approve']);
        Route::patch('/loans/{loan}/reject', [LoanController::class, 'reject']);
        Route::patch('/loans/{loan}/return', [LoanController::class, 'markReturned']);
    });
});
