import { cn } from '@/lib/utils'
import Icon from './Icon'

/**
 * Indicador de pasos de un asistente.
 * Los pasos ya visitados se pueden tocar para volver; los siguientes no.
 *
 * @param {{ pasos: { titulo: string, descripcion?: string }[], actual: number, alcanzado: number, onIr: (i: number) => void }} props
 */
export default function Pasos({ pasos, actual, alcanzado, onIr }) {
  const progreso = ((actual + 1) / pasos.length) * 100

  return (
    <nav aria-label="Pasos del alta">
      {/* Celular: «Paso 2 de 4» y barra de progreso */}
      <div className="sm:hidden">
        <p className="text-xs font-black tracking-[0.12em] text-accent uppercase">
          Paso {actual + 1} de {pasos.length}
        </p>
        <p className="mt-0.5 text-sm font-semibold text-title">{pasos[actual].titulo}</p>
        <div className="mt-3 h-1.5 overflow-hidden rounded-full bg-soft">
          <div className="h-full rounded-full bg-primary transition-[width] dark:bg-primary-bright" style={{ width: `${progreso}%` }} />
        </div>
      </div>

      {/* Tablet y escritorio */}
      <ol className="hidden items-start sm:flex">
        {pasos.map((paso, i) => {
          const hecho = i < actual
          const esActual = i === actual
          const disponible = i <= alcanzado && !esActual
          return (
            <li key={paso.titulo} className={cn('flex min-w-0 items-start', i < pasos.length - 1 && 'flex-1')}>
              <button
                type="button"
                onClick={() => onIr(i)}
                disabled={!disponible}
                aria-current={esActual ? 'step' : undefined}
                className={cn(
                  'group flex min-w-0 items-start gap-3 rounded-xl p-1.5 text-left transition-colors',
                  disponible && 'hover:bg-hover',
                  !disponible && !esActual && 'cursor-not-allowed',
                  esActual && 'cursor-default',
                )}
              >
                <span
                  className={cn(
                    'grid size-8 shrink-0 place-items-center rounded-full text-sm font-black transition-colors',
                    hecho && 'bg-primary text-white dark:bg-primary-light',
                    esActual && 'bg-primary text-white ring-2 ring-secondary ring-offset-2 ring-offset-card dark:bg-primary-light',
                    !hecho && !esActual && 'border border-line text-muted',
                  )}
                >
                  {hecho ? <Icon name="check" size={18} /> : i + 1}
                </span>
                <span className="min-w-0 pt-0.5">
                  <span className={cn('block truncate text-sm font-semibold', esActual || hecho ? 'text-title' : 'text-muted')}>
                    {paso.titulo}
                  </span>
                  {paso.descripcion && (
                    <span className="hidden truncate text-xs text-muted lg:block">{paso.descripcion}</span>
                  )}
                </span>
              </button>
              {i < pasos.length - 1 && (
                <span
                  aria-hidden="true"
                  className={cn('mx-2 mt-[22px] h-0.5 min-w-4 flex-1 rounded-full', hecho ? 'bg-primary dark:bg-primary-bright' : 'bg-line')}
                />
              )}
            </li>
          )
        })}
      </ol>
    </nav>
  )
}
