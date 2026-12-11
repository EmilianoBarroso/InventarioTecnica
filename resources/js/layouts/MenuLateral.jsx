import { usePage } from '@inertiajs/react'
import { useEffect, useRef, useState } from 'react'
import { Link, useLocation } from '@/lib/navegacion'
import Logo from '@/components/Logo'
import { IconButton } from '@/components/ui/Button'
import Icon from '@/components/ui/Icon'
import { Confirmar } from '@/components/ui/Modal'
import { APP } from '@/config'
import { useAuth, useToast } from '@/hooks/contexto'
import { cn } from '@/lib/utils'
import { enviar } from '@/services/http'

const SECCIONES = [
  {
    titulo: 'Inventario',
    items: [
      { a: '/', etiqueta: 'Tablero', icono: 'monitoring', exacto: true },
      { a: '/pc', etiqueta: 'PC y Servidores', icono: 'computer' },
      { a: '/impresoras', etiqueta: 'Impresoras y tóner', icono: 'print', tambien: ['/toner'] },
      { a: '/equipos-de-red', etiqueta: 'Equipos de red', icono: 'lan' },
      { a: '/telefonos', etiqueta: 'Teléfonos', icono: 'call' },
      { a: '/deposito', etiqueta: 'Depósito', icono: 'warehouse' },
    ],
  },
  {
    titulo: 'Administración',
    soloAdministrador: true,
    items: [{ a: '/tecnicos', etiqueta: 'Técnicos', icono: 'group' }],
  },
]

function Item({ a, etiqueta, icono, exacto, tambien = [] }) {
  const { pathname } = useLocation()
  // Activo en toda su sección (por ejemplo, «PC» también en /pc/12 y /pc/mantenimientos); `tambien`: otras rutas
  // que son parte de la misma sección (el tóner está dentro de «Impresoras y tóner»).
  const enRuta = (ruta) => pathname === ruta || pathname.startsWith(`${ruta}/`)
  const activo = exacto ? pathname === a : [a, ...tambien].some(enRuta)
  return (
    <Link
      to={a}
      aria-current={activo ? 'page' : undefined}
      className={cn(
        'relative flex h-10 items-center gap-3 rounded-xl px-3 text-sm transition-colors',
        activo ? 'bg-primary-light font-semibold text-white' : 'text-white/75 hover:bg-white/5 hover:text-white',
      )}
    >
      <Icon name={icono} relleno={activo} size={20} />
      <span className="truncate">{etiqueta}</span>
      {activo && <span aria-hidden="true" className="absolute right-3 h-4 w-[3px] rounded-full bg-secondary" />}
    </Link>
  )
}

/** Menú lateral azul. En pantallas chicas es un cajón que se abre con ☰. */
export default function MenuLateral({ abierto, esEscritorio, onCerrar }) {
  const [confirmarReinicio, setConfirmarReinicio] = useState(false)
  const [reiniciando, setReiniciando] = useState(false)
  const { usuario } = useAuth()
  const { datosDeEjemplo } = usePage().props
  const toast = useToast()
  const cajon = useRef(null)

  // En celular, al abrir el cajón el foco pasa a él (para el teclado y el lector de pantalla).
  useEffect(() => {
    if (!esEscritorio && abierto) cajon.current?.querySelector('button')?.focus()
  }, [esEscritorio, abierto])

  const restablecer = () => {
    setReiniciando(true)
    enviar('post', '/restablecer')
      .then(() => setConfirmarReinicio(false))
      .catch((error) => toast.error(error.message))
      .finally(() => setReiniciando(false))
  }
  const secciones = SECCIONES.filter((s) => !s.soloAdministrador || usuario.administrador)

  return (
    <>
      {!esEscritorio && abierto && (
        <div aria-hidden="true" onClick={onCerrar} className="fixed inset-0 z-40 bg-primary-dark/50 lg:hidden" />
      )}
      <aside
        ref={cajon}
        id="menu-lateral"
        aria-label="Menú principal"
        inert={!esEscritorio && !abierto}
        className={cn(
          'sobre-azul fixed inset-y-0 left-0 z-50 flex w-[248px] flex-col bg-primary text-white transition-transform duration-200 lg:translate-x-0',
          abierto ? 'translate-x-0 shadow-2xl' : '-translate-x-full',
        )}
      >
        <div className="flex h-[88px] shrink-0 items-center justify-between border-b border-white/10 pr-3 pl-6">
          <Logo variante="blanco" className="w-[150px]" />
          {!esEscritorio && (
            <IconButton icono="close" etiqueta="Cerrar menú" onClick={onCerrar} className="text-white hover:bg-white/10" />
          )}
        </div>

        <nav className="flex-1 overflow-y-auto px-3 py-5">
          {secciones.map((seccion, i) => (
            <div key={seccion.titulo} className={cn(i > 0 && 'mt-5 border-t border-white/10 pt-5')}>
              <p className="mb-2 px-3 text-[11px] font-semibold tracking-[0.16em] text-white/60 uppercase">
                {seccion.titulo}
              </p>
              <ul className="flex flex-col gap-1">
                {seccion.items.map((item) => (
                  <li key={item.a}>
                    <Item {...item} />
                  </li>
                ))}
              </ul>
            </div>
          ))}

          {APP.catalogoUrl && (
            <div className="mt-5 border-t border-white/10 pt-5">
              <p className="mb-2 px-3 text-[11px] font-semibold tracking-[0.16em] text-white/60 uppercase">Catálogo</p>
              <a
                href={APP.catalogoUrl}
                className="flex h-10 items-center gap-3 rounded-xl px-3 text-sm text-white/75 transition-colors hover:bg-white/5 hover:text-white"
              >
                <Icon name="arrow_back" size={20} />
                Volver al catálogo
              </a>
            </div>
          )}
        </nav>

        <div className="shrink-0 border-t border-white/10 px-6 py-4">
          <p className="text-[11px] tracking-[0.18em] text-white/70 uppercase">{APP.nombre}</p>
          <p className="text-xs text-white/50">{APP.descripcion}</p>
          {datosDeEjemplo && usuario.puedeEditar && (
            <button
              type="button"
              onClick={() => setConfirmarReinicio(true)}
              className="mt-3 -ml-1 inline-flex items-center gap-1.5 rounded-md px-1 py-0.5 text-left text-xs text-white/55 transition-colors hover:text-white"
            >
              <Icon name="restart_alt" size={16} />
              Restablecer datos de ejemplo
            </button>
          )}
        </div>
      </aside>

      <Confirmar
        abierto={confirmarReinicio}
        onCerrar={() => !reiniciando && setConfirmarReinicio(false)}
        onConfirmar={restablecer}
        cargando={reiniciando}
        titulo="Restablecer los datos de ejemplo"
        textoConfirmar="Restablecer"
        icono="restart_alt"
      >
        Se borra lo que cargaste o modificaste y vuelven los datos de ejemplo. Tu sesión se mantiene.
      </Confirmar>
    </>
  )
}
