# Peminjaman Alat Lab — React + Laravel 13 (Materi LKS)

> **Branch `sanctum-react-router`**: versi kedua, memakai **Laravel Sanctum** dan **React Router**.
> Versi pertama (JWT manual + router manual, tanpa package) ada di branch `master`.
> Lihat [Perbedaan dengan branch master](#perbedaan-dengan-branch-master).

Contoh project **best practice komunikasi Frontend ↔ Backend** dengan aturan:

- **Package tambahan hanya dua**, yaitu yang diizinkan aturan lomba:
  - Frontend: React + Vite + **React Router v7** (package `react-router`). Tetap pakai `fetch()` (tanpa axios) dan CSS biasa (tanpa Tailwind/Bootstrap).
  - Backend: Laravel 13 + MySQL + **Laravel Sanctum** (mode API token / Bearer, bukan SPA cookie).
- Setiap file penting diberi **komentar berbahasa Indonesia** yang menjelaskan *apa* yang dilakukan dan *kenapa* ditulis begitu.

## Studi kasus

| Bagian | Isi |
|---|---|
| **Login** | Sanctum personal access token, logout = token dihapus, 2 role: **admin** & **siswa** |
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
│   │   ├── Http/Controllers/Api AuthController, CategoryController, ToolController, LoanController
│   │   ├── Http/Middleware/     EnsureRole ('role:admin'); 'auth:sanctum' sudah bawaan
│   │   ├── Http/Requests/       FormRequest untuk validasi
│   │   ├── Http/Resources/      API Resource untuk membentuk JSON
│   │   └── Models/              User memakai trait HasApiTokens
│   ├── bootstrap/app.php        routing api, urutan middleware, error JSON (termasuk 401)
│   ├── config/sanctum.php, config/cors.php
│   ├── routes/api.php           semua endpoint
│   ├── routes/console.php       jadwal sanctum:prune-expired
│   └── tests/                   Unit (config Sanctum) & Feature (auth + alur API lengkap)
└── frontend/                    ← React + Vite
    └── src/
        ├── lib/api.js           ← SATU-SATUNYA pemanggil fetch()
        ├── services/            fungsi per endpoint (authService, toolService, ...)
        ├── router/              guards.jsx (RequireAuth, RequireRole, GuestOnly), ScrollToTop.jsx
        ├── context/             AuthContext (login), ToastContext (notifikasi)
        ├── hooks/               useFetch (GET + AbortController), useForm (form + error 422)
        ├── components/          Layout, FormField, Pagination, Modal, ...
        ├── pages/               halaman per fitur
        ├── main.jsx             BrowserRouter + Provider
        └── App.jsx              daftar route (<Routes>) + guard + Layout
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

# Buat database kosong "lks_peminjaman_alat" di MySQL (lewat phpMyAdmin / HeidiSQL),
# sesuaikan DB_USERNAME & DB_PASSWORD di .env, lalu:
php artisan migrate:fresh --seed

php artisan serve             # http://localhost:8000
```

Cek: buka `http://localhost:8000`. Kalau muncul JSON `"API berjalan..."`, backend sudah siap.
Daftar endpoint bisa dilihat dengan `php artisan route:list --path=api`.

Masa berlaku token diatur lewat `SANCTUM_EXPIRATION` (menit) di `.env`, bawaannya 120.
Token kedaluwarsa dibersihkan dengan `php artisan sanctum:prune-expired`. Perintah ini sudah dijadwalkan
harian; saat development, penjadwal dijalankan dengan `php artisan schedule:work` (opsional).

> **Pindah dari branch `master`?** Jalankan ulang `composer install`, lalu `php artisan migrate` (cukup menambah
> tabel `personal_access_tokens`, data lama aman), dan `npm install` di `frontend/`. Tambahkan
> `SANCTUM_EXPIRATION=120` di `.env`. Tabel `revoked_tokens` dan baris `JWT_*` boleh dibiarkan, sehingga satu
> database bisa dipakai kedua branch. Hati-hati: `migrate:fresh` **menghapus semua data** dan hanya membuat
> tabel milik branch yang sedang aktif.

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

- `tests/Unit/SanctumConfigTest.php`: token selalu punya masa berlaku walau `.env` salah isi, dan hanya mode Bearer yang aktif.
- `tests/Feature/SanctumAuthTest.php`: kontrak login, token ter-hash, token palsu, logout menghapus token, token kedaluwarsa, prune, 401 JSON tanpa header `Accept`, dan urutan middleware.
- `tests/Feature/ApiFlowTest.php`: login/logout, 401/403/404/409/422, CRUD, serta alur peminjaman dan perubahan stok.

## Masalah yang sering muncul

| Gejala | Penyebab & solusi |
|---|---|
| Di frontend muncul *"Tidak dapat terhubung ke server"* | Backend belum jalan, `VITE_API_URL` salah, atau origin diblokir CORS. Cek tab **Console** di DevTools. |
| Error CORS di Console | `FRONTEND_URL` di `backend/.env` harus sama persis dengan alamat frontend, termasuk port. Setelah mengubah `.env`, jalankan `php artisan config:clear`. |
| Error 500 *"Table ... personal_access_tokens doesn't exist"* | Migration Sanctum belum dijalankan. Jalankan `php artisan migrate` (atau `migrate:fresh --seed`). |
| Error *"Call to undefined method ...createToken()"* | Model `User` belum memakai trait `HasApiTokens`. |
| Error 500 *"Route [login] not defined"* | `redirectGuestsTo(fn () => null)` di `bootstrap/app.php` terhapus. |
| Selalu 401 setelah `migrate:fresh` | Tabel token ikut dikosongkan. Login ulang. |
| Selalu 401 padahal token benar (di Apache) | Header `Authorization` dibuang Apache. Pastikan `public/.htaccess` bawaan Laravel tidak diubah. |
| Refresh halaman `/tools` menghasilkan 404 saat di-*deploy* | Server web harus mengarahkan semua path ke `index.html` (SPA fallback). Saat development (`npm run dev`), Vite sudah mengurus ini. |

## Perbedaan dengan branch master

Kontrak API **tidak berubah**, jadi `frontend/src/lib/`, `services/`, dan `hooks/` sama persis di kedua branch.

| Bagian | `master` | `sanctum-react-router` |
|---|---|---|
| Buat & cek token | `app/Services/JwtService.php`, `app/Exceptions/JwtException.php` | Package `laravel/sanctum` + trait `HasApiTokens` di `app/Models/User.php` |
| Middleware login | `app/Http/Middleware/JwtAuthenticate.php` (`jwt`) | `auth:sanctum` (bawaan) |
| Konfigurasi | `config/jwt.php`, `JWT_SECRET`, `JWT_TTL` | `config/sanctum.php`, `SANCTUM_EXPIRATION` |
| Tabel & model | `revoked_tokens` (token yang **ditolak**), `RevokedToken.php` | `personal_access_tokens` (token yang **berlaku**), model bawaan Sanctum |
| Logout | Simpan `jti` ke daftar hitam | Hapus baris token |
| Pembersihan | `php artisan jwt:prune` (manual) | `sanctum:prune-expired` (terjadwal di `routes/console.php`) |
| Response 401 | Dibuat di `JwtAuthenticate` | Handler `AuthenticationException` di `bootstrap/app.php` |
| Test auth | `tests/Unit/JwtServiceTest.php` | `tests/Feature/SanctumAuthTest.php`, `tests/Unit/SanctumConfigTest.php` |
| Router | `src/router/Router.jsx` (buatan sendiri) | Package `react-router` (`BrowserRouter` di `main.jsx`) |
| Daftar route | `src/routes.js` | `<Routes>` di `src/App.jsx` |
| Penjaga akses | Rangkaian `if` di `src/App.jsx` | `src/router/guards.jsx` |
| Parameter URL | Prop `params` | `useParams()` |
| Query string | `useRouter().query` | `useSearchParams()` |
| Menu aktif | Cek `pathname` manual | `<NavLink>` |

Satu hal yang terlihat berbeda: **teks** pesan 401 lebih umum. Sanctum tidak memberi tahu alasan token ditolak
(rusak, kedaluwarsa, atau sudah logout). Status code dan bentuk JSON-nya tetap sama.

Kelebihan dan kekurangan masing-masing ada di [docs/BEST-PRACTICE.md bagian 8](docs/BEST-PRACTICE.md#8-perbedaan-dengan-branch-master).

Bahan belajar utama ada di **[docs/BEST-PRACTICE.md](docs/BEST-PRACTICE.md)**.
