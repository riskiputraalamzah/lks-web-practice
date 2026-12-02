<?php

/*
|--------------------------------------------------------------------------
| CORS (Cross-Origin Resource Sharing)
|--------------------------------------------------------------------------
|
| Frontend React jalan di  http://localhost:5173
| Backend Laravel jalan di http://localhost:8000
|
| Beda port = beda "origin". Browser akan MEMBLOKIR fetch() dari React ke
| Laravel, kecuali Laravel menjawab dengan header:
|   Access-Control-Allow-Origin: http://localhost:5173
|
| Middleware HandleCors bawaan Laravel membaca file ini dan menambahkan
| header tersebut. Tidak perlu package tambahan.
|
| Untuk request dengan header Authorization / Content-Type: application/json,
| browser lebih dulu mengirim request OPTIONS ("preflight"). Itu juga
| dijawab otomatis oleh HandleCors.
*/

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    // Hanya izinkan origin frontend kita (lebih aman daripada '*').
    // Atur di .env:  FRONTEND_URL=http://localhost:5173
    'allowed_origins' => array_filter(explode(',', env('FRONTEND_URL', 'http://localhost:5173'))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // false, karena kita kirim token lewat header Authorization (bukan cookie).
    // Mode SPA cookie milik Sanctum butuh true, tapi kita TIDAK memakai mode itu
    // (lihat config/sanctum.php). Biarkan false: browser jadi tidak memakai
    // cookie untuk login ke API, sehingga serangan CSRF tidak berlaku di sini.
    'supports_credentials' => false,

];
