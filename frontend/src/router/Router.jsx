/**
 * ============================================================================
 *  Router MANUAL (pengganti react-router) — memakai History API bawaan browser
 * ============================================================================
 *
 * Konsep dasar SPA (Single Page Application):
 *   - Saat pindah halaman, browser TIDAK memuat ulang halaman.
 *   - Kita hanya mengubah URL dengan  history.pushState()
 *     lalu React menggambar ulang komponen sesuai URL baru.
 *   - Tombol Back/Forward browser memicu event "popstate", yang kita dengar
 *     untuk memperbarui state lokasi.
 *
 * Yang disediakan file ini:
 *   <RouterProvider>  : menyimpan lokasi saat ini (pathname + search)
 *   useRouter()       : { pathname, search, query, navigate }
 *   matchPath()       : mencocokkan '/tools/:id/edit' dengan '/tools/5/edit'
 *   <Link to="...">   : pengganti <a>, tanpa reload halaman
 *   <Navigate to=""/> : redirect saat dirender
 */
import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'

const RouterContext = createContext(null)

function readLocation() {
  return { pathname: window.location.pathname, search: window.location.search }
}

export function RouterProvider({ children }) {
  const [location, setLocation] = useState(readLocation)

  // Dengarkan tombol Back / Forward browser.
  useEffect(() => {
    const onPopState = () => setLocation(readLocation())
    window.addEventListener('popstate', onPopState)
    // Cleanup: lepas listener saat komponen dibongkar (hindari memory leak).
    return () => window.removeEventListener('popstate', onPopState)
  }, [])

  /**
   * Pindah halaman.
   *   navigate('/tools')
   *   navigate('/loans/new?tool_id=3')
   *   navigate('/login', { replace: true })  // tidak menambah riwayat Back
   */
  const navigate = useCallback((to, { replace = false } = {}) => {
    if (replace) window.history.replaceState(null, '', to)
    else window.history.pushState(null, '', to)

    setLocation(readLocation())
    window.scrollTo(0, 0)
  }, [])

  // useMemo: objek value hanya dibuat ulang jika lokasi berubah,
  // supaya komponen yang memakai context tidak render ulang tanpa perlu.
  const value = useMemo(
    () => ({
      ...location,
      query: new URLSearchParams(location.search),
      navigate,
    }),
    [location, navigate],
  )

  // React 19: context bisa langsung dipakai sebagai provider (<Context value>).
  // Di React 18 ke bawah tulisannya <RouterContext.Provider value={value}>.
  return <RouterContext value={value}>{children}</RouterContext>
}

export function useRouter() {
  const ctx = useContext(RouterContext)
  if (!ctx) throw new Error('useRouter() harus dipakai di dalam <RouterProvider>')
  return ctx
}

/**
 * Cocokkan pola route dengan pathname.
 *   matchPath('/tools/:id/edit', '/tools/5/edit') -> { id: '5' }
 *   matchPath('/tools/:id/edit', '/tools')        -> null (tidak cocok)
 */
export function matchPath(pattern, pathname) {
  const clean = (p) => p.replace(/\/+$/, '') || '/' // buang "/" di akhir
  const patternParts = clean(pattern).split('/')
  const pathParts = clean(pathname).split('/')

  if (patternParts.length !== pathParts.length) return null

  const params = {}
  for (let i = 0; i < patternParts.length; i++) {
    const expected = patternParts[i]
    const actual = pathParts[i]

    if (expected.startsWith(':')) {
      params[expected.slice(1)] = decodeURIComponent(actual)
    } else if (expected !== actual) {
      return null
    }
  }
  return params
}

/**
 * Pengganti <a href>. Klik biasa -> pindah halaman tanpa reload.
 * Ctrl/Cmd+klik atau klik tengah -> dibiarkan (buka tab baru seperti biasa).
 */
export function Link({ to, children, onClick, ...props }) {
  const { navigate } = useRouter()

  function handleClick(event) {
    onClick?.(event)
    const isModifiedClick = event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0
    if (event.defaultPrevented || isModifiedClick || props.target === '_blank') return

    event.preventDefault() // cegah browser me-reload halaman
    navigate(to)
  }

  return (
    <a href={to} onClick={handleClick} {...props}>
      {children}
    </a>
  )
}

/** Redirect deklaratif, contoh: if (!user) return <Navigate to="/login" replace /> */
export function Navigate({ to, replace = false }) {
  const { navigate } = useRouter()

  useEffect(() => {
    navigate(to, { replace })
  }, [navigate, to, replace])

  return null
}
