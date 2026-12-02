/**
 * ============================================================================
 *  useFetch — custom hook untuk MENGAMBIL data (READ) dari backend
 * ============================================================================
 *
 * Mengurus 3 state yang selalu ada saat fetch data:
 *   loading -> tampilkan "Memuat..."
 *   error   -> tampilkan pesan error
 *   data    -> tampilkan datanya
 * plus fungsi reload() untuk mengambil ulang (misal setelah hapus data).
 *
 * Contoh:
 *   const { data, loading, error, reload } = useFetch(
 *     (signal) => toolService.list({ q: search, page }, signal),
 *     [search, page],   // ambil ulang setiap search / page berubah
 *   )
 *
 * Kenapa pakai AbortController?
 *   Jika user mengetik cepat di kolom cari, akan ada banyak request.
 *   Respon yang datang TERLAMBAT bisa menimpa hasil terbaru (race condition).
 *   Dengan abort, request lama dibatalkan setiap kali deps berubah atau
 *   komponen ditutup, sehingga hanya respon terakhir yang dipakai.
 */
import { useCallback, useEffect, useState } from 'react'

export function useFetch(fetcher, deps = []) {
  const [data, setData] = useState(null)
  const [error, setError] = useState(null)
  const [loading, setLoading] = useState(true)
  const [reloadKey, setReloadKey] = useState(0)

  useEffect(() => {
    const controller = new AbortController()
    setLoading(true)
    setError(null)

    fetcher(controller.signal)
      .then((result) => {
        setData(result)
        setLoading(false)
      })
      .catch((err) => {
        if (err.name === 'AbortError') return // dibatalkan sengaja, abaikan
        setError(err)
        setLoading(false)
      })

    // Cleanup dijalankan sebelum effect berikutnya / saat unmount.
    return () => controller.abort()
    // `fetcher` sengaja tidak dimasukkan ke deps karena fungsi itu dibuat
    // ulang setiap render. Yang menentukan kapan fetch ulang adalah `deps`.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [...deps, reloadKey])

  const reload = useCallback(() => setReloadKey((k) => k + 1), [])

  return { data, error, loading, reload }
}
