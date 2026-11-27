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

export function Fila({ children, className, ...props }) {
  return (
    <tr className={cn('border-t border-line-soft transition-colors hover:bg-hover/50', className)} {...props}>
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
