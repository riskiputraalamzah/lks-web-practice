<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel "daftar hitam" token JWT.
 *
 * JWT itu stateless: server tidak menyimpan token. Masalahnya, saat logout
 * token lama masih valid sampai exp. Solusinya: simpan "jti" (id unik token)
 * yang sudah logout di tabel ini. Middleware akan menolak jti yang ada di sini.
 *
 * expires_at disimpan supaya baris lama bisa dibersihkan:
 *   php artisan jwt:prune
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revoked_tokens', function (Blueprint $table) {
            $table->string('jti', 64)->primary();
            $table->timestamp('expires_at')->index();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revoked_tokens');
    }
};
