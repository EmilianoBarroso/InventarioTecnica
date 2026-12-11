import { useEffect, useRef, useState } from 'react'
import { createPortal } from 'react-dom'
import { useNavigate } from '@/lib/navegacion'
import { cn } from '@/lib/utils'
import Icon from './Icon'

const ANCHO = 256
const ALTO_ITEM = 40

/** Los ítems que se ven: sin los `oculto` ni los separadores que quedan al principio, al final o repetidos. */
function sinOcultos(items) {
  const visibles = []
  for (const item of items) {
    if (!item || (item !== 'separador' && item.oculto)) continue
    if (item === 'separador' && (!visibles.length || visibles.at(-1) === 'separador')) continue
    visibles.push(item)
  }
  if (visibles.at(-1) === 'separador') visibles.pop()
  return visibles
}

/**
 * Menú desplegable (acciones de una fila, «Acciones», usuario).
 * Se dibuja en un portal para que no lo recorte el scroll de las tablas.
 *
 * `items`: [{ etiqueta, icono, onClick?, a?, peligro?, oculto?, deshabilitado? } | 'separador']
 * `children`: función que recibe las props del botón que lo abre.
 */
export default function Menu({ items, children, encabezado }) {
  const [pos, setPos] = useState(null)
  const boton = useRef(null)
  const menu = useRef(null)
  const navigate = useNavigate()
  const abierto = pos !== null

  const visibles = sinOcultos(items)
  const cerrar = (devolverFoco = false) => {
    setPos(null)
    if (devolverFoco) boton.current?.focus()
  }

  const abrir = () => {
    const r = boton.current.getBoundingClientRect()
    const alto = visibles.length * ALTO_ITEM + 16 + (encabezado ? 56 : 0)
    const haciaArriba = r.bottom + alto + 8 > window.innerHeight && r.top > alto + 8
    const top = haciaArriba ? r.top - alto - 6 : r.bottom + 6
    setPos({
      // Si no entra ni arriba ni abajo, se corre para que no quede fuera de la ventana.
      top: Math.max(8, Math.min(top, window.innerHeight - alto - 8)),
      left: Math.max(8, Math.min(r.right - ANCHO, window.innerWidth - ANCHO - 8)),
    })
  }

  useEffect(() => {
    if (!abierto) return
    const fuera = (e) => {
      if (menu.current?.contains(e.target) || boton.current?.contains(e.target)) return
      setPos(null)
    }
    const cerrarSinFoco = () => setPos(null)
    document.addEventListener('pointerdown', fuera)
    window.addEventListener('resize', cerrarSinFoco)
    window.addEventListener('scroll', cerrarSinFoco, true)
    menu.current?.querySelector('[role="menuitem"]:not([disabled])')?.focus({ preventScroll: true })
    return () => {
      document.removeEventListener('pointerdown', fuera)
      window.removeEventListener('resize', cerrarSinFoco)
      window.removeEventListener('scroll', cerrarSinFoco, true)
    }
  }, [abierto])

  const teclas = (e) => {
    const opciones = [...menu.current.querySelectorAll('[role="menuitem"]:not([disabled])')]
    const i = opciones.indexOf(document.activeElement)
    if (e.key === 'Escape') {
      e.preventDefault()
      cerrar(true)
    } else if (e.key === 'ArrowDown') {
      e.preventDefault()
      opciones[(i + 1) % opciones.length]?.focus()
    } else if (e.key === 'ArrowUp') {
      e.preventDefault()
      opciones[(i - 1 + opciones.length) % opciones.length]?.focus()
    } else if (e.key === 'Tab') {
      cerrar()
    }
  }

  const elegir = (item) => {
    cerrar(true)
    if (item.a) navigate(item.a)
    item.onClick?.()
  }

  return (
    <>
      {children({
        ref: boton,
        onClick: () => (abierto ? cerrar() : abrir()),
        'aria-haspopup': 'menu',
        'aria-expanded': abierto,
      })}
      {abierto &&
        createPortal(
          <div
            ref={menu}
            role="menu"
            onKeyDown={teclas}
            style={{ top: pos.top, left: pos.left, width: ANCHO }}
            className="fixed z-50 animate-[aparecer_.12s_ease-out] rounded-xl border border-line-soft bg-card p-1.5 text-ink shadow-[0_12px_32px_rgba(0,40,74,0.16)] dark:shadow-[0_12px_32px_rgba(0,0,0,0.55)]"
          >
            {encabezado && <div className="border-b border-line-soft px-3 pt-1.5 pb-2.5 mb-1">{encabezado}</div>}
            {visibles.map((item, i) =>
              item === 'separador' ? (
                <div key={`sep-${i}`} role="separator" className="my-1 h-px bg-line-soft" />
              ) : (
                <button
                  key={item.etiqueta}
                  type="button"
                  role="menuitem"
                  disabled={item.deshabilitado}
                  onClick={() => elegir(item)}
                  className={cn(
                    'flex h-10 w-full items-center gap-2.5 rounded-lg px-3 text-left text-sm transition-colors disabled:opacity-45',
                    item.peligro
                      ? 'text-peligro hover:bg-peligro-soft focus-visible:bg-peligro-soft dark:text-[#f8a59d] dark:hover:bg-peligro/15'
                      : 'hover:bg-hover focus-visible:bg-hover',
                  )}
                >
                  {item.icono && <Icon name={item.icono} size={18} />}
                  {item.etiqueta}
                </button>
              ),
            )}
          </div>,
          document.body,
        )}
    </>
  )
}

/** Botón «⋮» de las filas (esquinas de 12 px, con borde). No se dibuja si no queda ninguna opción. */
export function MenuFila({ items, etiqueta = 'Más acciones' }) {
  if (!sinOcultos(items).length) return null
  return (
    <Menu items={items}>
      {(props) => (
        <button
          type="button"
          aria-label={etiqueta}
          title={etiqueta}
          className="grid size-8 place-items-center rounded-xl border border-line-soft text-ink transition-colors hover:bg-hover"
          {...props}
        >
          <Icon name="more_vert" size={18} />
        </button>
      )}
    </Menu>
  )
}
