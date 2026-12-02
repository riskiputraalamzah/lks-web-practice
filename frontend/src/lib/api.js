/**
 * ============================================================================
 *  api.js — SATU-SATUNYA tempat yang memanggil fetch() ke backend
 * ============================================================================
 *
 * Kenapa semua request lewat satu file?
 *   1. Base URL, header JSON, dan token cukup ditulis SEKALI di sini.
 *   2. Penanganan error seragam: semua error dilempar sebagai ApiError
 *      yang punya .status, .message, dan .errors (error validasi per field).
 *   3. Kalau suatu saat token pindah dari localStorage ke tempat lain,
 *      yang diubah hanya file ini.
 *
 * Komponen React TIDAK memanggil file ini langsung, tetapi lewat "service"
 * (src/services/*.js). Alurnya:
 *
 *   Komponen (UI)  ->  service (nama endpoint)  ->  api.js (fetch)  ->  Laravel
 *
 * Contoh pemakaian:
 *   const res  = await api.get('/tools', { query: { q: 'router', page: 2 } })
 *   const res2 = await api.post('/categories', { name: 'Jaringan' })
 *   await api.delete('/tools/5')               // 204 -> mengembalikan null
 */

// Dibaca dari file .env frontend: VITE_API_URL=http://localhost:8000/api
// (variabel env di Vite WAJIB diawali VITE_ agar bisa dibaca di browser)
const BASE_URL = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api'

const TOKEN_KEY = 'lab_token'

/**
 * Penyimpanan token.
 * Catatan keamanan: localStorage bisa dibaca JavaScript lain di halaman yang
 * sama (risiko XSS). Untuk lomba/materi ini sudah cukup dan paling mudah
 * dipahami. Alternatif yang lebih aman: cookie httpOnly (butuh setting lain).
 */
export const tokenStorage = {
  get: () => localStorage.getItem(TOKEN_KEY),
  set: (token) => localStorage.setItem(TOKEN_KEY, token),
  clear: () => localStorage.removeItem(TOKEN_KEY),
}

/**
 * Error khusus API. Dengan class ini komponen bisa membedakan jenis error:
 *   err.status === 422 -> tampilkan err.errors di bawah tiap input
 *   err.status === 409 -> konflik data (misal stok tidak cukup)
 *   err.status === 0   -> server mati / tidak ada koneksi
 */
export class ApiError extends Error {
  constructor(message, status, errors = {}, data = null) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors // contoh: { name: ['Nama wajib diisi.'] }
    this.data = data
  }
}

// Callback yang dijalankan saat backend menjawab 401 (token kedaluwarsa /
// tidak valid). Didaftarkan oleh AuthContext supaya user otomatis di-logout.
let unauthorizedHandler = null
export function setUnauthorizedHandler(handler) {
  unauthorizedHandler = handler
}

/**
 * Fungsi inti. Semua method (get/post/put/patch/delete) memanggil ini.
 *
 * @param {string} path            contoh: '/tools' atau '/tools/5'
 * @param {object} options
 * @param {string} options.method  GET | POST | PUT | PATCH | DELETE
 * @param {object} [options.body]  data yang dikirim (otomatis JSON.stringify)
 * @param {object} [options.query] query string, contoh { page: 2, q: 'abc' }
 * @param {AbortSignal} [options.signal] untuk membatalkan request (lihat useFetch)
 */
async function request(path, { method = 'GET', body, query, signal } = {}) {
  // 1) Susun URL + query string. Nilai kosong ('' / null / undefined) dibuang
  //    supaya tidak muncul "?q=&category_id=" yang tidak perlu.
  const url = new URL(BASE_URL + path, window.location.origin)
  Object.entries(query ?? {}).forEach(([key, value]) => {
    if (value !== '' && value !== null && value !== undefined) {
      url.searchParams.set(key, value)
    }
  })

  // 2) Header.
  //    Accept: application/json  -> WAJIB. Tanpa ini, saat error Laravel bisa
  //                                 mengirim redirect/HTML, bukan JSON.
  //    Content-Type              -> hanya jika ada body.
  //    Authorization             -> "Bearer <token>" jika sudah login.
  const headers = { Accept: 'application/json' }
  if (body !== undefined) headers['Content-Type'] = 'application/json'

  const token = tokenStorage.get()
  if (token) headers.Authorization = `Bearer ${token}`

  // 3) Kirim request.
  let response
  try {
    response = await fetch(url, {
      method,
      headers,
      body: body !== undefined ? JSON.stringify(body) : undefined,
      signal,
    })
  } catch (err) {
    // Request dibatalkan sengaja (komponen unmount) -> teruskan apa adanya.
    if (err.name === 'AbortError') throw err
    // fetch() hanya gagal di sini kalau JARINGAN bermasalah (server mati,
    // CORS ditolak, URL salah). Error HTTP 4xx/5xx TIDAK masuk ke catch ini!
    throw new ApiError('Tidak dapat terhubung ke server. Pastikan backend sudah berjalan.', 0)
  }

  // 4) 204 No Content (contoh: sukses DELETE) -> tidak ada body untuk dibaca.
  if (response.status === 204) return null

  // 5) Baca body JSON. Dibungkus try karena body bisa saja bukan JSON
  //    (misal halaman error HTML dari server).
  let data = null
  const contentType = response.headers.get('Content-Type') ?? ''
  if (contentType.includes('application/json')) {
    try {
      data = await response.json()
    } catch {
      data = null
    }
  }

  // 6) PENTING: fetch() TIDAK otomatis melempar error untuk status 4xx/5xx.
  //    Kita harus cek response.ok (true jika status 200-299) secara manual.
  if (!response.ok) {
    // 401 saat SUDAH punya token = token kedaluwarsa / sudah logout.
    // (401 saat login, yaitu password salah, tidak memicu logout otomatis)
    if (response.status === 401 && token && unauthorizedHandler) {
      unauthorizedHandler()
    }

    throw new ApiError(
      data?.message ?? `Terjadi kesalahan pada server (HTTP ${response.status}).`,
      response.status,
      data?.errors ?? {},
      data,
    )
  }

  return data
}

// Helper agar pemanggilan lebih ringkas dan mudah dibaca.
export const api = {
  get: (path, options) => request(path, { ...options, method: 'GET' }),
  post: (path, body, options) => request(path, { ...options, method: 'POST', body }),
  put: (path, body, options) => request(path, { ...options, method: 'PUT', body }),
  patch: (path, body, options) => request(path, { ...options, method: 'PATCH', body }),
  delete: (path, options) => request(path, { ...options, method: 'DELETE' }),
}
