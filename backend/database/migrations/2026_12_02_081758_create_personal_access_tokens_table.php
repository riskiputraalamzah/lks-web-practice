<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel token Sanctum (dibuat oleh "php artisan install:api").
 *
 * Kebalikan dari JWT: di sini server MENYIMPAN token yang masih berlaku.
 *   - Login  = tambah baris.
 *   - Logout = hapus baris -> token langsung tidak berlaku.
 *   - Token kedaluwarsa dibersihkan dengan:  php artisan sanctum:prune-expired
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            // Pemilik token: tokenable_type ('App\Models\User') + tokenable_id.
            $table->morphs('tokenable');
            $table->text('name');
            // HASH SHA-256 dari token, bukan token aslinya. Kalau database bocor,
            // isi kolom ini tidak bisa dipakai untuk login.
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            // Tidak dipakai di project ini: masa berlaku diatur global lewat
            // config('sanctum.expiration') dan dihitung dari created_at.
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }
};
