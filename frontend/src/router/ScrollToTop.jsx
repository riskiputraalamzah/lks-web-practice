/**
 * Gulir ke atas setiap kali pindah halaman.
 *
 * Karena SPA tidak memuat ulang halaman, posisi scroll ikut terbawa. Komponen
 * <ScrollRestoration/> bawaan React Router hanya ada di "data mode", sedangkan
 * project ini memakai declarative mode, jadi kita buat sendiri.
 */
import { useEffect } from 'react'
import { useLocation, useNavigationType } from 'react-router'

export function ScrollToTop() {
  const { pathname } = useLocation()
  // 'PUSH' / 'REPLACE' = klik link atau navigate().
  // 'POP' = tombol Back/Forward -> biarkan browser yang mengatur scroll.
  const navigationType = useNavigationType()

  useEffect(() => {
    if (navigationType !== 'POP') window.scrollTo(0, 0)
  }, [pathname, navigationType])

  return null // tidak menampilkan apa pun
}
