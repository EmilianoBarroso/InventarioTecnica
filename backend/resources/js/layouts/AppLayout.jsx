import { useEffect, useState } from 'react'
import { useLocation } from '@/lib/navegacion'
import { PaginaContext } from '@/context/contextos'
import { useMediaQuery } from '@/hooks/useMediaQuery'
import Encabezado from './Encabezado'
import MenuLateral from './MenuLateral'

/** Pantallas con sesión: menú lateral azul, encabezado blanco y contenido en tarjetas. */
export default function AppLayout({ children }) {
  const [pagina, setPagina] = useState({ titulo: '' })
  const [menuAbierto, setMenuAbierto] = useState(false)
  const esEscritorio = useMediaQuery('(min-width: 1024px)')
  const { pathname } = useLocation()

  // Al navegar se cierra el cajón del menú (en celular).
  const [rutaAnterior, setRutaAnterior] = useState(pathname)
  if (rutaAnterior !== pathname) {
    setRutaAnterior(pathname)
    setMenuAbierto(false)
  }

  useEffect(() => {
    if (!menuAbierto) return
    const alPresionar = (e) => e.key === 'Escape' && setMenuAbierto(false)
    document.addEventListener('keydown', alPresionar)
    return () => document.removeEventListener('keydown', alPresionar)
  }, [menuAbierto])

  return (
    <PaginaContext.Provider value={setPagina}>
      <a
        href="#contenido"
        className="sr-only z-[70] rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3"
      >
        Saltar al contenido
      </a>
      <MenuLateral abierto={esEscritorio || menuAbierto} esEscritorio={esEscritorio} onCerrar={() => setMenuAbierto(false)} />
      <div className="flex min-h-dvh flex-col lg:pl-[248px]">
        <Encabezado pagina={pagina} esEscritorio={esEscritorio} onAbrirMenu={() => setMenuAbierto(true)} />
        <main id="contenido" tabIndex={-1} className="flex-1 p-4 outline-none sm:p-6 lg:p-8">
          {children}
        </main>
      </div>
    </PaginaContext.Provider>
  )
}
