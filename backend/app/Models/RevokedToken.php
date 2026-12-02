<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Daftar hitam token JWT yang sudah logout (lihat migration revoked_tokens).
 * Primary key = jti (string), bukan id auto increment.
 */
#[Fillable(['jti', 'expires_at'])]
class RevokedToken extends Model
{
    protected $primaryKey = 'jti';

    protected $keyType = 'string';

    public $incrementing = false;

    // Kolom created_at diisi otomatis oleh database (useCurrent), jadi
    // Eloquent tidak perlu mengurus timestamps.
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }
}
