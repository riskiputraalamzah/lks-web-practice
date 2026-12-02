<?php

use Illuminate\Support\Facades\Route;

// Backend ini murni API. Halaman utama hanya memberi info singkat.
// Tampilan (UI) seluruhnya ada di project frontend React.
Route::get('/', fn () => response()->json([
    'app' => config('app.name'),
    'message' => 'API berjalan. Endpoint ada di /api/*',
]));
