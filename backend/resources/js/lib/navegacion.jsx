import { Link as EnlaceInertia, router, usePage } from '@inertiajs/react'

/**
 * Navegación entre pantallas: las páginas se piden a Laravel con Inertia, sin recargar el navegador.
 * Estas tres piezas tienen la forma que ya usaban las pantallas (`to`, `navigate(...)`, `useLocation()`).
 */

export function Link({ to, ...props }) {
  return <EnlaceInertia href={to} {...props} />
}

export function useNavigate() {
  return (a, { replace = false } = {}) => router.visit(a, { replace })
}

/** Ruta y consulta de la dirección actual: { pathname: '/pc/12', search: '?estado=baja' }. */
export function useLocation() {
  const { url } = usePage()
  const corte = url.indexOf('?')
  return corte === -1 ? { pathname: url, search: '' } : { pathname: url.slice(0, corte), search: url.slice(corte) }
}
