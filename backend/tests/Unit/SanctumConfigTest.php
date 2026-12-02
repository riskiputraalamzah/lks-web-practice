<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Unit test config/sanctum.php (tanpa database, tanpa HTTP).
 * Jalankan: php artisan test --filter=SanctumConfigTest
 *
 * Kenapa config perlu dites? Karena bagi Sanctum, expiration null/0 berarti
 * "token tidak pernah kedaluwarsa". Salah isi .env bisa jadi lubang keamanan
 * tanpa ada pesan error sama sekali.
 */
class SanctumConfigTest extends TestCase
{
    private ?string $original = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->original = $_ENV['SANCTUM_EXPIRATION'] ?? null;
    }

    protected function tearDown(): void
    {
        // Kembalikan seperti semula supaya tidak memengaruhi test lain.
        $this->setEnv($this->original);
        parent::tearDown();
    }

    private function setEnv(?string $value): void
    {
        if ($value === null) {
            unset($_ENV['SANCTUM_EXPIRATION'], $_SERVER['SANCTUM_EXPIRATION']);
            putenv('SANCTUM_EXPIRATION');

            return;
        }

        $_ENV['SANCTUM_EXPIRATION'] = $_SERVER['SANCTUM_EXPIRATION'] = $value;
        putenv("SANCTUM_EXPIRATION={$value}");
    }

    private function config(): array
    {
        return require __DIR__.'/../../config/sanctum.php';
    }

    /** @return array<string, array{?string, int}> */
    public static function expirationProvider(): array
    {
        return [
            'diisi angka' => ['30', 30],
            'tidak ada di .env' => [null, 120],
            'kosong di .env' => ['', 120],
            'nol' => ['0', 120],
            'bukan angka' => ['abc', 120],
        ];
    }

    #[DataProvider('expirationProvider')]
    public function test_token_selalu_punya_masa_berlaku(?string $env, int $expected): void
    {
        $this->setEnv($env);

        $this->assertSame($expected, $this->config()['expiration']);
    }

    public function test_hanya_mode_bearer_token_yang_aktif(): void
    {
        $config = $this->config();

        $this->assertSame([], $config['guard']);      // session 'web' tidak ikut dicek
        $this->assertSame([], $config['stateful']);   // tidak ada domain SPA cookie
        $this->assertFalse($config['routes']);        // /sanctum/csrf-cookie mati
    }
}
