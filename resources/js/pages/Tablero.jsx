import { router, usePage } from '@inertiajs/react'
import { useMemo, useState } from 'react'
import GraficoMensual from '@/components/GraficoMensual'
import IndicadoresToner from '@/components/toner/IndicadoresToner'
import { ModalCompra } from '@/components/toner/ModalesToner'
import RankingModelos from '@/components/toner/RankingModelos'
import RequierenReposicion from '@/components/toner/RequierenReposicion'
import Alert from '@/components/ui/Alert'
import { ServidorBadge, SistemaBadge } from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Icon from '@/components/ui/Icon'
import Indicador, { BASE_TARJETA } from '@/components/ui/Indicador'
import Segmented from '@/components/ui/Segmented'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { usePagina, usePermisos, useToast } from '@/hooks/contexto'
import { CLASIFICACIONES_RED, esServidor, estaDeBaja, estaEnReparacion, tipoDeRed, ubicacion } from '@/lib/equipo'
import { fechaMedia } from '@/lib/fechas'
import { Link, useLocation } from '@/lib/navegacion'
import { moneda, numero } from '@/lib/numeros'
import { LISTA_TIPOS, TIPOS, configDe, pluralMin } from '@/lib/tipos'
import { estaBajo } from '@/lib/toner'
import { cn, normalizar } from '@/lib/utils'

const AREAS_VISIBLES = 8

/** Tarjeta de arriba: se toca para ver el detalle de ese tipo de equipo acá mismo. */
function TarjetaTipo({ tipo, cantidad, deBaja, activa, onElegir }) {
  return (
    <button
      type="button"
      aria-pressed={activa}
      onClick={() => onElegir(tipo.clave)}
      className={cn(
        BASE_TARJETA,
        activa
          ? 'border-primary ring-1 ring-primary dark:border-primary-bright dark:ring-primary-bright'
          : 'hover:border-primary-bright',
      )}
    >
      <div className="flex items-start justify-between gap-3">
        <p className="text-[34px] leading-none font-black tabular-nums text-title">{cantidad}</p>
        <Icon
          name={tipo.icono}
          relleno={activa}
          size={22}
          className={activa ? 'text-primary dark:text-primary-bright' : 'text-muted'}
        />
      </div>
      <p className="mt-3 text-sm font-semibold text-title">{tipo.plural}</p>
      <p className="mt-0.5 text-xs text-muted">
        {activa ? 'Viendo el detalle' : 'En uso'}
        {deBaja > 0 && ` · ${deBaja} en Depósito`}
      </p>
    </button>
  )
}

/**
 * Lo propio de cada tipo en el tablero: textos, la columna extra de «Últimos…» y las tarjetas de resumen.
 * `tarjetas(equipos, toners, deBaja)` devuelve [{ numero, etiqueta, ayuda, tono, a }]. `equipos` son solo los de alta;
 * `deBaja` es la cantidad de equipos de ese tipo dados de baja.
 */
const DETALLE = {
  pc: {
    ultimos: 'Últimas PC',
    porArea: 'PC por área',
    anio: 'PC cargadas en el año',
    anioTitulo: 'PC cargadas por mes, en los últimos 12 meses',
    unidad: ['PC', 'PC'],
    vacio: 'Todavía no hay PC cargadas',
    vacioAyuda: 'Cuando cargues PC, acá vas a ver en qué áreas están y con qué sistema operativo.',
    columna: { titulo: 'Sistema operativo', celda: (e) => <SistemaBadge sistema={e.sistema_operativo} /> },
    tarjetas: (equipos, _toners, deBaja) => {
      const enReparacion = equipos.filter(estaEnReparacion).length
      return [
        { numero: equipos.length, etiqueta: 'PC de alta', ayuda: 'En el inventario, con las que están en reparación', tono: 'exito', a: '/pc' },
        {
          numero: equipos.filter(esServidor).length,
          etiqueta: 'Servidores',
          ayuda: 'De alta, contados dentro de PC',
          a: '/pc?clasificacion=servidor',
        },
        {
          numero: enReparacion,
          etiqueta: 'En reparación',
          ayuda: 'Fuera de servicio por ahora',
          tono: enReparacion ? 'aviso' : 'neutro',
          a: '/pc?estado=reparacion',
        },
        {
          numero: deBaja,
          etiqueta: 'PC en el Depósito',
          ayuda: 'Fuera del inventario, con su historial',
          tono: deBaja ? 'aviso' : 'neutro',
          a: '/deposito?tipo=pc',
        },
      ]
    },
  },
  impresora: {
    ultimos: 'Últimas impresoras',
    porArea: 'Impresoras por área',
    anio: 'Impresoras cargadas en el año',
    anioTitulo: 'Impresoras cargadas por mes, en los últimos 12 meses',
    unidad: ['impresora', 'impresoras'],
    vacio: 'Todavía no hay impresoras cargadas',
    vacioAyuda: 'Cuando cargues impresoras, acá vas a ver en qué áreas están y qué tóner usan.',
    columna: { titulo: 'Modelo', celda: (e) => [e.marca, e.modelo].filter(Boolean).join(' ') || '—' },
    tarjetas: (equipos, toners) => {
      const conToner = equipos.filter((e) => e.toner_id)
      const bajo = conToner.filter((e) => {
        const toner = toners.find((t) => t.id === e.toner_id)
        return toner && estaBajo(toner)
      }).length
      const sin = equipos.length - conToner.length
      return [
        { numero: conToner.length, etiqueta: 'Con tóner asignado', ayuda: 'Se sabe qué tóner usan', tono: 'exito' },
        { numero: sin, etiqueta: 'Sin tóner asignado', ayuda: 'Falta cargar cuál usan', tono: sin ? 'aviso' : 'neutro' },
        {
          numero: bajo,
          etiqueta: 'Con tóner bajo el mínimo',
          ayuda: 'Conviene reponer',
          tono: bajo ? 'peligro' : 'neutro',
          a: '/toner?estado=bajo',
        },
      ]
    },
  },
  telefono: {
    ultimos: 'Últimos teléfonos',
    porArea: 'Teléfonos por área',
    anio: 'Teléfonos cargados en el año',
    anioTitulo: 'Teléfonos cargados por mes, en los últimos 12 meses',
    unidad: ['teléfono', 'teléfonos'],
    vacio: 'Todavía no hay teléfonos cargados',
    vacioAyuda: 'Cuando cargues teléfonos, acá vas a ver en qué áreas están y qué interno tienen.',
    // La ubicación tiene su propia columna: no se repite debajo del interno.
    columna: { titulo: 'Área asignada', celda: ubicacion, esUbicacion: true },
    tarjetas: (_equipos, _toners, deBaja) => [
      {
        numero: deBaja,
        etiqueta: 'En el Depósito',
        ayuda: 'Fuera del inventario, con su historial',
        tono: deBaja ? 'aviso' : 'neutro',
        a: '/deposito?tipo=telefono',
      },
    ],
  },
  red: {
    ultimos: 'Últimos equipos de red',
    porArea: 'Equipos de red por área',
    anio: 'Equipos de red cargados en el año',
    anioTitulo: 'Equipos de red cargados por mes, en los últimos 12 meses',
    unidad: ['equipo de red', 'equipos de red'],
    vacio: 'Todavía no hay equipos de red cargados',
    vacioAyuda: 'Cuando cargues equipos de red, acá vas a ver en qué áreas están y de qué tipo son.',
    columna: { titulo: 'Tipo', celda: (e) => <span className="whitespace-nowrap">{tipoDeRed(e) || '—'}</span> },
    // Una tarjeta por tipo de equipo (cada una lleva a su pestaña) y la del Depósito.
    tarjetas: (equipos, _toners, deBaja) => [
      ...CLASIFICACIONES_RED.map(({ valor }) => ({
        numero: equipos.filter((e) => e.clasificacion === valor).length,
        etiqueta: configDe('red', { clasificacion: valor }).plural,
        ayuda: 'De alta',
        a: `/equipos-de-red?clasificacion=${valor}`,
      })),
      {
        numero: deBaja,
        etiqueta: 'En el Depósito',
        ayuda: 'Fuera del inventario, con su historial',
        tono: deBaja ? 'aviso' : 'neutro',
        a: '/deposito?tipo=red',
      },
    ],
  },
}

/** Últimos 12 meses (el actual al final) con la cantidad de equipos cargados en cada uno. */
function porMes(equipos) {
  const hoy = new Date()
  const meses = Array.from({ length: 12 }, (_, i) => new Date(hoy.getFullYear(), hoy.getMonth() - 11 + i, 1))
  return meses.map((fecha) => {
    const clave = `${fecha.getFullYear()}-${String(fecha.getMonth() + 1).padStart(2, '0')}`
    return { fecha, valor: equipos.filter((e) => e.created_at.startsWith(clave)).length }
  })
}

function porArea(equipos) {
  const mapa = new Map()
  for (const e of equipos) {
    const clave = normalizar(e.area)
    const actual = mapa.get(clave) ?? { area: e.area, cantidad: 0 }
    actual.cantidad += 1
    mapa.set(clave, actual)
  }
  return [...mapa.values()].sort((a, b) => b.cantidad - a.cantidad || a.area.localeCompare(b.area, 'es'))
}

export default function Tablero() {
  usePagina({ titulo: 'Tablero', subtitulo: 'Cómo viene el inventario del hospital' })
  const { equipos: datosEquipos, toners: datosToners, estadisticasToner } = usePage().props
  const toast = useToast()
  // El visor solo consulta: el estado vacío queda sin «Nueva…».
  const { puedeEditar } = usePermisos()
  const [vista, setVista] = useState('grafico')
  const [compra, setCompra] = useState({ abierta: false, toner: null })

  // El tipo elegido vive en la dirección (?tipo=impresora): sobrevive a recargar y se puede compartir.
  const { search } = useLocation()
  const pedido = new URLSearchParams(search).get('tipo')
  const tipo = Object.hasOwn(DETALLE, pedido ?? '') ? pedido : 'pc'
  const elegirTipo = (clave) =>
    router.replace({ url: clave === 'pc' ? '/' : `/?tipo=${clave}`, preserveState: true, preserveScroll: true })

  const todos = datosEquipos
  const toners = datosToners
  // Tarjetas, últimos y áreas cuentan los equipos de alta; el gráfico del año cuenta todo lo que se cargó.
  const delTipo = useMemo(() => todos.filter((e) => e.tipo === tipo), [todos, tipo])
  const equipos = useMemo(() => delTipo.filter((e) => !estaDeBaja(e)), [delTipo])

  const resumen = useMemo(
    () => ({
      cantidades: Object.fromEntries(
        LISTA_TIPOS.map((t) => {
          const deEsteTipo = todos.filter((e) => e.tipo === t.clave)
          const deBaja = deEsteTipo.filter(estaDeBaja).length
          return [t.clave, { alta: deEsteTipo.length - deBaja, baja: deBaja }]
        }),
      ),
      tarjetas: DETALLE[tipo].tarjetas(equipos, toners, delTipo.length - equipos.length),
      areas: porArea(equipos),
      ultimos: equipos.slice(0, 5),
      meses: porMes(delTipo),
      tonerBajo: toners.filter(estaBajo),
    }),
    [todos, delTipo, equipos, toners, tipo],
  )

  const { cantidades, tarjetas, areas, ultimos, meses, tonerBajo } = resumen
  const config = TIPOS[tipo]
  const detalle = DETALLE[tipo]
  const cargadosEnElAnio = meses.reduce((suma, m) => suma + m.valor, 0)

  return (
    <div className="flex flex-col gap-5">
      <div role="group" aria-label="Tipo de equipo" className="grid grid-cols-2 gap-4 lg:grid-cols-4">
        {LISTA_TIPOS.map((t) => (
          <TarjetaTipo
            key={t.clave}
            tipo={t}
            cantidad={cantidades[t.clave].alta}
            deBaja={cantidades[t.clave].baja}
            activa={t.clave === tipo}
            onElegir={elegirTipo}
          />
        ))}
      </div>

      {tonerBajo.length > 0 && (
        <Alert
          tono="aviso"
          titulo={tonerBajo.length === 1 ? 'Hay 1 tóner por debajo del mínimo' : `Hay ${tonerBajo.length} tóner por debajo del mínimo`}
          accion={
            <Button as={Link} to="/toner?estado=bajo" variante="contorno" forma="esquinas" tamano="sm" iconoFinal="arrow_forward">
              Ver tóner
            </Button>
          }
        >
          {tonerBajo.map((t) => `${t.marca} ${t.modelo} (quedan ${t.cantidad}, mínimo ${t.minimo})`).join(' · ')}
        </Alert>
      )}

      <div role="region" aria-label={`Detalle de ${pluralMin(config)}`} className="flex flex-col gap-5">
        {equipos.length > 0 ? (
          <>
            {tarjetas.length > 0 && (
              <div
                className={cn(
                  'grid grid-cols-1 gap-4',
                  tarjetas.length === 2 && 'sm:grid-cols-2',
                  tarjetas.length === 3 && 'sm:grid-cols-3',
                  tarjetas.length === 4 && 'sm:grid-cols-2 lg:grid-cols-4',
                )}
              >
                {tarjetas.map((t) => (
                  <Indicador key={t.etiqueta} {...t} />
                ))}
              </div>
            )}

            <div className="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
              <Card>
                <CardHeader
                  icono={config.icono}
                  titulo={detalle.ultimos}
                  acciones={
                    <Button as={Link} to={config.ruta} variante="fantasma" forma="esquinas" tamano="sm" iconoFinal="arrow_forward">
                      {config.articulo === 'la' ? 'Ver todas' : 'Ver todos'}
                    </Button>
                  }
                />
                <Tabla etiqueta={detalle.ultimos}>
                  <thead>
                    <tr>
                      <Th>{config.columnaNombre ?? config.singular.charAt(0).toUpperCase() + config.singular.slice(1)}</Th>
                      <Th>{detalle.columna.titulo}</Th>
                      <Th className="text-right">{config.articulo === 'la' ? 'Cargada' : 'Cargado'}</Th>
                    </tr>
                  </thead>
                  <tbody>
                    {ultimos.map((e) => (
                      <Fila key={e.id}>
                        <Td>
                          <Link to={`${config.ruta}/${e.id}`} className="block rounded-md hover:underline">
                            <Principal
                              titulo={
                                <>
                                  {e.nombre}
                                  {esServidor(e) && <ServidorBadge className="ml-1.5 align-middle" />}
                                </>
                              }
                              detalle={[`N.º ${e.numero_inventario}`, !detalle.columna.esUbicacion && ubicacion(e)].filter(Boolean).join(' · ')}
                            />
                          </Link>
                        </Td>
                        <Td>{detalle.columna.celda(e)}</Td>
                        <Td className="text-right text-xs whitespace-nowrap text-muted">{fechaMedia(e.created_at)}</Td>
                      </Fila>
                    ))}
                  </tbody>
                </Tabla>
              </Card>

              <Card>
                <CardHeader icono="location_on" titulo={detalle.porArea} contador={areas.length} />
                <ul className="px-5 pb-4">
                  {areas.slice(0, AREAS_VISIBLES).map(({ area, cantidad }) => (
                    <li key={area} className="border-t border-line-soft first:border-t-0">
                      <Link
                        to={`${config.ruta}?area=${encodeURIComponent(area)}`}
                        className="flex items-center justify-between gap-3 rounded-lg py-2.5 text-sm text-title hover:underline"
                      >
                        <span className="truncate font-semibold">{area}</span>
                        <span className="rounded-full bg-soft px-2 py-0.5 text-xs font-semibold tabular-nums">{cantidad}</span>
                      </Link>
                    </li>
                  ))}
                </ul>
                {areas.length > AREAS_VISIBLES && (
                  <p className="border-t border-line-soft px-5 py-3 text-xs text-muted">
                    y {areas.length - AREAS_VISIBLES} áreas más. Filtralas desde el listado de {pluralMin(config)}.
                  </p>
                )}
              </Card>
            </div>
          </>
        ) : (
          <Card>
            <Vacio
              icono={config.icono}
              titulo={detalle.vacio}
              accion={
                puedeEditar && (
                  <Button as={Link} to={`${config.ruta}/nuevo`} icono="add">
                    {config.nueva}
                  </Button>
                )
              }
            >
              {detalle.vacioAyuda}
            </Vacio>
          </Card>
        )}

        {/* El año cuenta todo lo cargado: se ve aunque ya no quede ninguno de alta. */}
        {delTipo.length > 0 && (
          <Card>
            <CardHeader
              icono="bar_chart"
              titulo={detalle.anio}
              contador={cargadosEnElAnio}
              acciones={
                <Segmented
                  etiqueta="Forma de ver los datos"
                  valor={vista}
                  onCambiar={setVista}
                  opciones={[
                    { valor: 'grafico', etiqueta: 'Gráfico' },
                    { valor: 'tabla', etiqueta: 'Tabla' },
                  ]}
                />
              }
            />
            <div className="px-5 pb-5">
              <GraficoMensual datos={meses} vista={vista} unidad={detalle.unidad} titulo={detalle.anioTitulo} />
            </div>
          </Card>
        )}
      </div>

      {tipo === 'impresora' && (
        <section aria-labelledby="toner-semestre" className="flex flex-col gap-5">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 id="toner-semestre" className="text-base font-black text-title">
              Tóner · últimos 6 meses
            </h2>
            <Button as={Link} to="/toner/estadisticas" variante="contorno" forma="esquinas" tamano="sm" iconoFinal="arrow_forward">
              Ver estadísticas
            </Button>
          </div>
          <IndicadoresToner totales={estadisticasToner.totales} />
          <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <RankingModelos
              titulo="Modelos de mayor rendimiento"
              icono="speed"
              modelos={estadisticasToner.modelos}
              valorDe={(m) => m.rendimiento}
              formato={(v) => `${numero(v)} páginas`}
              columna="Páginas por unidad"
              vacio="Todavía no se reemplazó ningún tóner en este período."
            />
            <RankingModelos
              titulo="Mejor costo por página"
              icono="payments"
              modelos={estadisticasToner.modelos}
              valorDe={(m) => m.costo_por_pagina}
              formato={(v) => moneda(v)}
              columna="Costo por página"
              orden={1}
              vacio="Hace falta un tóner reemplazado y una compra para calcular el costo."
            />
          </div>
          <RequierenReposicion modelos={estadisticasToner.reposicion} onComprar={(m) => setCompra({ abierta: true, toner: m })} />
          <ModalCompra
            abierto={compra.abierta}
            onCerrar={() => setCompra((c) => ({ ...c, abierta: false }))}
            toner={compra.toner}
            onGuardado={(t, cantidad) => {
              toast.exito(`Se registró la compra de ${cantidad} de ${t.marca} ${t.modelo}.`)
              setCompra((c) => ({ ...c, abierta: false }))
            }}
          />
        </section>
      )}
    </div>
  )
}
