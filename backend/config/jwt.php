<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi JWT (JSON Web Token) - dibuat manual, TANPA package
|--------------------------------------------------------------------------
|
| Semua nilai diambil dari file .env supaya:
|   1. Secret tidak ikut ter-commit ke Git.
|   2. Nilai bisa beda antara laptop development dan server lomba.
|
| Cara membuat secret otomatis:
|   php artisan jwt:secret
|
| Lalu di kode, baca dengan:  config('jwt.secret'), config('jwt.ttl')
*/

return [

    // Kunci rahasia untuk menandatangani token (HMAC-SHA256).
    // WAJIB panjang & acak. Kalau bocor, siapa pun bisa memalsukan token.
    'secret' => env('JWT_SECRET'),

    // Masa berlaku token dalam MENIT. Setelah lewat, token ditolak (401).
    'ttl' => (int) env('JWT_TTL', 120),

    // "iss" (issuer) = siapa yang menerbitkan token. Dicek saat verifikasi.
    'issuer' => env('JWT_ISSUER', env('APP_URL', 'http://localhost:8000')),

];
