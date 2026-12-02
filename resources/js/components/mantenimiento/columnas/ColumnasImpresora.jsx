import Badge from '@/components/ui/Badge'
import { Td, Th } from '@/components/ui/Tabla'
import { estaDeBaja } from '@/lib/equipo'
import { fechaMedia } from '@/lib/fechas'
import { CeldaTexto } from './ColumnasComunes'

/** Historial de impresoras: cada fila es un envío al proveedor. Proveedor, Problema y cuándo volvió. */
export function Encabezados() {
  return (
    <>
      <Th>Proveedor</Th>
      <Th>Problema</Th>
      <Th>Volvió</Th>
    </>
  )
}

export function Celdas({ m }) {
  return (
    <>
      <Td className="min-w-24 xl:min-w-32">{m.proveedor || '—'}</Td>
      <CeldaTexto texto={m.descripcion} />
      <Td className="min-w-24">
        {m.fecha_regreso ? (
          <>
            <div className="whitespace-nowrap">{fechaMedia(m.fecha_regreso)}</div>
            {m.resultado && <div className="mt-0.5 text-xs text-muted">{m.resultado}</div>}
          </>
        ) : m.envio_en_curso ? (
          <Badge tono="aviso">En el proveedor</Badge>
        ) : estaDeBaja(m.equipo) ? (
          '—'
        ) : (
          <Badge tono="exito">Volvió</Badge>
        )}
      </Td>
    </>
  )
}
