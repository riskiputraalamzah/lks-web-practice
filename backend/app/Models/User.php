<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * #[Fillable] : kolom yang boleh diisi lewat User::create([...]) (mass assignment).
 * #[Hidden]   : kolom yang TIDAK PERNAH ikut ke JSON (password aman).
 *
 * Catatan: ke frontend kita tetap kirim lewat UserResource, bukan model mentah,
 * supaya bentuk JSON terkontrol penuh.
 */
#[Fillable(['name', 'email', 'password', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    // HasApiTokens (Sanctum) menambahkan method: createToken(), tokens(), dan
    // currentAccessToken(). Tanpa trait ini, auth:sanctum selalu menjawab 401.

    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',   // otomatis di-hash saat diisi
            'role' => Role::class,    // string 'admin' <-> Role::Admin
        ];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }
}
