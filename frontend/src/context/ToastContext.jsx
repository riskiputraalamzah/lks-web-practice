/**
 * Toast = notifikasi kecil di pojok layar ("Data berhasil disimpan").
 * Dibuat global supaya pesan tetap tampil walau halaman berpindah
 * (contoh: simpan di form -> pindah ke halaman daftar -> toast muncul).
 *
 * Pemakaian:
 *   const toast = useToast()
 *   toast.success('Kategori berhasil ditambahkan.')
 *   toast.error('Gagal menghapus data.')
 */
import { createContext, useCallback, useContext, useMemo, useRef, useState } from 'react'

const ToastContext = createContext(null)

export function ToastProvider({ children }) {
  const [toasts, setToasts] = useState([])
  const nextId = useRef(1) // useRef: nilai bertahan antar render, tapi tidak memicu render

  const dismiss = useCallback((id) => {
    setToasts((list) => list.filter((t) => t.id !== id))
  }, [])

  const show = useCallback(
    (message, type = 'success') => {
      const id = nextId.current++
      // Pakai bentuk fungsi setState((prev) => ...) karena state baru
      // bergantung pada state sebelumnya.
      setToasts((list) => [...list, { id, message, type }])
      setTimeout(() => dismiss(id), 4000)
    },
    [dismiss],
  )

  const value = useMemo(
    () => ({
      success: (msg) => show(msg, 'success'),
      error: (msg) => show(msg, 'error'),
    }),
    [show],
  )

  return (
    <ToastContext value={value}>
      {children}
      <div className="toast-container" role="status" aria-live="polite">
        {toasts.map((t) => (
          <div key={t.id} className={`toast toast-${t.type}`} onClick={() => dismiss(t.id)}>
            {t.message}
          </div>
        ))}
      </div>
    </ToastContext>
  )
}

export function useToast() {
  const ctx = useContext(ToastContext)
  if (!ctx) throw new Error('useToast() harus dipakai di dalam <ToastProvider>')
  return ctx
}
