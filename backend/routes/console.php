<?php

use App\Models\RevokedToken;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Perintah artisan tambahan untuk JWT
|--------------------------------------------------------------------------
*/

/**
 * php artisan jwt:secret
 * Membuat JWT_SECRET acak (64 karakter hex) dan menulisnya ke file .env.
 * Pola-nya mirip "php artisan key:generate".
 */
Artisan::command('jwt:secret {--show : Hanya tampilkan, jangan tulis ke .env}', function () {
    $secret = bin2hex(random_bytes(32));

    if ($this->option('show')) {
        $this->line($secret);

        return;
    }

    $envPath = base_path('.env');

    if (! file_exists($envPath)) {
        $this->error('File .env belum ada. Jalankan dulu: cp .env.example .env');

        return 1;
    }

    $env = file_get_contents($envPath);

    $env = preg_match('/^JWT_SECRET=.*$/m', $env)
        ? preg_replace('/^JWT_SECRET=.*$/m', 'JWT_SECRET='.$secret, $env)
        : rtrim($env).PHP_EOL.'JWT_SECRET='.$secret.PHP_EOL;

    file_put_contents($envPath, $env);

    $this->info('JWT_SECRET berhasil dibuat dan disimpan di .env');
})->purpose('Generate JWT secret ke file .env');

/**
 * php artisan jwt:prune
 * Menghapus data token logout yang sudah kedaluwarsa (sudah tidak berguna).
 */
Artisan::command('jwt:prune', function () {
    $deleted = RevokedToken::where('expires_at', '<', now())->delete();

    $this->info("{$deleted} token kedaluwarsa dihapus dari daftar hitam.");
})->purpose('Bersihkan tabel revoked_tokens');
