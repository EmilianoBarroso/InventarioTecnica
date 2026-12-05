import { cn } from '@/lib/utils'

/**
 * Selector de opciones excluyentes («Todos / Pendientes»). Esquinas de 12 px.
 * `opciones`: [{ valor, etiqueta, cantidad? }]. `angosto`: botones más juntos hasta las pantallas muy anchas.
 */
export default function Segmented({ opciones, valor, onCambiar, etiqueta, angosto = false, className }) {
  return (
    <div
      role="group"
      aria-label={etiqueta}
      className={cn(
        'inline-flex max-w-full gap-1 overflow-x-auto rounded-xl border border-line-soft bg-card p-1',
        className,
      )}
    >
      {opciones.map((o) => {
        const activa = o.valor === valor
        return (
          <button
            key={o.valor}
            type="button"
            aria-pressed={activa}
            onClick={() => onCambiar(o.valor)}
            className={cn(
              'inline-flex h-8 shrink-0 items-center gap-1.5 rounded-lg px-2 text-[13px] whitespace-nowrap transition-colors',
              angosto ? '2xl:px-3' : 'xl:px-3',
              activa
                ? 'bg-primary font-semibold text-white dark:bg-primary-light'
                : 'font-semibold text-ink hover:bg-hover',
            )}
          >
            {o.etiqueta}
            {o.cantidad !== undefined && (
              <span
                className={cn(
                  'rounded-full px-1.5 text-[11px]',
                  activa ? 'bg-white/20 text-white' : 'bg-soft text-muted',
                )}
              >
                {o.cantidad}
              </span>
            )}
          </button>
        )
      })}
    </div>
  )
}
