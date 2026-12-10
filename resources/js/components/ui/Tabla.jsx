import { useNavigate } from '@/lib/navegacion'
import { cn } from '@/lib/utils'

// Lo que tiene su propia acción dentro de la fila: el clic ahí no abre el destino de la fila.
const INTERACTIVO = 'a, button, input, select, textarea, label, [role="menuitem"]'

export function Tabla({ children, className, etiqueta }) {
  return (
    // `relative`: los textos ocultos (sr-only) de adentro se posicionan dentro de este contenedor y no ensanchan la página.
    <div className={cn('relative overflow-x-auto', className)}>
      <table className="w-full border-collapse text-left text-sm" aria-label={etiqueta}>
        {children}
      </table>
    </div>
  )
}

export function Th({ children, className, ...props }) {
  return (
    <th
      scope="col"
      className={cn(
        'px-2.5 py-3 text-[11px] xl:px-4 font-black tracking-[0.06em] whitespace-nowrap text-muted uppercase max-xl:whitespace-normal',
        className,
      )}
      {...props}
    >
      {children}
    </th>
  )
}

export function Td({ children, className, ...props }) {
  return (
    <td className={cn('px-2.5 py-3.5 align-middle xl:px-4', className)} {...props}>
      {children}
    </td>
  )
}

/**
 * Fila de tabla. Con `a` (el destino, como en los ítems de `MenuFila`), un clic en cualquier parte de la fila lo abre;
 * con Ctrl, Cmd, Shift o el botón del medio, en una pestaña nueva. No abre nada si el clic fue sobre un enlace, botón
 * o campo de la fila, si viene de un portal (el menú «⋮», una ventana) o si se está seleccionando texto.
 */
export function Fila({ children, className, a, ...props }) {
  const navegar = useNavigate()

  const abrir = (ev) => {
    if (!ev.currentTarget.contains(ev.target) || ev.target.closest(INTERACTIVO)) return
    if (window.getSelection()?.toString()) return
    if (ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.button === 1) window.open(a, '_blank')
    else navegar(a)
  }

  const conDestino = a
    ? {
        onClick: abrir,
        // El botón del medio: igual que en un enlace, abre en una pestaña nueva. Al apretarlo, Chrome en Windows
        // empieza a desplazar la página y no avisa el clic: por eso se cancela ese desplazamiento (salvo en enlaces y botones).
        onMouseDown: (ev) => ev.button === 1 && !ev.target.closest(INTERACTIVO) && ev.preventDefault(),
        onAuxClick: (ev) => ev.button === 1 && abrir(ev),
      }
    : {}

  return (
    <tr
      className={cn('border-t border-line-soft transition-colors hover:bg-hover/50', a && 'cursor-pointer', className)}
      {...conDestino}
      {...props}
    >
      {children}
    </tr>
  )
}

/** Nombre destacado con un dato chico debajo (como «Guantes de látex · N.º 1048»). */
export function Principal({ titulo, detalle, className, truncar = false }) {
  return (
    <div className={cn('min-w-0', className)}>
      <div className={cn('font-semibold text-title', truncar && 'truncate')}>{titulo}</div>
      {detalle && <div className={cn('mt-0.5 text-xs text-muted', truncar && 'truncate')}>{detalle}</div>}
    </div>
  )
}
