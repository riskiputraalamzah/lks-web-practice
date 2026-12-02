# Best Practice Komunikasi React ↔ Laravel

Dokumen ini menjelaskan **pola** yang dipakai di project. Setiap pola menunjuk ke file aslinya, jadi bisa langsung dibaca bersama kodenya.

---

## 1. Gambaran besar

```
┌──────────────────────── FRONTEND (React) ─────────────────────────┐
│                                                                    │
│  Halaman (pages/*)           -> state UI, loading, error, form     │
│     │  memanggil                                                   │
│     ▼                                                              │
│  Service (services/*.js)     -> "toolService.list(query)"          │
│     │  memanggil                                                   │
│     ▼                                                              │
│  api.js (lib/api.js)         -> fetch(), header, token, ApiError   │
└─────┬──────────────────────────────────────────────────────────────┘
      │  HTTP + JSON   (Authorization: Bearer <JWT>)
┌─────▼──────────────────── BACKEND (Laravel) ──────────────────────┐
│  routes/api.php              -> URL + method -> controller         │
│  Middleware 'jwt'            -> token valid?           (gagal 401) │
│  Middleware 'role:admin'     -> role boleh?            (gagal 403) │
│  FormRequest                 -> input valid?           (gagal 422) │
│  Controller                  -> logika + aturan bisnis (409, dst.) │
│  Model (Eloquent)            -> database MySQL                     │
│  API Resource                -> bentuk JSON yang dikirim balik     │
└────────────────────────────────────────────────────────────────────┘
```

**Prinsip utama:** setiap lapisan punya **satu tugas**. Komponen tidak tahu URL. Service tidak tahu soal header. Controller tidak menulis aturan validasi.

---

## 2. Kontrak API: format harus konsisten

Frontend jadi sederhana kalau backend **selalu** menjawab dengan pola yang sama (lihat [API.md](API.md)):

- Data selalu di dalam `data`, pesan sukses di `message`.
- Error selalu punya `message`. Error validasi ditambah `errors: { field: [pesan] }`.
- **Status code dipakai dengan benar.** Frontend memutuskan tindakan berdasarkan status, bukan dengan membaca isi teks pesan.

| Status | Arti | Reaksi frontend |
|---|---|---|
| 200 / 201 | sukses | tampilkan data / toast sukses |
| 204 | sukses tanpa body | **jangan** `response.json()` |
| 401 | token hilang/salah/kedaluwarsa | logout otomatis → halaman login |
| 403 | tidak berhak | tampilkan pesan |
| 404 | tidak ada | tampilkan pesan |
| 409 | bentrok aturan bisnis | toast pesan dari server |
| 422 | validasi gagal | pesan merah di bawah **tiap input** |
| 0 *(buatan kita)* | jaringan/server mati/CORS | "Tidak dapat terhubung ke server" |

Di Laravel, format ini muncul otomatis karena `shouldRenderJsonWhen(...)` di `bootstrap/app.php` dan karena data dikirim lewat **API Resource** (`app/Http/Resources`).

---

## 3. Backend

### 3.1 Jalur sebuah request

Contoh: `PUT /api/tools/5`

1. `routes/api.php` mencocokkan URL dengan `ToolController@update`, dalam grup `jwt` + `role:admin`.
2. `JwtAuthenticate` memeriksa token. Kalau valid, user di-set dengan `Auth::setUser($user)`.
3. `EnsureRole` memeriksa `role === 'admin'`.
4. *Route Model Binding* mengubah `{tool}` menjadi objek `Tool`. Kalau tidak ada, hasilnya otomatis 404.
   - Urutan 2–3 sengaja dibuat **sebelum** binding (lihat `prependToPriorityList` di `bootstrap/app.php`). Dengan begitu, orang tanpa token tidak bisa menebak id mana yang ada.
5. `ToolRequest` memvalidasi input. Kalau gagal, hasilnya otomatis 422.
6. Controller menjalankan `$tool->update($request->validated())`.
7. `ToolResource` membentuk JSON jawaban.

### 3.2 JWT manual (`app/Services/JwtService.php`)

```
HEADER.PAYLOAD.SIGNATURE
eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOiIxIiwicm9sZSI6ImFkbWluIiwiZXhwIjoxNzk2...}.Kx8f...
```

- **Header & payload hanya di-*encode* base64url, tidak dienkripsi.** Siapa pun bisa membacanya, jadi jangan menaruh password atau data rahasia di dalamnya.
- **Signature** = `HMAC-SHA256(header.payload, JWT_SECRET)`. Inilah yang membuat token tidak bisa dipalsukan.
- Saat verifikasi, urutannya: format, lalu `alg` harus HS256 (tolak `none`), lalu signature dibandingkan dengan `hash_equals` (aman dari *timing attack*), lalu `exp`/`nbf`, lalu `iss`.
- Klaim yang dipakai: `sub` (id user), `role`, `iat`, `nbf`, `exp`, `iss`, dan `jti` (id unik token).

**Logout pada JWT.** JWT bersifat *stateless* (server tidak menyimpan token), sehingga token lama tetap valid sampai `exp`. Solusinya, `jti` token disimpan ke tabel `revoked_tokens` saat logout, dan middleware menolak `jti` yang ada di tabel itu. Data yang sudah kedaluwarsa dibersihkan dengan `php artisan jwt:prune`.

### 3.3 Aturan keamanan yang sering ditanya juri

- `user_id` peminjaman diambil dari **token** (`$request->user()->id`), **bukan dari input**. Kalau diambil dari input, siswa bisa meminjam atas nama orang lain.
- Siswa hanya melihat datanya sendiri. Filter `where('user_id', ...)` ada di **backend**. Menyembunyikan data di frontend saja tidak cukup.
- Pesan login gagal sama untuk "email tidak ada" maupun "password salah". Penyerang jadi tidak bisa menebak email yang terdaftar.
- Login dibatasi `throttle:10,1` (10 kali per menit) untuk mencegah *brute force*.
- `per_page` dibatasi maksimal 50.

### 3.4 Flow status (`app/Enums/LoanStatus.php`, `LoanController`)

- Aturan transisi ditulis di **satu tempat**, yaitu `LoanStatus::allowedNext()`.
- Setiap aksi punya endpoint sendiri (`/approve`, `/reject`, `/return`), karena efek sampingnya berbeda-beda.
- Perubahan status + stok dibungkus `DB::transaction` + `lockForUpdate()`. Jadi kalau dua admin menekan tombol "Setujui" bersamaan, stok tidak menjadi minus dan status tidak diproses dua kali.
- Resource mengirim `allowed_next`, sehingga frontend tinggal menampilkan tombol yang sesuai.

### 3.5 CORS (`config/cors.php`)

Frontend (`localhost:5173`) dan backend (`localhost:8000`) punya **origin berbeda**. Browser akan:
1. Mengirim *preflight* `OPTIONS` (karena ada header `Authorization` dan `Content-Type: application/json`).
2. Hanya meneruskan request kalau server menjawab `Access-Control-Allow-Origin: http://localhost:5173`.

Middleware `HandleCors` bawaan Laravel sudah menangani ini. Kita cukup mengatur `allowed_origins` lewat `FRONTEND_URL`.

---

## 4. Frontend

### 4.1 `lib/api.js`: satu pintu untuk semua request

Hal yang **wajib** dipahami:

```js
// 1. fetch() TIDAK melempar error untuk 4xx / 5xx!
const response = await fetch(url, options)
if (!response.ok) { /* harus dicek manual */ }

// 2. 204 tidak punya body -> response.json() akan error
if (response.status === 204) return null

// 3. Header Accept wajib, supaya Laravel selalu menjawab JSON
headers: { Accept: 'application/json' }

// 4. Body dikirim sebagai string JSON
body: JSON.stringify(data)
```

Semua error diubah menjadi `ApiError` yang membawa `status`, `message`, dan `errors`. Komponen cukup menulis:

```js
try {
  await toolService.create(payload)
} catch (err) {
  if (err.status === 422) form.setErrors(err.errors)
  else setMessage(err.message)
}
```

**401 global.** `api.js` memanggil `unauthorizedHandler` yang didaftarkan oleh `AuthContext`. Akibatnya, token yang kedaluwarsa di halaman mana pun langsung mengembalikan user ke login. Tidak perlu menulis `if (401)` di tiap halaman.

### 4.2 Service layer (`services/*.js`)

```js
export const toolService = {
  list:   (query, signal) => api.get('/tools', { query, signal }),
  get:    (id, signal)    => api.get(`/tools/${id}`, { signal }),
  create: (payload)       => api.post('/tools', payload),
  update: (id, payload)   => api.put(`/tools/${id}`, payload),
  remove: (id)            => api.delete(`/tools/${id}`),
}
```

Nama fungsinya sama untuk setiap resource, jadi mudah dihafal saat lomba. Kalau URL backend berubah, cukup ubah satu baris di sini.

### 4.3 READ: `hooks/useFetch.js`

```js
const { data, loading, error, reload } = useFetch(
  (signal) => toolService.list(filters, signal),
  [filters],          // fetch ulang otomatis saat filters berubah
)
```

- **Selalu tangani 3 keadaan:** `loading` (tampilkan loader), `error` (tampilkan pesan + tombol "Coba lagi"), dan data kosong (tampilkan "Belum ada data").
- **AbortController:** request lama dibatalkan saat `deps` berubah atau komponen ditutup. Ini mencegah *race condition*, yaitu respon lama datang belakangan dan menimpa hasil terbaru. Ini juga yang membuat `StrictMode` (yang menjalankan effect dua kali saat development) tidak menghasilkan data ganda.
- Saat memuat ulang, data lama **tetap tampil** tapi diredupkan (`is-refreshing`), sehingga tabel tidak berkedip kosong.

### 4.4 CREATE / UPDATE: `hooks/useForm.js` + `FormField`

Pola submit yang sama di semua form (`CategoryFormPage`, `ToolFormPage`, `LoanCreatePage`):

```js
async function handleSubmit(event) {
  event.preventDefault()          // cegah reload halaman
  form.setSubmitting(true)        // disable tombol -> tidak tersimpan dobel
  form.setErrors({})
  try {
    const res = isEdit ? await service.update(id, payload) : await service.create(payload)
    toast.success(res.message)    // pesan dari backend
    navigate('/daftar')
  } catch (err) {
    if (err.status === 422) form.setErrors(err.errors)   // per field
    else setMessage(err.message)                         // umum
  } finally {
    form.setSubmitting(false)
  }
}
```

Hal penting lainnya:
- **Controlled input.** Nilai input disimpan di state (`value` + `onChange`). Nilai `null` dari server diubah dulu menjadi `''`, supaya React tidak memberi peringatan *uncontrolled → controlled*.
- **Konversi tipe.** Input HTML selalu menghasilkan string. Ubah `stock` dan `category_id` dengan `Number(...)` sebelum dikirim.
- **Satu komponen untuk tambah & edit.** Bedanya hanya ada tidaknya `params.id`. Mode edit mengambil data lama dulu dengan GET, lalu mengisi form.
- Validasi di frontend hanya untuk respon cepat (UX). **Validasi yang menentukan tetap di backend.**

### 4.5 DELETE

```js
if (!window.confirm('Hapus?')) return
await categoryService.remove(id)    // 204 -> null
reload()                            // ambil ulang dari server
```

Setelah aksi, daftar diambil ulang (`reload()`) supaya selalu sama dengan kondisi server, misalnya stok yang ikut berubah. Error 409 ditampilkan apa adanya dari `err.message`.

### 4.6 Pencarian, filter, pagination

- Semua filter dikirim sebagai **query string** (`?q=&category_id=&page=`). Backend yang memfilter dan memotong halaman, bukan JavaScript.
- **Debounce 400 ms** pada kolom cari. Request baru dikirim setelah user berhenti mengetik, bukan pada setiap huruf.
- Setiap filter berubah, `page` dikembalikan ke 1.
- Komponen `Pagination` membaca `meta` dari `paginate()` Laravel.

### 4.7 Login & route guard (`AuthContext`, `App.jsx`, `routes.js`)

- Token disimpan di `localStorage`. Saat halaman di-refresh, status awalnya `loading`, lalu frontend memanggil `GET /auth/me` untuk memastikan token masih valid.
- `App.jsx` memeriksa route secara berurutan: route tidak ada, masih loading, sudah/belum login, lalu role.
- Menu dan tombol disembunyikan sesuai role **hanya demi kenyamanan tampilan**. Keamanan sebenarnya ada di middleware backend.

### 4.8 Router manual (`router/Router.jsx`)

- `history.pushState()` mengubah URL **tanpa reload**, lalu state lokasi diperbarui sehingga React menggambar ulang halaman.
- Event `popstate` menangani tombol Back/Forward.
- `matchPath('/tools/:id/edit', '/tools/5/edit')` menghasilkan `{ id: '5' }`.
- `<Link>` memanggil `preventDefault()`, tapi tetap membiarkan Ctrl+klik membuka tab baru.

---

## 5. Kesalahan umum

| Kesalahan | Akibat | Yang benar |
|---|---|---|
| Tidak mengirim `Accept: application/json` | Di konfigurasi Laravel standar, error bisa dijawab dengan redirect/HTML | Selalu kirim header ini (sudah otomatis di `api.js`) |
| Mengira `fetch` melempar error pada 4xx | Error 422/500 dianggap sukses | Cek `response.ok` |
| `response.json()` pada 204 | `SyntaxError: Unexpected end of JSON` | Cek `status === 204` |
| `user_id` dikirim dari form | Bisa meminjam atas nama orang lain | Ambil dari token di backend |
| Hanya menyembunyikan tombol admin | Endpoint tetap bisa ditembak lewat Postman | Middleware `role:admin` |
| `key={index}` di daftar | Baris salah saat data dihapus | `key={item.id}` |
| Fetch di `useEffect` tanpa cleanup | Data ganda / respon lama menimpa yang baru | `AbortController` + `return () => controller.abort()` |
| Tombol simpan tidak di-disable | Data tersimpan dua kali | Pakai state `submitting` |
| Menyimpan password/rahasia di payload JWT | Data bocor (payload bisa dibaca siapa saja) | Isi payload hanya id & role |
| Membandingkan signature dengan `==` | Rentan *timing attack* | `hash_equals()` |
| `allowed_origins => ['*']` + kredensial | Tidak aman / ditolak browser | Isi origin frontend secara spesifik |

---

## 6. Urutan kerja saat lomba (saran)

1. **Backend dulu:** migration → model → seeder, lalu `migrate:fresh --seed`.
2. Auth: JwtService → middleware → login/me/logout. Uji dengan curl atau Postman.
3. CRUD sederhana → CRUD dengan relasi/pagination → flow status. Uji setiap endpoint, termasuk kasus gagalnya (401/403/422/409).
4. **Frontend:** `api.js` → services → AuthContext + Login → Router + Layout.
5. Halaman list (useFetch), lalu halaman form (useForm), lalu aksi status.
6. Rapikan tampilan paling akhir.

## 7. Peta belajar: ingin paham X, buka file Y

| Topik | File |
|---|---|
| JWT dari nol | `backend/app/Services/JwtService.php` |
| Middleware auth & role | `backend/app/Http/Middleware/*.php` |
| Daftar endpoint & proteksi | `backend/routes/api.php` |
| Validasi (store & update, unique ignore) | `backend/app/Http/Requests/CategoryRequest.php` |
| Bentuk JSON | `backend/app/Http/Resources/*.php` |
| Flow status + transaksi + lock | `backend/app/Enums/LoanStatus.php`, `LoanController.php` |
| Penanganan error JSON & CORS | `backend/bootstrap/app.php`, `backend/config/cors.php` |
| Semua fetch & error handling | `frontend/src/lib/api.js` |
| GET + abort + loading/error | `frontend/src/hooks/useFetch.js` |
| Form + error 422 | `frontend/src/hooks/useForm.js`, `pages/categories/CategoryFormPage.jsx` |
| Search + filter + pagination | `frontend/src/pages/tools/ToolListPage.jsx` |
| Aksi status + modal | `frontend/src/pages/loans/LoanListPage.jsx`, `RejectLoanModal.jsx` |
| Login, logout, 401 otomatis | `frontend/src/context/AuthContext.jsx` |
| Router tanpa library | `frontend/src/router/Router.jsx`, `App.jsx`, `routes.js` |
