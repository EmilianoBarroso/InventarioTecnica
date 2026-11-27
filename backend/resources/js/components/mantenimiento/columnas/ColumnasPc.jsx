import Icon from '@/components/ui/Icon'
import { resumenComponente } from '@/lib/equipo'
import { CeldaTecnico, CeldaTexto, CeldaTipo, EncabezadosTrabajo } from './ColumnasComunes'

/** Historial de PC: Tipo, Qué se hizo (con los componentes cambiados debajo) y Técnico. */
export function Encabezados() {
  return <EncabezadosTrabajo />
}

export function Celdas({ m }) {
  return (
    <>
      <CeldaTipo m={m} />
      <CeldaTexto texto={m.descripcion}>
        {m.componentes?.length > 0 && (
          <ul className="mt-1.5 flex flex-col gap-0.5 text-[13px] text-muted">
            {m.componentes.map((c) => (
              <li key={c.componente} className="flex items-start gap-1.5">
                <Icon name="memory" size={14} className="mt-0.5 shrink-0" />
                <span>{resumenComponente(c)}</span>
              </li>
            ))}
          </ul>
        )}
      </CeldaTexto>
      <CeldaTecnico m={m} />
    </>
  )
}
