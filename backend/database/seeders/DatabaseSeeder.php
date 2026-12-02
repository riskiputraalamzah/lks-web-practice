<?php

namespace Database\Seeders;

use App\Enums\LoanStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh supaya aplikasi bisa langsung dicoba.
 *   php artisan migrate:fresh --seed
 *
 * Akun (password semua: password)
 *   admin@lab.test   -> Admin
 *   siswa@lab.test   -> Siswa
 *   siswa2@lab.test  -> Siswa
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin Lab RPL',
            'email' => 'admin@lab.test',
            'password' => 'password', // otomatis di-hash (cast 'hashed' di model)
            'role' => Role::Admin,
        ]);

        $siswa = User::create([
            'name' => 'Budi Santoso',
            'email' => 'siswa@lab.test',
            'password' => 'password',
            'role' => Role::Student,
        ]);

        User::create([
            'name' => 'Siti Aminah',
            'email' => 'siswa2@lab.test',
            'password' => 'password',
            'role' => Role::Student,
        ]);

        $data = [
            'Jaringan' => [
                ['LAB-NET-001', 'Router MikroTik hEX', 5],
                ['LAB-NET-002', 'Switch 8 Port', 8],
                ['LAB-NET-003', 'Crimping Tool RJ45', 15],
                ['LAB-NET-004', 'LAN Tester', 10],
            ],
            'Komputer' => [
                ['LAB-PC-001', 'Laptop Asus Vivobook', 6],
                ['LAB-PC-002', 'Mouse USB', 20],
                ['LAB-PC-003', 'Flashdisk 32GB', 12],
            ],
            'Multimedia' => [
                ['LAB-MM-001', 'Proyektor Epson', 3],
                ['LAB-MM-002', 'Kamera DSLR Canon', 2],
                ['LAB-MM-003', 'Tripod', 4],
            ],
        ];

        foreach ($data as $categoryName => $tools) {
            $category = Category::create([
                'name' => $categoryName,
                'description' => "Peralatan {$categoryName} untuk praktik siswa.",
            ]);

            foreach ($tools as [$code, $name, $stock]) {
                $category->tools()->create(compact('code', 'name', 'stock'));
            }
        }

        // Satu contoh pengajuan yang masih pending, supaya admin langsung
        // bisa mencoba tombol Setujui / Tolak.
        Loan::create([
            'user_id' => $siswa->id,
            'tool_id' => Tool::where('code', 'LAB-NET-001')->value('id'),
            'quantity' => 1,
            'borrow_date' => now()->toDateString(),
            'due_date' => now()->addDays(3)->toDateString(),
            'purpose' => 'Praktik konfigurasi routing statis',
            'status' => LoanStatus::Pending,
        ]);
    }
}
