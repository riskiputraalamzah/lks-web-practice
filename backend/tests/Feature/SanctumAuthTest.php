<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Menguji autentikasi Sanctum (pengganti JwtServiceTest di branch master).
 * Jalankan: php artisan test --filter=SanctumAuthTest
 *
 * Login SENGAJA lewat endpoint asli, bukan Sanctum::actingAs(). actingAs()
 * melewati pemeriksaan token, padahal justru itu yang ingin diuji di sini.
 */
class SanctumAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function login(string $email = 'admin@lab.test'): string
    {
        return $this->postJson('/api/auth/login', ['email' => $email, 'password' => 'password'])
            ->assertOk()
            ->json('token');
    }

    // ------------------------------------------------------- KONTRAK & TOKEN

    public function test_kontrak_response_login_sama_dengan_versi_jwt(): void
    {
        $response = $this->postJson('/api/auth/login', ['email' => 'admin@lab.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('message', 'Login berhasil.')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('expires_in', 7200)
            ->assertJsonPath('user.role', 'admin');

        // Tidak boleh ada field yang hilang ATAU bertambah.
        $this->assertSame(['message', 'token', 'token_type', 'expires_in', 'user'], array_keys($response->json()));
        $this->assertSame(['id', 'name', 'email', 'role', 'role_label'], array_keys($response->json('user')));
    }

    public function test_token_disimpan_dalam_bentuk_hash(): void
    {
        $token = $this->login();
        [$id, $secret] = explode('|', $token, 2); // format "id|token"

        $row = PersonalAccessToken::sole();

        $this->assertSame((int) $id, $row->id);
        $this->assertNotSame($secret, $row->token);
        $this->assertSame(hash('sha256', $secret), $row->token);
    }

    public function test_token_palsu_ditolak(): void
    {
        $token = $this->login();
        [$id, $secret] = explode('|', $token, 2);
        $hash = PersonalAccessToken::sole()->token;

        $fakes = [
            'abc.def.ghi',              // format JWT lama
            "{$id}|salah",              // id benar, token salah
            "99999|{$secret}",          // token benar, id tidak ada
            "{$id}|{$hash}",            // hash dari database yang bocor
            "{$id}|",                   // token kosong
        ];

        foreach ($fakes as $fake) {
            $this->withToken($fake)->getJson('/api/auth/me')
                ->assertUnauthorized()
                ->assertExactJson(['message' => 'Token tidak valid atau sudah kedaluwarsa. Silakan login ulang.']);
        }
    }

    public function test_token_milik_user_yang_dihapus_ditolak(): void
    {
        $token = $this->login('siswa2@lab.test');
        User::where('email', 'siswa2@lab.test')->delete();

        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    // ---------------------------------------------------------------- LOGOUT

    public function test_logout_menghapus_token_dan_token_tidak_bisa_dipakai_lagi(): void
    {
        $token = $this->login();
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->postJson('/api/auth/logout')
            ->assertOk()
            ->assertExactJson(['message' => 'Logout berhasil.']);

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
        $this->withToken($token)->postJson('/api/auth/logout')->assertUnauthorized();
    }

    public function test_logout_hanya_menghapus_token_yang_dipakai(): void
    {
        $laptop = $this->login();
        $hp = $this->login();

        $this->withToken($laptop)->postJson('/api/auth/logout')->assertOk();

        $this->withToken($laptop)->getJson('/api/auth/me')->assertUnauthorized();
        $this->withToken($hp)->getJson('/api/auth/me')->assertOk();
    }

    // ----------------------------------------------------------- KEDALUWARSA

    public function test_token_kedaluwarsa_ditolak(): void
    {
        $token = $this->login();

        // travel() memajukan waktu, jadi tidak perlu menunggu 2 jam sungguhan.
        $this->travel(119)->minutes();
        $this->withToken($token)->getJson('/api/auth/me')->assertOk();

        $this->travel(2)->minutes(); // total 121 menit
        $this->withToken($token)->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Token tidak valid atau sudah kedaluwarsa. Silakan login ulang.']);
    }

    public function test_prune_hanya_menghapus_token_yang_lama_kedaluwarsa(): void
    {
        $this->login();
        $this->travel(27)->hours(); // lewat 2 jam masa berlaku + 24 jam masa simpan
        $this->login();

        $this->artisan('sanctum:prune-expired', ['--hours' => 24])->assertSuccessful();

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_prune_terdaftar_di_jadwal(): void
    {
        // Memuat kernel console supaya routes/console.php dibaca.
        $this->artisan('schedule:list')->assertSuccessful();

        $commands = collect($this->app->make(Schedule::class)->events())->pluck('command')->implode(' ');

        $this->assertStringContainsString('sanctum:prune-expired', $commands);
    }

    // ------------------------------------------------- 401 & URUTAN MIDDLEWARE

    public function test_401_tetap_json_indonesia_walau_tanpa_header_accept(): void
    {
        // get() biasa (bukan getJson) = TANPA "Accept: application/json".
        // Tanpa redirectGuestsTo(fn () => null) ini menjadi 500 "Route [login] not defined".
        $this->get('/api/tools')
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson(['message' => 'Token tidak ditemukan. Silakan login terlebih dahulu.']);

        $this->get('/api/tools', ['Authorization' => 'Bearer 1|salah', 'Accept' => 'text/html'])
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/json')
            ->assertExactJson(['message' => 'Token tidak valid atau sudah kedaluwarsa. Silakan login ulang.']);
    }

    public function test_auth_dan_role_dicek_sebelum_route_model_binding(): void
    {
        // Tanpa token + id tidak ada -> 401 (bukan 404)
        $this->getJson('/api/tools/99999')->assertUnauthorized();
        $this->deleteJson('/api/categories/99999')->assertUnauthorized();

        // Role salah + id tidak ada -> 403 (bukan 404)
        $student = $this->login('siswa@lab.test');
        $this->withToken($student)->deleteJson('/api/tools/99999')->assertForbidden();

        // Role benar + id tidak ada -> baru 404
        $admin = $this->login();
        $this->withToken($admin)->deleteJson('/api/tools/99999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Data atau endpoint tidak ditemukan.']);
    }

    // ------------------------------------------------------------ BUKAN COOKIE

    public function test_mode_spa_cookie_tidak_aktif(): void
    {
        // Login lewat session (guard web) tidak membuka API: hanya Bearer token.
        $this->be(User::first(), 'web');
        $this->getJson('/api/auth/me', ['Origin' => 'http://localhost:5173'])->assertUnauthorized();

        $this->get('/sanctum/csrf-cookie')->assertNotFound();
        $this->assertFalse(config('cors.supports_credentials'));
    }
}
