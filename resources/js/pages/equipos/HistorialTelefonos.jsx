import { useMemo, useState } from 'react'
import ModalIntervencion from '@/components/equipos/ModalIntervencion'
import { DetalleRegistro, TipoRegistro } from '@/components/equipos/RegistroTelefono'
import Button from '@/components/ui/Button'
import { Buscador, Input, Select } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Paginacion from '@/components/ui/Paginacion'
import { Fila, Tabla, Td, Th } from '@/components/ui/Tabla'
import { POR_PAGINA } from '@/config'
import { usePagina, usePermisos, useToast } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { ubicacion } from '@/lib/equipo'
import { fechaCorta, fechaMedia, hoyISO } from '@/lib/fechas'
import { delFiltro, enDeposito, FILTROS_HISTORIAL } from '@/lib/historialTelefono'
import { Link } from '@/lib/navegacion'
import { coincide } from '@/lib/utils'

const FILTROS = { q: '', clase: 'todo', desde: '', hasta: '' }

/** Dónde estaba el teléfono en el momento del registro. */
const lugar = (m) => (enDeposito(m) ? ['Depósito', m.ubicacion].filter(Boolean).join(' · ') : ubicacion(m))

/** Los registros de todos los teléfonos, el más reciente primero (/telefonos/historial). */
export default function HistorialTelefonos({ movimientos, telefonos }) {
  usePagina({ titulo: 'Historial de teléfonos', subtitulo: 'Todo lo que se le hizo a los teléfonos del hospital', volver: '/telefonos' })
  const toast = useToast()
  // El visor solo consulta: sin «Registrar intervención».
  const { puedeEditar } = usePermisos()
  const [f, setFiltro] = useFiltros(FILTROS)
  const [ventana, setVentana] = useState({ abierta: false, equipo: null })

  // Los movimientos viejos del Depósito no guardaban el interno ni el área: se usan los de hoy.
  const items = useMemo(() => {
    const porId = new Map(telefonos.map((t) => [t.id, t]))
    return movimientos.map((m) => {
      const telefono = porId.get(m.equipo_id)
      return {
        ...m,
        telefono,
        interno: m.interno || telefono.interno,
        area: m.area || telefono.area,
        sector: m.area ? m.sector : telefono.sector,
      }
    })
  }, [movimientos, telefonos])

  const rangoInvalido = Boolean(f.desde && f.hasta && f.desde > f.hasta)
  const hayFiltros = Boolean(f.q || f.desde || f.hasta || f.clase !== 'todo')
  // Sin el filtro de clase: así las cantidades del desplegable cuentan lo que se ve con la búsqueda y las fechas.
  const base = rangoInvalido
    ? []
    : items.filter(
        (m) =>
          coincide(f.q, `Interno ${m.interno}`, m.area, m.sector) && (!f.desde || m.fecha >= f.desde) && (!f.hasta || m.fecha <= f.hasta),
      )
  const filtrados = base.filter((m) => delFiltro(m, f.clase))
  const { items: pagina, pagina: actual, total } = paginar(filtrados, f.pagina, POR_PAGINA)

  const limpiar = () => {
    for (const nombre of Object.keys(FILTROS)) setFiltro(nombre, '')
  }
  const registrar = puedeEditar && (
    <Button icono="add" forma="esquinas" onClick={() => setVentana({ abierta: true, equipo: null })} disabled={telefonos.length === 0}>
      Registrar intervención
    </Button>
  )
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
      <CardHeader icono="history" titulo="Historial" contador={items.length} acciones={registrar} />

      {items.length === 0 ? (
        <Vacio icono="history" titulo="Todavía no hay registros">
          Cuando cargues teléfonos, acá vas a ver todo lo que se les hizo.
        </Vacio>
      ) : (
        <>
          <div className="flex flex-wrap items-center gap-3 px-5 pb-4">
            <Buscador
              value={f.q}
              onChange={(e) => setFiltro('q', e.target.value)}
              placeholder="Interno, área o sector…"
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
              aria-label="Clase de registro"
              value={f.clase}
              onChange={(e) => setFiltro('clase', e.target.value)}
              className="w-64 max-w-full font-normal"
              opciones={FILTROS_HISTORIAL.map((o) => ({
                valor: o.valor,
                etiqueta: o.valor === 'todo' ? 'Todos los registros' : `${o.etiqueta} (${base.filter((m) => delFiltro(m, o.valor)).length})`,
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
            <Tabla etiqueta="Historial de teléfonos">
              <thead>
                <tr>
                  <Th>Fecha</Th>
                  <Th>Teléfono</Th>
                  <Th>Tipo</Th>
                  <Th>Descripción</Th>
                  <Th>Responsable</Th>
                  <Th>
                    <span className="sr-only">Acciones</span>
                  </Th>
                </tr>
              </thead>
              <tbody>
                {pagina.map((m) => (
                  <Fila key={m.id} a={`/telefonos/${m.equipo_id}`}>
                    <Td className="w-px whitespace-nowrap tabular-nums">
                      {fechaCorta(m.fecha)}
                      <div className="text-xs text-muted">{m.hora}</div>
                    </Td>
                    <Td>
                      <Link to={`/telefonos/${m.equipo_id}`} className="rounded-md font-semibold whitespace-nowrap text-title hover:underline">
                        Interno {m.interno}
                      </Link>
                      <div className="text-xs text-muted">{lugar(m)}</div>
                    </Td>
                    <Td className="w-px">
                      <TipoRegistro movimiento={m} />
                    </Td>
                    <Td className="min-w-48 wrap-break-word">
                      <DetalleRegistro movimiento={m} />
                    </Td>
                    <Td>{m.usuario || <span className="text-muted italic">Sin registrar</span>}</Td>
                    <Td className="w-px">
                      {puedeEditar && (
                        <Button
                          variante="suave"
                          forma="esquinas"
                          tamano="sm"
                          icono="add"
                          onClick={() => setVentana({ abierta: true, equipo: m.telefono })}
                          aria-label={`Registrar intervención de ${m.telefono.nombre}`}
                          title={`Registrar intervención de ${m.telefono.nombre}`}
                        >
                          <span className="max-xl:sr-only">Registrar intervención</span>
                        </Button>
                      )}
                    </Td>
                  </Fila>
                ))}
              </tbody>
            </Tabla>
          )}

          <Paginacion pagina={actual} total={total} porPagina={POR_PAGINA} onCambiar={(p) => setFiltro('pagina', p)} />
        </>
      )}

      <ModalIntervencion
        abierto={ventana.abierta}
        onCerrar={() => setVentana((v) => ({ ...v, abierta: false }))}
        equipo={ventana.equipo}
        equipos={telefonos}
        onGuardado={(equipo) => {
          toast.exito(`Se registró la intervención de «${equipo.nombre}».`)
          setVentana({ abierta: false, equipo: null })
        }}
      />
    </Card>
  )
}
