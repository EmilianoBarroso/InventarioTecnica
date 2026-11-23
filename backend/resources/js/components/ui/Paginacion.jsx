import { cn } from '@/lib/utils'
import Icon from './Icon'

function numeros(pagina, paginas) {
  const desde = Math.max(1, Math.min(pagina - 2, paginas - 4))
  const hasta = Math.min(paginas, desde + 4)
  return Array.from({ length: hasta - desde + 1 }, (_, i) => desde + i)
}

/** «Mostrando 7–12 de 29» y botones de página, con la actual en un círculo. */
export default function Paginacion({ pagina, total, porPagina, onCambiar, className }) {
  if (total === 0) return null
  const paginas = Math.max(1, Math.ceil(total / porPagina))
  const desde = (pagina - 1) * porPagina + 1
  const hasta = Math.min(total, pagina * porPagina)

  const flecha = 'grid size-8 place-items-center rounded-full text-title transition-colors hover:bg-hover disabled:pointer-events-none disabled:opacity-35'

  return (
    <div
      className={cn(
        'flex flex-wrap items-center justify-between gap-3 border-t border-line-soft px-5 py-3.5',
        className,
      )}
    >
      <p className="text-xs text-muted">
        Mostrando {desde}–{hasta} de {total}
      </p>
      {paginas > 1 && (
        <nav aria-label="Paginación" className="flex items-center gap-1">
          <button
            type="button"
            className={flecha}
            onClick={() => onCambiar(pagina - 1)}
            disabled={pagina === 1}
            aria-label="Página anterior"
          >
            <Icon name="arrow_back" size={18} />
          </button>
          {numeros(pagina, paginas).map((n) => (
            <button
              key={n}
              type="button"
              onClick={() => onCambiar(n)}
              aria-current={n === pagina ? 'page' : undefined}
              aria-label={`Página ${n}`}
              className={cn(
                'grid size-8 place-items-center rounded-full text-[13px] font-semibold transition-colors',
                n === pagina
                  ? 'bg-primary text-white dark:bg-primary-light'
                  : 'text-title hover:bg-hover',
              )}
            >
              {n}
            </button>
          ))}
          <button
            type="button"
            className={flecha}
            onClick={() => onCambiar(pagina + 1)}
            disabled={pagina === paginas}
            aria-label="Página siguiente"
          >
            <Icon name="arrow_forward" size={18} />
          </button>
        </nav>
      )}
    </div>
  )
}
