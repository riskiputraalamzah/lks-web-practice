<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Jadwal perintah otomatis (Task Scheduling)
|--------------------------------------------------------------------------
| Lihat daftar jadwal   : php artisan schedule:list
| Jalankan saat dev     : php artisan schedule:work
| Di server production  : cron  * * * * * php artisan schedule:run
*/

// Hapus token yang sudah kedaluwarsa lebih dari 24 jam dari tabel
// personal_access_tokens. Token kedaluwarsa tetap DITOLAK walau perintah ini
// tidak pernah jalan; ini hanya supaya tabel tidak terus membesar.
// Bisa juga dijalankan manual:  php artisan sanctum:prune-expired --hours=24
Schedule::command('sanctum:prune-expired --hours=24')->daily();
