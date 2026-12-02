# Dokumentasi API

Base URL: `http://localhost:8000/api`

Header untuk **setiap** request:

```
Accept: application/json
Content-Type: application/json        (jika ada body)
Authorization: Bearer <token>         (semua endpoint kecuali login)
```

## Format response (konsisten)

| Situasi | Status | Body |
|---|---|---|
| Ambil 1 data | 200 | `{ "data": { ... } }` |
| Ambil banyak data (tanpa pagination) | 200 | `{ "data": [ ... ] }` |
| Ambil banyak data (dengan pagination) | 200 | `{ "data": [...], "links": {...}, "meta": {...} }` |
| Data berhasil dibuat | **201** | `{ "data": { ... }, "message": "..." }` |
| Data berhasil diubah / aksi status | 200 | `{ "data": { ... }, "message": "..." }` |
| Data berhasil dihapus | **204** | *(kosong)* |
| Belum login / token salah / kedaluwarsa | **401** | `{ "message": "..." }` |
| Login, tapi role tidak berhak | **403** | `{ "message": "..." }` |
| Data / endpoint tidak ada | **404** | `{ "message": "..." }` |
| Bentrok dengan kondisi data (masih dipakai, status tidak valid, stok habis) | **409** | `{ "message": "..." }` |
| Validasi gagal | **422** | `{ "message": "...", "errors": { "field": ["pesan"] } }` |
| Terlalu banyak percobaan login | 429 | `{ "message": "Too Many Attempts." }` |

---

## Auth

### `POST /auth/login` (publik)

```json
// request
{ "email": "admin@lab.test", "password": "password" }

// 200
{
  "message": "Login berhasil.",
  "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3Mi...",
  "token_type": "Bearer",
  "expires_in": 7200,
  "user": { "id": 1, "name": "Admin Lab RPL", "email": "admin@lab.test", "role": "admin", "role_label": "Admin Lab" }
}

// 401
{ "message": "Email atau password salah." }

// 422
{ "message": "Email wajib diisi. (and 1 more error)", "errors": { "email": ["Email wajib diisi."], "password": ["Password wajib diisi."] } }
```

### `GET /auth/me`
→ `200 { "data": { id, name, email, role, role_label } }`

### `POST /auth/logout`
→ `200 { "message": "Logout berhasil." }`. Setelah ini token tersebut ditolak (401).

---

## Kategori (CRUD #1)

| Method | URL | Role | Body | Sukses |
|---|---|---|---|---|
| GET | `/categories?q=jar` | semua | – | 200 list (dengan `tools_count`) |
| GET | `/categories/{id}` | semua | – | 200 |
| POST | `/categories` | admin | `{ name, description? }` | 201 |
| PUT | `/categories/{id}` | admin | `{ name, description? }` | 200 |
| DELETE | `/categories/{id}` | admin | – | 204 / **409** jika masih punya alat |

Contoh item:
```json
{ "id": 1, "name": "Jaringan", "description": "...", "tools_count": 4, "created_at": "2026-12-02T08:00:00+00:00", "updated_at": "..." }
```

---

## Alat (CRUD #2)

| Method | URL | Role | Body | Sukses |
|---|---|---|---|---|
| GET | `/tools?q=&category_id=&page=1&per_page=10` | semua | – | 200 paginated |
| GET | `/tools/{id}` | semua | – | 200 |
| POST | `/tools` | admin | `{ category_id, code, name, stock, description? }` | 201 |
| PUT | `/tools/{id}` | admin | sama | 200 |
| DELETE | `/tools/{id}` | admin | – | 204 / **409** jika punya riwayat pinjam |

Aturan validasi: `code` unik, huruf/angka/`-`/`_` (otomatis dijadikan HURUF BESAR). `stock` antara 0–9999. `per_page` maksimal 50.

Contoh response list:
```json
{
  "data": [
    { "id": 1, "category_id": 1, "code": "LAB-NET-001", "name": "Router MikroTik hEX", "stock": 5,
      "description": null, "category": { "id": 1, "name": "Jaringan", ... } }
  ],
  "links": { "first": "...?page=1", "last": "...?page=2", "prev": null, "next": "...?page=2" },
  "meta": { "current_page": 1, "from": 1, "last_page": 2, "per_page": 10, "to": 10, "total": 12, ... }
}
```

---

## Peminjaman (flow status)

```
                ┌──> approved ──> returned
  pending ──────┤
                └──> rejected
```

| Method | URL | Role | Body | Efek |
|---|---|---|---|---|
| GET | `/loans?status=pending&page=1` | semua | – | admin: semua data, siswa: hanya miliknya |
| GET | `/loans/{id}` | semua | – | siswa lain → 403 |
| POST | `/loans` | siswa | `{ tool_id, quantity, borrow_date, due_date, purpose }` | 201, status `pending` |
| DELETE | `/loans/{id}` | siswa (pemilik) | – | 204, hanya saat `pending` (selain itu 409) |
| PATCH | `/loans/{id}/approve` | admin | – | `pending → approved`, **stok − quantity** |
| PATCH | `/loans/{id}/reject` | admin | `{ admin_note }` | `pending → rejected` |
| PATCH | `/loans/{id}/return` | admin | – | `approved → returned`, **stok + quantity** |

Transisi yang tidak sah (misalnya approve dua kali) menghasilkan **409**.
Jika jumlah melebihi stok saat diajukan, hasilnya **422** pada field `quantity`.

Contoh item:
```json
{
  "id": 1, "quantity": 1, "borrow_date": "2026-12-02", "due_date": "2026-12-05",
  "purpose": "Praktik konfigurasi routing statis",
  "status": "pending", "status_label": "Menunggu Persetujuan",
  "allowed_next": ["approved", "rejected"],
  "admin_note": null, "decided_at": null, "returned_at": null, "created_at": "...",
  "user": { ... }, "tool": { ..., "category": { ... } }
}
```

`allowed_next` dipakai frontend untuk menentukan tombol aksi yang muncul. Dengan begitu aturan flow cukup ditulis di backend saja.

---

## Mencoba API tanpa frontend (curl)

```bash
# login, simpan token
TOKEN=$(curl -s -X POST http://localhost:8000/api/auth/login \
  -H "Accept: application/json" -H "Content-Type: application/json" \
  -d '{"email":"admin@lab.test","password":"password"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->token;')

curl -s http://localhost:8000/api/tools?q=router \
  -H "Accept: application/json" -H "Authorization: Bearer $TOKEN"
```
