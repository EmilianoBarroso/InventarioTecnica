import Badge from '@/components/ui/Badge'
import { ubicacion } from '@/lib/equipo'
import { Link } from '@/lib/navegacion'
import { Cambio } from './HistorialMovimientos'

const REGISTROS = {
  ingreso: { etiqueta: 'Registro inicial', tono: 'exito' },
  intervencion: { etiqueta: 'Intervención', tono: 'aviso' },
  modificacion: { etiqueta: 'Modificación de datos', tono: 'neutro' },
  traslado: { etiqueta: 'Cambio de interno', tono: 'info' },
  baja: { etiqueta: 'Baja', tono: 'peligro' },
  ubicacion: { etiqueta: 'Cambio en el Depósito', tono: 'info' },
  alta: { etiqueta: 'Vuelta del Depósito', tono: 'exito' },
}

/** Un cambio de asignación se llama según lo más grande que cambió. */
export function TipoRegistro({ movimiento: m }) {
  const { etiqueta, tono } = REGISTROS[m.tipo]
  const mayor = m.tipo === 'traslado' && (m.area !== m.area_anterior ? 'Cambio de área' : m.sector !== m.sector_anterior && 'Cambio de sector')
  return <Badge tono={tono}>{mayor || etiqueta}</Badge>
}

/** «Modelo: KX-T7730 → KX-TS500 · IP: …», un renglón por dato. */
function Modificaciones({ cambios }) {
  return cambios.split(' · ').map((texto) => {
    const [, dato, antes, ahora] = texto.match(/^(.+?): (.*) → (.*)$/) ?? []
    return dato ? (
      <div key={texto} className="flex flex-wrap items-baseline gap-x-1.5">
        <span>{dato}:</span>
        <Cambio antes={antes} ahora={ahora} />
      </div>
    ) : (
      <div key={texto}>{texto}</div>
    )
  })
}

/** El otro teléfono de un reemplazo: el que se va dice quién lo reemplaza, y el que llega, a quién. */
function Reemplazo({ movimiento: m }) {
  if (!m.relacionado) return null
  const llega = m.tipo === 'ingreso' || m.tipo === 'alta'
  return (
    <div className="mt-0.5">
      {llega ? 'Reemplaza a: ' : 'Lo reemplaza: '}
      {m.relacionado_id ? (
        <Link to={`/telefonos/${m.relacionado_id}`} className="rounded-md font-semibold text-title underline">
          {m.relacionado}
        </Link>
      ) : (
        m.relacionado
      )}
    </div>
  )
}

export function DetalleRegistro({ movimiento: m }) {
  if (m.tipo === 'modificacion') return <Modificaciones cambios={m.cambios} />

  if (m.tipo === 'traslado') {
    const otraArea = m.area !== m.area_anterior
    return (
      <>
        {otraArea && <Cambio antes={ubicacion({ area: m.area_anterior, sector: m.sector_anterior })} ahora={ubicacion(m)} />}
        {!otraArea && m.sector !== m.sector_anterior && <Cambio antes={m.sector_anterior} ahora={m.sector} />}
        {m.interno_anterior && m.interno !== m.interno_anterior && (
          <div className="flex flex-wrap items-baseline gap-x-1.5">
            <span>Interno:</span>
            <Cambio antes={m.interno_anterior} ahora={m.interno} />
          </div>
        )}
        <Reemplazo movimiento={m} />
        {m.observaciones && <div className="mt-0.5 text-xs text-muted">{m.observaciones}</div>}
      </>
    )
  }

  const texto = {
    ingreso: 'Alta en el inventario',
    intervencion: m.observaciones,
    alta: `Volvió a ${ubicacion(m)}`,
    baja: m.ubicacion ? `Al Depósito: «${m.ubicacion}»` : 'Al Depósito',
    ubicacion: `Pasó a «${m.ubicacion}»`,
  }[m.tipo]

  return (
    <>
      <div>{texto}</div>
      <Reemplazo movimiento={m} />
      {m.tipo !== 'intervencion' && m.observaciones && <div className="mt-0.5 text-xs text-muted">{m.observaciones}</div>}
    </>
  )
}
