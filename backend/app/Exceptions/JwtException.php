<?php

namespace App\Exceptions;

use Exception;

/**
 * Exception khusus untuk semua kegagalan JWT
 * (format salah, tanda tangan tidak cocok, kedaluwarsa, dll).
 *
 * Kenapa dibuat class sendiri?
 * -> Supaya middleware cukup menangkap SATU jenis exception
 *    lalu mengubahnya menjadi response 401 yang rapi.
 */
class JwtException extends Exception
{
}
