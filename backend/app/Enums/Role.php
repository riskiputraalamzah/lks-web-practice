<?php

namespace App\Enums;

/**
 * Role user. Disimpan di kolom users.role sebagai string ('admin' / 'student').
 *
 * Kenapa pakai Enum, bukan string biasa?
 *   - Tidak bisa salah ketik ('admn') karena dicek oleh PHP.
 *   - Di model, kolom role otomatis di-cast jadi Role (lihat User::casts()).
 *     Jadi bisa menulis:  $user->role === Role::Admin
 */
enum Role: string
{
    case Admin = 'admin';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin Lab',
            self::Student => 'Siswa',
        };
    }
}
