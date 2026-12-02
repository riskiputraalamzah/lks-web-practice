# Peminjaman Alat Lab — React + Laravel 13 (Materi LKS)

Contoh project **best practice komunikasi Frontend ↔ Backend** dengan aturan:

- **Tanpa package pihak ketiga.** Hanya bawaan framework.
  - Frontend: React + Vite. Pakai `fetch()` (tanpa axios), router buatan sendiri (tanpa react-router), CSS biasa (tanpa Tailwind/Bootstrap).
  - Backend: Laravel 13 + MySQL, dengan **JWT manual** (tanpa Sanctum / tymon / firebase-jwt).
- Setiap file penting diberi **komentar berbahasa Indonesia** yang menjelaskan *apa* yang dilakukan dan *kenapa* ditulis begitu.

## Studi kasus

| Bagian | Isi |
|---|---|
| **Login** | JWT HS256 manual, logout dengan *blacklist* token, 2 role: **admin** & **siswa** |
| **CRUD #1 — Kategori** | CRUD dasar: list + cari, tambah, edit, hapus (409 jika masih dipakai) |
| **CRUD #2 — Alat** | CRUD + relasi kategori + pencarian + filter + **pagination** |
| **Flow status — Peminjaman** | `pending → approved → returned` atau `pending → rejected`, stok otomatis berkurang/bertambah |

## Struktur folder

```
lks-peminjaman-alat/
├── README.md                    ← file ini (cara install & menjalankan)
├── docs/
│   ├── API.md                   ← daftar endpoint + contoh request/response
│   └── BEST-PRACTICE.md         ← penjelasan pola FE↔BE (bahan belajar utama)
├── backend/                     ← Laravel 13 (API saja)
│   ├── app/
│   │   ├── Enums/               Role, LoanStatus (aturan flow status)
│   │   ├── Exceptions/          JwtException
│   │   ├── Http/Controllers/Api AuthController, CategoryController, ToolController, LoanController
│   │   ├── Http/Middleware/     JwtAuthenticate ('jwt'), EnsureRole ('role:admin')
│   │   ├── Http/Requests/       FormRequest untuk validasi
│   │   ├── Http/Resources/      API Resource untuk membentuk JSON
│   │   ├── Models/
│   │   └── Services/JwtService.php   ← implementasi JWT manual
│   ├── bootstrap/app.php        routing api, alias middleware, error JSON
│   ├── config/jwt.php, config/cors.php
│   ├── routes/api.php           semua endpoint
│   ├── routes/console.php       php artisan jwt:secret / jwt:prune
│   └── tests/                   Unit (JWT) & Feature (alur API lengkap)
└── frontend/                    ← React + Vite
    └── src/
        ├── lib/api.js           ← SATU-SATUNYA pemanggil fetch()
        ├── services/            fungsi per endpoint (authService, toolService, ...)
        ├── router/Router.jsx    router manual (History API)
        ├── context/             AuthContext (login), ToastContext (notifikasi)
        ├── hooks/               useFetch (GET + AbortController), useForm (form + error 422)
        ├── components/          Layout, FormField, Pagination, Modal, ...
        ├── pages/               halaman per fitur
        ├── routes.js            daftar route + role
        └── App.jsx              route guard (login / role)
```

## Prasyarat

| Software | Versi |
|---|---|
| PHP | **8.3 atau lebih baru**, dengan ekstensi `pdo_mysql` (dan `pdo_sqlite` untuk menjalankan test) |
| Composer | 2.x |
| MySQL / MariaDB | MySQL 8 / MariaDB 10.6 ke atas (Laragon / XAMPP) |
| Node.js | **20.19+ atau 22.12+** (syarat Vite 8) |

## Menjalankan backend

```bash
cd backend
composer install
cp .env.example .env          # Windows CMD: copy .env.example .env
php artisan key:generate
php artisan jwt:secret        # membuat JWT_SECRET di .env

# Buat database kosong "lks_peminjaman_alat" di MySQL (lewat phpMyAdmin / HeidiSQL),
# sesuaikan DB_USERNAME & DB_PASSWORD di .env, lalu:
php artisan migrate:fresh --seed

php artisan serve             # http://localhost:8000
```

Cek: buka `http://localhost:8000`. Kalau muncul JSON `"API berjalan..."`, backend sudah siap.
Daftar endpoint bisa dilihat dengan `php artisan route:list --path=api`.

## Menjalankan frontend

```bash
cd frontend
npm install
cp .env.example .env          # isi: VITE_API_URL=http://localhost:8000/api
npm run dev                   # http://localhost:5173
```

> Frontend harus dibuka di **http://localhost:5173**. Alamat ini yang diizinkan oleh CORS di backend
> (`FRONTEND_URL` di `backend/.env`). Kalau port atau alamatnya diganti, ubah juga nilai di sana.

## Akun demo (password semua: `password`)

| Email | Role |
|---|---|
| `admin@lab.test` | Admin |
| `siswa@lab.test` | Siswa (sudah punya 1 pengajuan *pending*) |
| `siswa2@lab.test` | Siswa |

## Menjalankan test backend

```bash
cd backend
php artisan test
```

Test memakai SQLite in-memory, jadi database MySQL tidak tersentuh. Isinya:

- `tests/Unit/JwtServiceTest.php`: token valid, token diubah, secret salah, kedaluwarsa, dan `alg: none`.
- `tests/Feature/ApiFlowTest.php`: login/logout, 401/403/404/409/422, CRUD, serta alur peminjaman dan perubahan stok.

## Masalah yang sering muncul

| Gejala | Penyebab & solusi |
|---|---|
| Di frontend muncul *"Tidak dapat terhubung ke server"* | Backend belum jalan, `VITE_API_URL` salah, atau origin diblokir CORS. Cek tab **Console** di DevTools. |
| Error CORS di Console | `FRONTEND_URL` di `backend/.env` harus sama persis dengan alamat frontend, termasuk port. Setelah mengubah `.env`, jalankan `php artisan config:clear`. |
| Error 500 *"JWT_SECRET belum diatur"* | Jalankan `php artisan jwt:secret`. |
| Selalu 401 setelah mengganti `JWT_SECRET` | Token lama dibuat dengan secret lama. Logout, lalu login ulang. |
| Refresh halaman `/tools` menghasilkan 404 saat di-*deploy* | Server web harus mengarahkan semua path ke `index.html` (SPA fallback). Saat development (`npm run dev`), Vite sudah mengurus ini. |

Bahan belajar utama ada di **[docs/BEST-PRACTICE.md](docs/BEST-PRACTICE.md)**.
