<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Loan;
use App\Models\Tool;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature test: menguji API dari luar, persis seperti frontend memanggilnya.
 * Memakai SQLite in-memory (lihat phpunit.xml), jadi database MySQL asli aman.
 *
 * Jalankan semua test:   php artisan test
 */
class ApiFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /** Login lewat endpoint asli, kembalikan token. */
    private function login(string $email): string
    {
        return $this->postJson('/api/auth/login', ['email' => $email, 'password' => 'password'])
            ->assertOk()
            ->json('token');
    }

    // ------------------------------------------------------------------ AUTH

    public function test_login_salah_401_dan_validasi_422(): void
    {
        $this->postJson('/api/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password']);

        $this->postJson('/api/auth/login', ['email' => 'admin@lab.test', 'password' => 'salah'])
            ->assertUnauthorized()
            ->assertJson(['message' => 'Email atau password salah.']);
    }

    public function test_login_berhasil_lalu_me_dan_logout(): void
    {
        $token = $this->login('admin@lab.test');

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'admin@lab.test')
            ->assertJsonPath('data.role', 'admin')
            ->assertJsonMissingPath('data.password');

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        // token yang sudah logout tidak boleh dipakai lagi
        $this->withToken($token)->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_tanpa_token_atau_token_palsu_ditolak_401(): void
    {
        $this->getJson('/api/tools')->assertUnauthorized();
        // 401 (bukan 404) walau id tidak ada -> cek token dilakukan sebelum route model binding
        $this->getJson('/api/tools/99999')->assertUnauthorized();
        $this->withToken('abc.def.ghi')->getJson('/api/tools')->assertUnauthorized();
    }

    // ------------------------------------------------------------ KATEGORI

    public function test_crud_kategori_oleh_admin(): void
    {
        $token = $this->login('admin@lab.test');

        $id = $this->withToken($token)->postJson('/api/categories', ['name' => 'Elektronika'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Elektronika')
            ->json('data.id');

        // nama unik
        $this->withToken($token)->postJson('/api/categories', ['name' => 'Elektronika'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        // update dengan nama sendiri tidak boleh error unique
        $this->withToken($token)->putJson("/api/categories/{$id}", ['name' => 'Elektronika', 'description' => 'baru'])
            ->assertOk()
            ->assertJsonPath('data.description', 'baru');

        $this->withToken($token)->deleteJson("/api/categories/{$id}")->assertNoContent();
        $this->withToken($token)->getJson("/api/categories/{$id}")->assertNotFound();
    }

    public function test_kategori_yang_masih_dipakai_tidak_bisa_dihapus(): void
    {
        $token = $this->login('admin@lab.test');
        $category = Category::where('name', 'Jaringan')->first();

        $this->withToken($token)->deleteJson("/api/categories/{$category->id}")->assertConflict();
    }

    public function test_siswa_tidak_boleh_mengubah_master_data(): void
    {
        $token = $this->login('siswa@lab.test');

        $this->withToken($token)->getJson('/api/categories')->assertOk();
        $this->withToken($token)->postJson('/api/categories', ['name' => 'X'])->assertForbidden();
        $this->withToken($token)->deleteJson('/api/tools/1')->assertForbidden();
    }

    // ---------------------------------------------------------------- ALAT

    public function test_daftar_alat_dengan_pagination_dan_pencarian(): void
    {
        $token = $this->login('siswa@lab.test');

        $this->withToken($token)->getJson('/api/tools?per_page=3')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 10)
            ->assertJsonStructure(['data' => [['id', 'code', 'name', 'stock', 'category' => ['id', 'name']]], 'links', 'meta']);

        $this->withToken($token)->getJson('/api/tools?q=router')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    // ---------------------------------------------------- FLOW PEMINJAMAN

    public function test_alur_lengkap_peminjaman(): void
    {
        $student = $this->login('siswa@lab.test');
        $admin = $this->login('admin@lab.test');
        $tool = Tool::where('code', 'LAB-MM-001')->first(); // stok 3

        $payload = [
            'tool_id' => $tool->id,
            'quantity' => 99,
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDay()->toDateString(),
            'purpose' => 'Presentasi',
        ];

        // stok tidak cukup -> 422 di field quantity
        $this->withToken($student)->postJson('/api/loans', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantity');

        // pengajuan valid -> pending
        $loanId = $this->withToken($student)->postJson('/api/loans', [...$payload, 'quantity' => 2])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.allowed_next', ['approved', 'rejected'])
            ->json('data.id');

        // siswa tidak boleh menyetujui
        $this->withToken($student)->patchJson("/api/loans/{$loanId}/approve")->assertForbidden();

        // admin menyetujui -> stok berkurang
        $this->withToken($admin)->patchJson("/api/loans/{$loanId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');
        $this->assertSame(1, $tool->fresh()->stock);

        // tidak bisa approve dua kali / tolak setelah disetujui
        $this->withToken($admin)->patchJson("/api/loans/{$loanId}/approve")->assertConflict();
        $this->withToken($admin)->patchJson("/api/loans/{$loanId}/reject", ['admin_note' => 'x'])->assertConflict();

        // siswa tidak bisa membatalkan yang sudah disetujui
        $this->withToken($student)->deleteJson("/api/loans/{$loanId}")->assertConflict();

        // dikembalikan -> stok kembali
        $this->withToken($admin)->patchJson("/api/loans/{$loanId}/return")
            ->assertOk()
            ->assertJsonPath('data.status', 'returned');
        $this->assertSame(3, $tool->fresh()->stock);
    }

    public function test_tolak_wajib_catatan_dan_siswa_hanya_melihat_miliknya(): void
    {
        $admin = $this->login('admin@lab.test');
        $other = $this->login('siswa2@lab.test');
        $loan = Loan::first(); // milik siswa@lab.test (dari seeder)

        $this->withToken($admin)->patchJson("/api/loans/{$loan->id}/reject")
            ->assertStatus(422)
            ->assertJsonValidationErrors('admin_note');

        $this->withToken($admin)->patchJson("/api/loans/{$loan->id}/reject", ['admin_note' => 'Sedang dipakai'])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        // siswa lain tidak melihat & tidak boleh membuka peminjaman ini
        $this->withToken($other)->getJson('/api/loans')->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($other)->getJson("/api/loans/{$loan->id}")->assertForbidden();
    }
}
