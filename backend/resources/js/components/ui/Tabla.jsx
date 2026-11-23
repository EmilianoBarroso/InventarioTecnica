import { cn } from '@/lib/utils'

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
        'px-5 py-3 text-[11px] font-black tracking-[0.06em] whitespace-nowrap text-muted uppercase',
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
    <td className={cn('px-5 py-3.5 align-middle', className)} {...props}>
      {children}
    </td>
  )
}

export function Fila({ children, className, ...props }) {
  return (
    <tr className={cn('border-t border-line-soft transition-colors hover:bg-hover/50', className)} {...props}>
      {children}
    </tr>
  )
}

/** Nombre destacado con un dato chico debajo (como «Guantes de látex · N.º 1048»). */
export function Principal({ titulo, detalle, className }) {
  return (
    <div className={cn('min-w-0', className)}>
      <div className="font-semibold text-title">{titulo}</div>
      {detalle && <div className="mt-0.5 text-xs text-muted">{detalle}</div>}
    </div>
  )
}
