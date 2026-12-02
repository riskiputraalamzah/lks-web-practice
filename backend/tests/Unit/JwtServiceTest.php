<?php

namespace Tests\Unit;

use App\Exceptions\JwtException;
use App\Services\JwtService;
use PHPUnit\Framework\TestCase;

/**
 * Unit test JwtService (tanpa database, tanpa HTTP).
 * Jalankan: php artisan test --filter=JwtServiceTest
 */
class JwtServiceTest extends TestCase
{
    private function service(?string $secret = null, string $issuer = 'http://localhost:8000'): JwtService
    {
        return new JwtService($secret ?? str_repeat('s', 64), 60, $issuer);
    }

    private function user(): object
    {
        return (object) ['id' => 7, 'role' => 'admin'];
    }

    public function test_token_yang_dibuat_bisa_didecode(): void
    {
        $jwt = $this->service();
        $payload = $jwt->decode($jwt->issue($this->user()));

        $this->assertSame('7', $payload['sub']);
        $this->assertSame('admin', $payload['role']);
        $this->assertArrayHasKey('jti', $payload);
    }

    public function test_token_dengan_payload_diubah_ditolak(): void
    {
        $jwt = $this->service();
        [$header, , $signature] = explode('.', $jwt->issue($this->user()));

        $fakePayload = rtrim(strtr(base64_encode(json_encode([
            'sub' => '1', 'role' => 'admin', 'exp' => time() + 999, 'iss' => 'http://localhost:8000',
        ])), '+/', '-_'), '=');

        $this->expectException(JwtException::class);
        $jwt->decode("{$header}.{$fakePayload}.{$signature}");
    }

    public function test_token_dari_secret_lain_ditolak(): void
    {
        $token = $this->service(str_repeat('x', 64))->issue($this->user());

        $this->expectException(JwtException::class);
        $this->service()->decode($token);
    }

    public function test_token_kedaluwarsa_ditolak(): void
    {
        $jwt = $this->service();
        $token = $jwt->encode(['sub' => '1', 'exp' => time() - 1, 'iss' => 'http://localhost:8000']);

        $this->expectException(JwtException::class);
        $jwt->decode($token);
    }

    public function test_algoritma_none_ditolak(): void
    {
        $header = rtrim(strtr(base64_encode('{"alg":"none","typ":"JWT"}'), '+/', '-_'), '=');
        $payload = rtrim(strtr(base64_encode('{"sub":"1","exp":9999999999}'), '+/', '-_'), '=');

        $this->expectException(JwtException::class);
        $this->service()->decode("{$header}.{$payload}.");
    }

    public function test_secret_terlalu_pendek_ditolak(): void
    {
        $this->expectException(JwtException::class);
        new JwtService('pendek', 60, 'x');
    }
}
