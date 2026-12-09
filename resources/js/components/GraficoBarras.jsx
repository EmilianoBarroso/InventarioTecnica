import { cn } from '@/lib/utils'
import { Tabla, Td, Th } from './ui/Tabla'

/**
 * Barras horizontales de una sola serie, ordenadas como vienen (para rankings). Cada fila rotula su valor al final;
 * con el mouse o el teclado se resalta y las demás se atenúan. La vista «tabla» muestra los mismos datos.
 *
 * @param {{ clave: string|number, etiqueta: string, valor: number, texto: string }[]} datos `texto` es el valor ya formateado.
 * @param {string} columna Encabezado de la columna de valores en la vista tabla («Páginas», «$ por página»).
 */
export default function GraficoBarras({ datos, columna, titulo, vista = 'grafico' }) {
  if (vista === 'tabla') {
    return (
      <Tabla etiqueta={titulo}>
        <thead>
          <tr>
            <Th>Modelo</Th>
            <Th className="text-right">{columna}</Th>
          </tr>
        </thead>
        <tbody>
          {datos.map((d) => (
            <tr key={d.clave} className="border-t border-line-soft">
              <Td className="py-2.5">{d.etiqueta}</Td>
              <Td className="py-2.5 text-right font-semibold text-title tabular-nums">{d.texto}</Td>
            </tr>
          ))}
        </tbody>
      </Tabla>
    )
  }

  const maximo = Math.max(...datos.map((d) => d.valor), 0)
  return (
    <ul role="list" aria-label={titulo} className="group/barras flex flex-col gap-3">
      {datos.map((d) => (
        <li
          key={d.clave}
          tabIndex={0}
          aria-label={`${d.etiqueta}: ${d.texto}`}
          className="rounded-md outline-none transition-opacity group-hover/barras:opacity-55 group-has-[:focus-visible]/barras:opacity-55 hover:!opacity-100 focus-visible:!opacity-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-light dark:focus-visible:outline-secondary"
        >
          <div className="flex items-baseline justify-between gap-3 text-sm">
            <span className="min-w-0 truncate text-ink">{d.etiqueta}</span>
            <span className="shrink-0 font-semibold text-title tabular-nums">{d.texto}</span>
          </div>
          <div className="mt-1.5 h-2 rounded-full bg-soft" aria-hidden="true">
            <div
              className={cn('h-full rounded-r-[4px] rounded-l-full bg-chart', d.valor <= 0 && 'hidden')}
              style={{ width: `${maximo > 0 ? Math.max(2, (d.valor / maximo) * 100) : 0}%` }}
            />
          </div>
        </li>
      ))}
    </ul>
  )
}
