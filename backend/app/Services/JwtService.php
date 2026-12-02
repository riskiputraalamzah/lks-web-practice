<?php

namespace App\Services;

use App\Exceptions\JwtException;

/**
 * ============================================================================
 *  JwtService - Implementasi JWT (HS256) MANUAL, tanpa package pihak ketiga
 * ============================================================================
 *
 * Bentuk JWT:   HEADER.PAYLOAD.SIGNATURE
 *
 *   HEADER    = base64url( {"alg":"HS256","typ":"JWT"} )
 *   PAYLOAD   = base64url( {"sub":1,"role":"admin","exp":...} )
 *   SIGNATURE = base64url( HMAC_SHA256( HEADER + "." + PAYLOAD, SECRET ) )
 *
 * Poin penting yang sering ditanyakan juri:
 *   - Payload JWT TIDAK dienkripsi, hanya di-encode. Siapa pun bisa membacanya
 *     (coba tempel token di jwt.io). Jadi JANGAN simpan password/data rahasia.
 *   - Yang membuat token aman adalah SIGNATURE. Kalau payload diubah 1 huruf
 *     saja, signature tidak cocok lagi -> token ditolak.
 *   - Verifikasi signature pakai hash_equals() (constant-time) agar kebal
 *     terhadap timing attack, BUKAN pakai operator ==.
 *
 * Class ini tidak memanggil config() langsung; nilai secret/ttl/issuer
 * dimasukkan lewat constructor (Dependency Injection). Pendaftarannya ada di
 * App\Providers\AppServiceProvider. Keuntungannya: mudah dites & dipakai ulang.
 *
 * Cara pakai di controller:
 *   public function __construct(private JwtService $jwt) {}
 *   $token   = $this->jwt->issue($user);          // buat token
 *   $payload = $this->jwt->decode($token);        // verifikasi + baca isi
 */
class JwtService
{
    private const ALGORITHM = 'HS256';

    public function __construct(
        private readonly string $secret,
        private readonly int $ttlMinutes,
        private readonly string $issuer,
    ) {
        if (strlen($this->secret) < 32) {
            throw new JwtException(
                'JWT_SECRET belum diatur atau terlalu pendek (min 32 karakter). Jalankan: php artisan jwt:secret'
            );
        }
    }

    /**
     * Membuat token untuk seorang user.
     *
     * Klaim standar yang dipakai:
     *   iss = issuer (penerbit)        sub = subject (id user)
     *   iat = issued at (dibuat kapan) nbf = not before (berlaku mulai)
     *   exp = expired (kedaluwarsa)    jti = JWT ID (id unik, dipakai saat logout)
     */
    public function issue(object $user): string
    {
        $now = time();

        return $this->encode([
            'iss' => $this->issuer,
            'sub' => (string) $user->id,
            'role' => $user->role->value ?? $user->role,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + ($this->ttlMinutes * 60),
            'jti' => bin2hex(random_bytes(16)),
        ]);
    }

    /** Masa berlaku token dalam detik (dikirim ke frontend sebagai expires_in). */
    public function ttlSeconds(): int
    {
        return $this->ttlMinutes * 60;
    }

    /** Ubah array payload menjadi string token yang sudah ditandatangani. */
    public function encode(array $payload): string
    {
        $header = ['alg' => self::ALGORITHM, 'typ' => 'JWT'];

        $segments = [
            $this->base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR)),
            $this->base64UrlEncode(json_encode($payload, JSON_THROW_ON_ERROR)),
        ];

        $signingInput = implode('.', $segments);
        $segments[] = $this->base64UrlEncode($this->sign($signingInput));

        return implode('.', $segments);
    }

    /**
     * Verifikasi token lalu kembalikan payload-nya.
     * Urutan pengecekan: format -> header/alg -> signature -> waktu -> issuer.
     *
     * @throws JwtException jika token tidak valid dengan alasan apa pun.
     */
    public function decode(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new JwtException('Format token tidak valid.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;

        $header = $this->jsonDecode($this->base64UrlDecode($encodedHeader));
        $payload = $this->jsonDecode($this->base64UrlDecode($encodedPayload));

        // Tolak algoritma lain (termasuk "none") - mencegah serangan "alg confusion".
        if (($header['alg'] ?? null) !== self::ALGORITHM) {
            throw new JwtException('Algoritma token tidak didukung.');
        }

        // Hitung ulang signature dari header+payload, lalu bandingkan.
        $expected = $this->sign($encodedHeader.'.'.$encodedPayload);
        $given = $this->base64UrlDecode($encodedSignature);

        if (! hash_equals($expected, $given)) {
            throw new JwtException('Signature token tidak valid.');
        }

        $now = time();

        if (! isset($payload['exp']) || $now >= (int) $payload['exp']) {
            throw new JwtException('Token sudah kedaluwarsa, silakan login ulang.');
        }

        if (isset($payload['nbf']) && $now < (int) $payload['nbf']) {
            throw new JwtException('Token belum berlaku.');
        }

        if (($payload['iss'] ?? null) !== $this->issuer) {
            throw new JwtException('Penerbit token tidak dikenal.');
        }

        return $payload;
    }

    // ------------------------------------------------------------------
    // Helper private
    // ------------------------------------------------------------------

    /** HMAC-SHA256, hasil biner (raw). */
    private function sign(string $data): string
    {
        return hash_hmac('sha256', $data, $this->secret, true);
    }

    /**
     * base64url = base64 biasa, tapi:  + jadi -,  / jadi _,  tanpa "=" di akhir.
     * Dipakai karena token sering dikirim lewat URL/header.
     */
    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        if ($decoded === false) {
            throw new JwtException('Token rusak (base64 tidak valid).');
        }

        return $decoded;
    }

    private function jsonDecode(string $json): array
    {
        $data = json_decode($json, true);

        if (! is_array($data)) {
            throw new JwtException('Token rusak (JSON tidak valid).');
        }

        return $data;
    }
}
