import { cn } from '@/lib/utils'
import Icon from './Icon'

export function Card({ as: Componente = 'section', className, children, ...props }) {
  return (
    <Componente
      className={cn(
        'rounded-2xl border border-line-soft bg-card shadow-[0_1px_3px_rgba(0,40,74,0.06)] dark:shadow-none',
        className,
      )}
      {...props}
    >
      {children}
    </Componente>
  )
}

/** Encabezado de tarjeta: ícono dorado + título + contador, y acciones a la derecha. */
export function CardHeader({ icono, titulo, contador, acciones, nivel = 2, className, children }) {
  const Titulo = `h${nivel}`
  return (
    <div className={cn('flex flex-wrap items-center justify-between gap-3 px-5 py-4', className)}>
      <div className="flex min-w-0 items-center gap-2.5">
        {icono && (
          <span className="grid size-7 shrink-0 place-items-center rounded-lg bg-secondary-faint text-secondary-dark dark:bg-secondary/15 dark:text-secondary">
            <Icon name={icono} relleno size={18} />
          </span>
        )}
        <Titulo className="truncate text-sm font-semibold text-title">{titulo}</Titulo>
        {contador !== undefined && contador !== null && (
          <span className="rounded-full bg-soft px-2 py-0.5 text-xs font-semibold text-title">{contador}</span>
        )}
        {children}
      </div>
      {acciones && <div className="flex flex-wrap items-center gap-2">{acciones}</div>}
    </div>
  )
}

/** Lista de pares etiqueta / valor (datos de una ficha). */
export function Datos({ items, className }) {
  return (
    <dl className={cn('grid gap-x-6 gap-y-4 sm:grid-cols-2', className)}>
      {items
        .filter(Boolean)
        .map(({ etiqueta, valor, ancho }) => (
          <div key={etiqueta} className={ancho ? 'sm:col-span-2' : undefined}>
            <dt className="text-[11px] font-black tracking-[0.06em] text-muted uppercase">{etiqueta}</dt>
            <dd className="mt-1 text-sm font-semibold break-words text-title">{valor || valor === 0 ? valor : '—'}</dd>
          </div>
        ))}
    </dl>
  )
}
