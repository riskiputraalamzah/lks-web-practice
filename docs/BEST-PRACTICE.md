# Best Practice Komunikasi React ↔ Laravel

> Dokumen ini untuk branch **`sanctum-react-router`** (Laravel Sanctum + React Router).
> Perbandingan dengan versi tanpa package ada di [bagian 8](#8-perbedaan-dengan-branch-master).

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
      │  HTTP + JSON   (Authorization: Bearer <token>)
┌─────▼──────────────────── BACKEND (Laravel) ──────────────────────┐
│  routes/api.php              -> URL + method -> controller         │
│  Middleware 'auth:sanctum'   -> token valid?           (gagal 401) │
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

1. `routes/api.php` mencocokkan URL dengan `ToolController@update`, dalam grup `auth:sanctum` + `role:admin`.
2. `auth:sanctum` mencocokkan Bearer token dengan tabel `personal_access_tokens`. Kalau valid, `$request->user()` terisi.
3. `EnsureRole` memeriksa `role === 'admin'`.
4. *Route Model Binding* mengubah `{tool}` menjadi objek `Tool`. Kalau tidak ada, hasilnya otomatis 404.
   - Urutan 2–3 sengaja dibuat **sebelum** binding (lihat `prependToPriorityList` di `bootstrap/app.php`). `auth` sudah lebih dulu dari binding secara bawaan, jadi yang ditambahkan hanya `EnsureRole`. Dengan begitu, orang tanpa token tidak bisa menebak id mana yang ada.
5. `ToolRequest` memvalidasi input. Kalau gagal, hasilnya otomatis 422.
6. Controller menjalankan `$tool->update($request->validated())`.
7. `ToolResource` membentuk JSON jawaban.

### 3.2 Laravel Sanctum: personal access token

Sanctum punya dua mode. Project ini memakai **API token**:

| | SPA cookie | **API token (dipakai)** |
|---|---|---|
| Bukti login | Cookie session | Header `Authorization: Bearer ...` |
| Butuh `statefulApi()` | Ya | **Tidak** |
| Butuh cookie CSRF | Ya | **Tidak** |
| CORS `supports_credentials` | `true` | **`false`** |
| Frontend beda domain | Harus satu domain utama | **Bebas** |

Mode token dipilih supaya kontrak API sama dengan versi JWT (`lib/api.js` tidak berubah) dan pengaturannya sedikit. Mode cookie lebih aman dari pencurian token lewat XSS, karena cookie `httpOnly` tidak bisa dibaca JavaScript, tetapi pengaturannya lebih rumit.

**Cara kerja:**

```
LOGIN    $user->createToken('frontend')->plainTextToken
         1. buat teks acak             q3VZ8k...
         2. simpan HASH-nya            personal_access_tokens: id=1, token=sha256(q3VZ8k...)
         3. kirim ke frontend          "1|q3VZ8k..."     <- hanya muncul sekali ini

REQUEST  Authorization: Bearer 1|q3VZ8k...
         1. pisahkan di tanda "|"      id = 1, token = q3VZ8k...
         2. cari baris id = 1          pencarian lewat primary key (cepat)
         3. bandingkan hash            hash_equals(kolom token, sha256(q3VZ8k...))
         4. cek masa berlaku           created_at + SANCTUM_EXPIRATION menit
         5. isi $request->user()       lalu catat last_used_at

LOGOUT   $request->user()->currentAccessToken()->delete()   <- baris dihapus, selesai
```

- **Format `id|token`.** Angka di depan hanyalah id baris supaya pencarian cepat, bukan id user. Frontend mengirimnya utuh.
- **Yang disimpan adalah hash SHA-256.** Kalau database bocor, isi kolom `token` tidak bisa dipakai login. SHA-256 biasa (tanpa bcrypt) sudah cukup, karena token berupa teks acak yang panjang, bukan password buatan manusia yang bisa ditebak.
- **Token tidak berisi data.** Berbeda dari JWT, tidak ada role atau id user yang bisa dibaca dari token. Semuanya diambil dari database setiap request.
- **Logout = hapus baris token.** Langsung tidak berlaku, tanpa daftar hitam. Logout semua perangkat: `$user->tokens()->delete()`.
- **Masa berlaku wajib diisi.** Bawaan Sanctum `expiration => null`, artinya token **tidak pernah kedaluwarsa**. Nilai 0 atau kosong juga dianggap begitu, karena itu `config/sanctum.php` memakai `?: 120`.
- **`'guard' => []`.** Bawaannya `['web']`, yaitu Sanctum mengecek session dulu. Dikosongkan supaya hanya Bearer token yang diterima.
- Token kedaluwarsa dibersihkan oleh `sanctum:prune-expired`, dijadwalkan di `routes/console.php`.

**401 harus tetap JSON.** Middleware `auth` bawaan Laravel mengarahkan tamu ke `route('login')` jika request tidak meminta JSON. Di API ini route itu tidak ada, sehingga muncul error 500 *"Route [login] not defined"*. Solusinya dua hal di `bootstrap/app.php`: `redirectGuestsTo(fn () => null)` dan handler `AuthenticationException` yang menjawab 401 JSON berbahasa Indonesia.

**Saat menulis test:** dalam satu test, semua request memakai aplikasi yang sama, sehingga guard mengingat user dari request sebelumnya. `tests/TestCase.php` memanggil `forgetGuards()` sebelum setiap request supaya token selalu diperiksa ulang.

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
- **Satu komponen untuk tambah & edit.** Bedanya hanya ada tidaknya `id` dari `useParams()`. Mode edit mengambil data lama dulu dengan GET, lalu mengisi form.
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

### 4.7 Login & route guard (`AuthContext`, `router/guards.jsx`, `App.jsx`)

- Token disimpan di `localStorage`. Saat halaman di-refresh, status awalnya `loading`, lalu frontend memanggil `GET /auth/me` untuk memastikan token masih valid.
- Guard adalah komponen yang dipasang sebagai *layout route*. Isinya memilih: `<Outlet/>` (lolos), `<Navigate/>` (pindah), atau halaman 403.

| Guard | Kalau tidak lolos |
|---|---|
| `RequireAuth` | `<Navigate to="/login" replace />` |
| `RequireRole roles={['admin']}` | Halaman 403 (URL tidak berubah) |
| `GuestOnly` | `<Navigate to="/" replace />` |

- Status `loading` **wajib** ditangani lebih dulu. Kalau tidak, user yang sudah login terlempar ke `/login` setiap kali refresh.
- Menu dan tombol disembunyikan sesuai role **hanya demi kenyamanan tampilan**. Keamanan sebenarnya ada di middleware backend.

### 4.8 React Router (`main.jsx`, `App.jsx`)

Dipakai dalam **declarative mode**: `BrowserRouter` + `Routes`/`Route`.

```jsx
<Route element={<RequireAuth />}>                          {/* guard  */}
  <Route element={<Layout />}>                             {/* navbar + <Outlet/> */}
    <Route path="/tools" element={<ToolListPage />} />
    <Route element={<RequireRole roles={['admin']} />}>
      <Route path="/tools/:id/edit" element={<ToolFormPage />} />
    </Route>
    <Route path="*" element={<NotFoundPage />} />
  </Route>
</Route>
```

| Kebutuhan | Pakai |
|---|---|
| Pindah halaman lewat klik | `<Link to="/tools">` |
| Menu dengan tanda aktif | `<NavLink to="/" end>` (class `active` otomatis) |
| Pindah halaman dari kode (setelah simpan) | `const navigate = useNavigate()` |
| Redirect saat render | `<Navigate to="/login" replace />` |
| Membaca `:id` | `const { id } = useParams()` (selalu string) |
| Membaca / mengubah `?status=` | `const [searchParams, setSearchParams] = useSearchParams()` |

- **Form harus ter-reset.** `/categories/1/edit` dan `/categories/new` memakai komponen yang sama, sehingga React memakai ulang *state*-nya dan isi form lama terbawa. `Layout.jsx` mengatasinya dengan `<Outlet key={pathname} />`: URL berubah berarti halaman dibuat ulang.
- **Status dan nomor halaman peminjaman sama-sama disimpan di URL** (`?status=pending&page=2`). Jangan dipisah (status di URL, halaman di `useState`): keduanya bisa tidak sejalan, dan karena React Router menunda perubahan URL dengan `startTransition`, ganti tab bisa mengirim dua request.
- **`ScrollToTop`** dibuat sendiri, karena `<ScrollRestoration/>` hanya ada di data mode.

**Kenapa tidak memakai `loader`/`action`?** React Router punya *data mode* yang bisa mengambil data sebelum halaman tampil. Di sini sengaja tidak dipakai, karena:

1. Inti materi ini adalah komunikasi FE ↔ BE. Dengan `useFetch`/`useForm` → service → `lib/api.js`, alur *loading*, *error*, *abort*, dan error 422 terlihat jelas. `loader`/`action` menyembunyikan sebagian besar langkah itu.
2. Pola fetch tidak terikat router. Kode di `lib/`, `services/`, dan `hooks/` sama persis dengan branch `master`, jadi tetap bisa dipakai kalau aturan lomba berubah lagi.
3. `loader`/`action` berjalan di luar komponen, sehingga tidak bisa memakai hook seperti `useAuth()` dan `useToast()`.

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
| `expiration` Sanctum dibiarkan `null` | Token tidak pernah kedaluwarsa | Isi lewat `SANCTUM_EXPIRATION` |
| Mencampur mode SPA cookie & API token | Error CSRF (419) atau 401 yang membingungkan | Pilih satu. Di sini: Bearer, tanpa `statefulApi()` |
| Lupa `redirectGuestsTo(fn () => null)` | 500 *"Route [login] not defined"* tanpa header `Accept` | Lihat `bootstrap/app.php` |
| `<a href="/tools">` untuk link internal | Seluruh halaman dimuat ulang | `<Link to="/tools">` |
| Guard tidak menangani status `loading` | Terlempar ke login setiap refresh | Tampilkan `<Loader/>` dulu |
| Satu komponen form untuk 2 route tanpa `key` | Isi form edit terbawa ke form tambah | `<Outlet key={pathname} />` |
| `allowed_origins => ['*']` + kredensial | Tidak aman / ditolak browser | Isi origin frontend secara spesifik |

---

## 6. Urutan kerja saat lomba (saran)

1. **Backend dulu:** migration → model → seeder, lalu `migrate:fresh --seed`.
2. Auth: `php artisan install:api` → `HasApiTokens` → `config/sanctum.php` → 401 JSON di `bootstrap/app.php` → login/me/logout. Uji dengan curl atau Postman.
3. CRUD sederhana → CRUD dengan relasi/pagination → flow status. Uji setiap endpoint, termasuk kasus gagalnya (401/403/422/409).
4. **Frontend:** `api.js` → services → AuthContext + Login → `npm install react-router@7` → guard + Layout + Routes.
5. Halaman list (useFetch), lalu halaman form (useForm), lalu aksi status.
6. Rapikan tampilan paling akhir.

## 7. Peta belajar: ingin paham X, buka file Y

| Topik | File |
|---|---|
| Sanctum (token, masa berlaku, mode) | `backend/config/sanctum.php`, `AuthController.php` |
| Middleware auth & role | `backend/bootstrap/app.php`, `backend/app/Http/Middleware/EnsureRole.php` |
| Test autentikasi | `backend/tests/Feature/SanctumAuthTest.php`, `backend/tests/TestCase.php` |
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
| React Router & guard | `frontend/src/App.jsx`, `frontend/src/router/guards.jsx`, `components/Layout.jsx` |

---

## 8. Perbedaan dengan branch master

Tabel file apa diganti apa ada di [README](../README.md#perbedaan-dengan-branch-master).
`frontend/src/lib/`, `services/`, dan `hooks/` **sama persis** di kedua branch, karena kontrak API tidak berubah.

### JWT manual vs Sanctum

| | JWT manual (`master`) | Sanctum API token (branch ini) |
|---|---|---|
| Isi token | Data (`sub`, `role`, `exp`) + signature | Teks acak, tanpa data |
| Server menyimpan | Token yang **ditolak** (`revoked_tokens`) | Token yang **berlaku** (`personal_access_tokens`) |
| Kelebihan | Tanpa package; paham kriptografi dasarnya; token bisa diverifikasi tanpa database (berguna kalau ada banyak server) | Sedikit kode & sudah teruji; logout sederhana dan seketika; bisa logout semua perangkat; tidak ada secret yang harus dijaga |
| Kekurangan | Banyak kode keamanan yang harus benar semua; butuh daftar hitam untuk logout; kalau `JWT_SECRET` bocor, semua token bisa dipalsukan | Bergantung pada package; tiap request membaca database **dan** menulis `last_used_at`; tabel membesar sehingga perlu prune; alasan 401 tidak dirinci |

> Di project ini versi JWT pun tetap membaca database di setiap request (cek daftar hitam dan ambil user), jadi keunggulan "tanpa database" tidak benar-benar terpakai.

### Router manual vs React Router

| | Router manual (`master`) | React Router (branch ini) |
|---|---|---|
| Kelebihan | Tanpa package; paham cara kerja SPA (History API); kode kecil dan mudah dibaca seluruhnya | Route bersarang, layout, dan guard rapi; `NavLink`/`useSearchParams` siap pakai; kasus khusus sudah ditangani; dipakai luas di industri |
| Kekurangan | Semua fitur ditulis sendiri; tidak ada route bersarang; urutan route berpengaruh | Ukuran build lebih besar (JS ±250 kB → ±289 kB; gzip ±76 kB → ±90 kB); perlu hafal API-nya; API bisa berubah antar versi mayor |

### Kapan memakai yang mana?

- Package **dilarang** → `master`.
- Package **dibolehkan** → branch ini: lebih cepat ditulis, dan lebih sedikit kode keamanan yang bisa salah.
- **Belajar** → pahami `master` dulu supaya tahu apa yang sebenarnya dikerjakan Sanctum dan React Router.
