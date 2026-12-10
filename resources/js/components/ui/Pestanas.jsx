import { cn } from '@/lib/utils'
import Icon from './Icon'

/**
 * Pestañas de una tarjeta, con ícono y cantidad, y acciones a la derecha.
 * `opciones`: [{ valor, etiqueta, icono, cantidad }].
 */
export default function Pestanas({ opciones, valor, onCambiar, etiqueta, acciones }) {
  return (
    <div className="mb-4 flex flex-wrap items-center justify-between gap-x-4 border-b border-line-soft px-5">
      <div role="group" aria-label={etiqueta} className="flex max-w-full gap-1 overflow-x-auto">
        {opciones.map((o) => {
          const activa = o.valor === valor
          return (
            <button
              key={o.valor}
              type="button"
              aria-pressed={activa}
              onClick={() => onCambiar(o.valor)}
              className={cn(
                'inline-flex h-14 shrink-0 items-center gap-2 border-b-2 px-3 text-sm font-semibold whitespace-nowrap transition-colors',
                activa
                  ? 'border-primary text-primary dark:border-primary-bright dark:text-primary-bright'
                  : 'border-transparent text-muted hover:text-title',
              )}
            >
              <Icon name={o.icono} size={20} relleno={activa} />
              {o.etiqueta}
              <span className="rounded-full bg-soft px-2 py-0.5 text-xs text-title">{o.cantidad}</span>
            </button>
          )
        })}
      </div>
      {acciones && <div className="flex flex-wrap items-center gap-2 py-2.5">{acciones}</div>}
    </div>
  )
}
