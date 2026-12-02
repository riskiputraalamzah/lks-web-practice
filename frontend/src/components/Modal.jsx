import { useEffect } from 'react'

/**
 * Modal (dialog) sederhana tanpa library.
 * Tutup dengan tombol Esc, klik area gelap, atau tombol Batal.
 */
export function Modal({ title, onClose, children }) {
  useEffect(() => {
    const onKeyDown = (e) => e.key === 'Escape' && onClose()
    document.addEventListener('keydown', onKeyDown)
    return () => document.removeEventListener('keydown', onKeyDown)
  }, [onClose])

  return (
    <div className="modal-backdrop" onClick={onClose}>
      {/* stopPropagation: klik di dalam kotak modal tidak menutup modal */}
      <div className="modal" role="dialog" aria-modal="true" onClick={(e) => e.stopPropagation()}>
        <h2 className="modal-title">{title}</h2>
        {children}
      </div>
    </div>
  )
}
