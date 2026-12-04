import Badge from '@/components/ui/Badge'
import { Card, CardHeader } from '@/components/ui/Card'
import { Fila, Tabla, Td, Th } from '@/components/ui/Tabla'
import { MOVIMIENTOS_DEPOSITO, ubicacion } from '@/lib/equipo'
import { fechaCorta } from '@/lib/fechas'

/** Dónde quedó en el Depósito o, si volvió al inventario, a qué área y sector. */
function Destino({ movimiento: m }) {
  const lugar = m.tipo === 'alta' ? ubicacion(m) : m.ubicacion
  if (!lugar) return <span className="text-muted italic">Sin indicar</span>
  return (
    <div className="truncate" title={m.tipo === 'alta' ? `Volvió a ${lugar}` : lugar}>
      {m.tipo === 'alta' && 'Volvió a '}
      <strong className="font-semibold text-title">{lugar}</strong>
    </div>
  )
}

/** Tarjeta de la ficha: los últimos movimientos del equipo en el Depósito, del más reciente al más viejo. */
export default function MovimientosDeposito({ movimientos, total }) {
  return (
    <Card>
      <CardHeader icono="warehouse" titulo="Movimientos en el Depósito" contador={total} nivel={3} />
      <Tabla etiqueta="Movimientos en el Depósito">
        <thead>
          <tr>
            <Th>Fecha</Th>
            <Th>Movimiento</Th>
            <Th>Ubicación</Th>
            <Th>Usuario</Th>
            <Th>Observaciones</Th>
          </tr>
        </thead>
        <tbody>
          {movimientos.map((m) => {
            const tipo = MOVIMIENTOS_DEPOSITO[m.tipo]
            return (
              <Fila key={m.id}>
                <Td className="w-px whitespace-nowrap tabular-nums">{fechaCorta(m.fecha)}</Td>
                <Td className="w-px whitespace-nowrap">
                  <Badge tono={tipo.tono}>{tipo.etiqueta}</Badge>
                </Td>
                <Td className="w-[36%] max-w-0">
                  <Destino movimiento={m} />
                </Td>
                <Td className="w-[16%] max-w-0">
                  <div className="truncate" title={m.usuario || 'Sin registrar'}>
                    {m.usuario || <span className="text-muted italic">Sin registrar</span>}
                  </div>
                </Td>
                <Td className="w-[26%] max-w-0 text-muted">
                  <div className="truncate" title={m.observaciones || undefined}>
                    {m.observaciones || '—'}
                  </div>
                </Td>
              </Fila>
            )
          })}
        </tbody>
      </Tabla>
      {total > movimientos.length && (
        <p className="border-t border-line-soft px-5 py-3 text-[13px] text-muted">
          Se muestran los últimos {movimientos.length} de {total}.
        </p>
      )}
    </Card>
  )
}
