import { useMemo } from 'react'
import Badge from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Buscador, Input, Select } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Paginacion from '@/components/ui/Paginacion'
import { Fila, Tabla, Td, Th } from '@/components/ui/Tabla'
import { Detalle, etiquetaDe, MOVIMIENTOS } from '@/components/equipos/HistorialMovimientos'
import { POR_PAGINA } from '@/config'
import { usePagina } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { tipoDeRed, ubicacion } from '@/lib/equipo'
import { fechaCorta, fechaMedia, hoyISO } from '@/lib/fechas'
import { Link } from '@/lib/navegacion'
import { coincide } from '@/lib/utils'

const FILTROS = { q: '', clase: 'todo', desde: '', hasta: '' }

// Los tipos de registro del filtro. «Bajas y Depósito» junta lo que pasa cuando el equipo sale de servicio y vuelve.
const CLASES = [
  { valor: 'todo', etiqueta: 'Todos los registros' },
  { valor: 'ingreso', etiqueta: 'Registro inicial', tipos: ['ingreso'] },
  { valor: 'traslado', etiqueta: 'Cambios de ubicación', tipos: ['traslado'] },
  { valor: 'ip', etiqueta: 'Cambios de IP', tipos: ['ip'] },
  { valor: 'deposito', etiqueta: 'Bajas y Depósito', tipos: ['baja', 'ubicacion', 'alta'] },
]

const delFiltro = (m, clase) => clase === 'todo' || CLASES.find((c) => c.valor === clase)?.tipos.includes(m.tipo)

/** Dónde estaba el equipo en el momento del registro: en la baja y en el Depósito, el estante. */
const lugar = (m) => (m.tipo === 'baja' || m.tipo === 'ubicacion' ? ['Depósito', m.ubicacion].filter(Boolean).join(' · ') : ubicacion(m))

/** Los registros de todos los equipos de red, el más reciente primero (/equipos-de-red/historial). */
export default function HistorialRed({ movimientos, equipos }) {
  usePagina({ titulo: 'Historial de equipos de red', subtitulo: 'Ubicaciones, IP, bajas y vueltas del Depósito', volver: '/equipos-de-red' })
  const [f, setFiltro] = useFiltros(FILTROS)

  // Los movimientos que no guardaron el área (IP, baja) usan la de hoy.
  const items = useMemo(() => {
    const porId = new Map(equipos.map((e) => [e.id, e]))
    return movimientos.map((m) => {
      const equipo = porId.get(m.equipo_id)
      return { ...m, equipo, area: m.area || equipo?.area || '', sector: m.area ? m.sector : (equipo?.sector ?? '') }
    })
  }, [movimientos, equipos])

  const rangoInvalido = Boolean(f.desde && f.hasta && f.desde > f.hasta)
  const hayFiltros = Boolean(f.q || f.desde || f.hasta || f.clase !== 'todo')
  // Sin el filtro de tipo: así las cantidades del desplegable cuentan lo que se ve con la búsqueda y las fechas.
  const base = rangoInvalido
    ? []
    : items.filter(
        (m) =>
          coincide(f.q, m.equipo?.nombre, m.equipo?.numero_inventario, m.equipo?.ip, m.ip, m.ip_anterior, m.area, m.sector) &&
          (!f.desde || m.fecha >= f.desde) &&
          (!f.hasta || m.fecha <= f.hasta),
      )
  const filtrados = base.filter((m) => delFiltro(m, f.clase))
  const { items: pagina, pagina: actual, total } = paginar(filtrados, f.pagina, POR_PAGINA)

  const limpiar = () => {
    for (const nombre of Object.keys(FILTROS)) setFiltro(nombre, '')
  }
  const fecha = (nombre, etiqueta, limites) => (
    <label className="flex items-center gap-2 text-sm font-semibold text-title">
      {etiqueta}
      <Input
        type="date"
        value={f[nombre]}
        {...limites}
        onChange={(e) => setFiltro(nombre, e.target.value)}
        invalido={rangoInvalido}
        aria-invalid={rangoInvalido || undefined}
        className="h-10 w-auto py-0 font-normal"
      />
    </label>
  )

  return (
    <Card>
      <CardHeader icono="history" titulo="Historial" contador={items.length} />

      {items.length === 0 ? (
        <Vacio icono="history" titulo="Todavía no hay registros">
          Cuando cargues equipos de red, acá vas a ver sus ubicaciones, IP, bajas y vueltas del Depósito.
        </Vacio>
      ) : (
        <>
          <div className="flex flex-wrap items-center gap-3 px-5 pb-4">
            <Buscador
              value={f.q}
              onChange={(e) => setFiltro('q', e.target.value)}
              placeholder="Nombre, N.º, IP, área o sector…"
              aria-label="Buscar en el historial"
              className="min-w-44 flex-1 basis-52 lg:max-w-xs"
            />
            <div role="group" aria-label="Fecha del registro" className="flex flex-wrap items-center gap-x-3 gap-y-2">
              {fecha('desde', 'Desde', { max: f.hasta || hoyISO() })}
              {fecha('hasta', 'Hasta', { min: f.desde || undefined, max: hoyISO() })}
              {(f.desde || f.hasta) && (
                <Button
                  variante="fantasma"
                  forma="esquinas"
                  tamano="sm"
                  icono="close"
                  onClick={() => {
                    setFiltro('desde', '')
                    setFiltro('hasta', '')
                  }}
                >
                  Quitar fechas
                </Button>
              )}
            </div>
            <Select
              compacto
              aria-label="Tipo de registro"
              value={f.clase}
              onChange={(e) => setFiltro('clase', e.target.value)}
              className="w-64 max-w-full font-normal"
              opciones={CLASES.map((c) => ({
                valor: c.valor,
                etiqueta: c.valor === 'todo' ? c.etiqueta : `${c.etiqueta} (${base.filter((m) => delFiltro(m, c.valor)).length})`,
              }))}
            />
          </div>

          {filtrados.length === 0 ? (
            <Vacio
              icono={rangoInvalido ? 'event_busy' : 'search_off'}
              titulo={rangoInvalido ? 'Las fechas están al revés' : 'Ningún registro coincide'}
              accion={
                hayFiltros && (
                  <Button variante="contorno" forma="esquinas" icono="filter_alt_off" onClick={limpiar}>
                    Limpiar filtros
                  </Button>
                )
              }
            >
              {rangoInvalido
                ? `«Hasta» (${fechaMedia(f.hasta)}) es anterior a «Desde» (${fechaMedia(f.desde)}). Corregí una de las dos.`
                : 'Probá con otra búsqueda o cambiá el filtro.'}
            </Vacio>
          ) : (
            <Tabla etiqueta="Historial de equipos de red">
              <thead>
                <tr>
                  <Th>Fecha</Th>
                  <Th>Equipo</Th>
                  <Th>Tipo de movimiento</Th>
                  <Th>Detalle</Th>
                  <Th>Responsable</Th>
                </tr>
              </thead>
              <tbody>
                {pagina.map((m) => (
                  <Fila key={m.id} a={`/equipos-de-red/${m.equipo_id}`}>
                    <Td className="w-px whitespace-nowrap tabular-nums">
                      {fechaCorta(m.fecha)}
                      <div className="text-xs text-muted">{m.hora}</div>
                    </Td>
                    <Td>
                      <Link
                        to={`/equipos-de-red/${m.equipo_id}`}
                        className="rounded-md font-semibold whitespace-nowrap text-title hover:underline"
                      >
                        {m.equipo?.nombre}
                      </Link>
                      <div className="text-xs text-muted">{[tipoDeRed(m.equipo), lugar(m)].filter(Boolean).join(' · ')}</div>
                    </Td>
                    <Td className="w-px whitespace-nowrap">
                      <Badge tono={MOVIMIENTOS[m.tipo].tono}>{etiquetaDe(m)}</Badge>
                    </Td>
                    <Td className="min-w-48 wrap-break-word">
                      <Detalle movimiento={m} />
                    </Td>
                    <Td>{m.usuario || <span className="text-muted italic">Sin registrar</span>}</Td>
                  </Fila>
                ))}
              </tbody>
            </Tabla>
          )}

          <Paginacion pagina={actual} total={total} porPagina={POR_PAGINA} onCambiar={(p) => setFiltro('pagina', p)} />
        </>
      )}
    </Card>
  )
}
