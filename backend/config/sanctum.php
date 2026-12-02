<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Laravel Sanctum - mode API TOKEN (Personal Access Token)
|--------------------------------------------------------------------------
|
| Sanctum punya DUA mode:
|
|   1. SPA cookie   : login disimpan di session + cookie. Butuh statefulApi(),
|                     cookie CSRF, dan CORS supports_credentials = true.
|   2. API token    : server memberi token, lalu frontend mengirimnya di header
|      (dipakai)      Authorization: Bearer <token>.
|
| Project ini memakai mode 2, karena:
|   - Kontrak API tidak berubah dari versi JWT: frontend (lib/api.js) tetap
|     mengirim Bearer token, jadi tidak ada satu baris pun yang diubah di sana.
|   - Tidak bergantung pada cookie, domain, dan CSRF. Frontend boleh beda
|     domain/port, dan API mudah diuji dengan Postman/curl/aplikasi mobile.
|   - Lebih sedikit pengaturan yang bisa salah saat lomba.
|
| File ini sengaja hanya memuat pengaturan yang relevan. Sisanya otomatis
| memakai nilai bawaan Sanctum.
*/

return [

    // Masa berlaku token dalam MENIT, dihitung dari created_at token.
    // Setelah lewat, token ditolak (401).
    //
    // Bawaan Sanctum = null (token TIDAK PERNAH kedaluwarsa), jadi wajib diisi.
    // "?: 120" menjaga dari SANCTUM_EXPIRATION= yang kosong di .env: nilai
    // kosong/0 akan dianggap Sanctum sebagai "tanpa batas waktu".
    'expiration' => (int) env('SANCTUM_EXPIRATION', 120) ?: 120,

    // Guard yang dicek Sanctum SEBELUM Bearer token. Bawaannya ['web'] (session).
    // Dikosongkan supaya satu-satunya cara login adalah Bearer token. Dengan ini
    // $request->user()->currentAccessToken() juga PASTI berupa baris di tabel
    // personal_access_tokens, sehingga aman memanggil ->delete() saat logout.
    'guard' => [],

    // Hanya dipakai mode SPA cookie. Kosong = tidak ada domain "stateful".
    'stateful' => [],

    // Matikan route GET /sanctum/csrf-cookie, karena kita tidak memakai cookie.
    'routes' => false,

    // Awalan token (opsional). Berguna untuk secret scanning, contoh "lab_".
    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

];
