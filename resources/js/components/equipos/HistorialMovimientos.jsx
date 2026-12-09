import Badge from '@/components/ui/Badge'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Icon from '@/components/ui/Icon'
import { Fila, Tabla, Td, Th } from '@/components/ui/Tabla'
import { ubicacion } from '@/lib/equipo'
import { fechaCorta } from '@/lib/fechas'

export const MOVIMIENTOS = {
  ingreso: { etiqueta: 'Registro inicial', tono: 'exito' },
  traslado: { etiqueta: 'Cambio de ubicación', tono: 'info' },
  ip: { etiqueta: 'Cambio de IP', tono: 'info' },
  baja: { etiqueta: 'Baja', tono: 'peligro' },
  ubicacion: { etiqueta: 'Cambio en el Depósito', tono: 'info' },
  alta: { etiqueta: 'Vuelta del Depósito', tono: 'exito' },
}

/** Un cambio de ubicación se llama según lo más grande que cambió. */
export function etiquetaDe(m) {
  if (m.tipo === 'traslado' && m.area !== m.area_anterior) return 'Cambio de área'
  if (m.tipo === 'traslado' && m.sector !== m.sector_anterior) return 'Cambio de sector'
  return MOVIMIENTOS[m.tipo].etiqueta
}

/** «anterior → nuevo». */
export function Cambio({ antes, ahora, mono }) {
  return (
    <div className={mono ? 'font-mono text-[13px] tabular-nums' : undefined}>
      <span className="text-muted">{antes || 'Sin indicar'}</span>
      <Icon name="arrow_forward" size={14} className="mx-1.5 inline-block align-[-2px] text-muted" />
      <span className="sr-only"> pasó a </span>
      <strong className="font-semibold text-title">{ahora || 'Sin indicar'}</strong>
    </div>
  )
}

export function Detalle({ movimiento: m }) {
  if (m.tipo === 'ip') return <Cambio antes={m.ip_anterior} ahora={m.ip} mono />

  if (m.tipo === 'traslado') {
    const otraArea = m.area !== m.area_anterior
    return (
      <>
        {otraArea && <Cambio antes={ubicacion({ area: m.area_anterior, sector: m.sector_anterior })} ahora={ubicacion(m)} />}
        {!otraArea && m.sector !== m.sector_anterior && <Cambio antes={m.sector_anterior} ahora={m.sector} />}
        {m.ubicacion_fisica !== m.ubicacion_fisica_anterior && <Cambio antes={m.ubicacion_fisica_anterior} ahora={m.ubicacion_fisica} />}
      </>
    )
  }

  const texto = {
    ingreso: [ubicacion(m), m.ubicacion_fisica, m.ip && `IP ${m.ip}`],
    alta: [`Volvió a ${ubicacion(m)}`, m.ubicacion_fisica],
    baja: [m.ubicacion ? `Al Depósito: «${m.ubicacion}»` : 'Al Depósito'],
    ubicacion: [`Pasó a «${m.ubicacion}»`],
  }[m.tipo]

  return (
    <>
      <div>{texto.filter(Boolean).join(' · ')}</div>
      {m.observaciones && <div className="mt-0.5 text-xs text-muted">{m.observaciones}</div>}
    </>
  )
}

/**
 * Ficha de un equipo de red: sus últimos movimientos como línea de tiempo, del más reciente al más viejo.
 * Se arma solo (no se edita ni se pisa). `id="historial"`: a donde lleva «Ver historial».
 */
export default function HistorialMovimientos({ movimientos, total }) {
  return (
    <Card id="historial" tabIndex={-1} className="scroll-mt-24">
      <CardHeader icono="history" titulo="Historial de movimientos" contador={total} nivel={3} />
      <p className="-mt-2 px-5 pb-3 text-[13px] text-muted">
        Se arma solo: ubicación, IP, baja y vuelta del Depósito. No se edita ni se pisa.
      </p>
      {movimientos.length === 0 ? (
        <Vacio icono="history" titulo="Sin movimientos registrados" className="pt-2" />
      ) : (
        <Tabla etiqueta="Historial de movimientos">
          <thead>
            <tr>
              <Th className="pl-11!">Fecha</Th>
              <Th>Tipo de movimiento</Th>
              <Th>Detalle</Th>
              <Th>Responsable</Th>
            </tr>
          </thead>
          <tbody>
            {movimientos.map((m, i) => (
              <Fila key={m.id}>
                <Td className="relative w-px pl-11! whitespace-nowrap tabular-nums">
                  {/* La línea de tiempo: no sigue por encima del primero ni por debajo del último. */}
                  {movimientos.length > 1 && (
                    <span
                      aria-hidden="true"
                      className={`absolute left-[23px] w-0.5 bg-primary-bright/40 ${i === 0 ? 'top-1/2' : 'top-0'} ${i === movimientos.length - 1 ? 'bottom-1/2' : 'bottom-0'}`}
                    />
                  )}
                  <span aria-hidden="true" className="absolute top-1/2 left-[17px] -mt-[7px] size-3.5 rounded-full border-[3px] border-primary-bright bg-card" />
                  {fechaCorta(m.fecha)} <span className="text-muted">{m.hora}</span>
                </Td>
                <Td className="w-px whitespace-nowrap">
                  <Badge tono={MOVIMIENTOS[m.tipo].tono}>{etiquetaDe(m)}</Badge>
                </Td>
                <Td className="min-w-56 break-words">
                  <Detalle movimiento={m} />
                </Td>
                <Td className="w-px whitespace-nowrap">{m.usuario || <span className="text-muted italic">Sin registrar</span>}</Td>
              </Fila>
            ))}
          </tbody>
        </Tabla>
      )}
      {total > movimientos.length && (
        <p className="border-t border-line-soft px-5 py-3 text-[13px] text-muted">
          Se muestran los últimos {movimientos.length} de {total}.
        </p>
      )}
    </Card>
  )
}
