import { router, usePage } from '@inertiajs/react'
import { useRef } from 'react'
import EvolucionToner from '@/components/toner/EvolucionToner'
import IndicadoresToner from '@/components/toner/IndicadoresToner'
import RankingModelos from '@/components/toner/RankingModelos'
import Button, { IconButton } from '@/components/ui/Button'
import { Select } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Segmented from '@/components/ui/Segmented'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { usePagina } from '@/hooks/contexto'
import { ubicacion } from '@/lib/equipo'
import { etiquetaPeriodo } from '@/lib/fechas'
import { dias, numero } from '@/lib/numeros'

const SIN_DATOS = <span className="text-xs whitespace-nowrap text-muted">Sin datos</span>

const PERIODOS = [
  { valor: 'semanal', etiqueta: 'Semanal' },
  { valor: 'mensual', etiqueta: 'Mensual' },
  { valor: 'seis_meses', etiqueta: 'Últimos 6 meses' },
]

const SUBTITULOS = {
  semanal: 'Tóner reemplazados por día',
  mensual: 'Tóner reemplazados por semana',
  seis_meses: 'Tóner reemplazados por mes',
}

/** Consumo y rendimiento de tóner por semana, mes o seis meses, de todos o de un modelo (/toner/estadisticas). */
export default function Estadisticas() {
  usePagina({
    titulo: 'Estadísticas de tóner',
    subtitulo: 'Consumo y rendimiento de tóner',
    volver: '/toner',
  })
  const { estadisticas: e, modelos } = usePage().props
  const { periodo, filtros } = e
  const esActual = periodo.siguiente === null
  // El día de referencia se mantiene al cambiar de período o de modelo; en el actual es hoy (sin `fecha`).
  const referencia = esActual ? undefined : periodo.hasta

  // Lo ya pedido y sin respuesta: un segundo cambio lo conserva (si no, se perdería el modelo recién elegido).
  const pendiente = useRef(null)
  const pedir = (cambios) => {
    const consulta = { periodo: periodo.tipo, fecha: referencia, toner: filtros.toner_id ?? undefined, ...pendiente.current, ...cambios }
    pendiente.current = consulta
    router.get('/toner/estadisticas', consulta, {
      preserveState: true,
      preserveScroll: true,
      replace: true,
      only: ['estadisticas'],
      onFinish: () => {
        if (pendiente.current === consulta) pendiente.current = null
      },
    })
  }

  return (
    <div className="flex flex-col gap-5">
      <Card>
        <div className="flex flex-wrap items-center gap-3 px-5 py-4">
          <Select
            compacto
            aria-label="Modelo de tóner"
            value={filtros.toner_id ? String(filtros.toner_id) : ''}
            onChange={(ev) => pedir({ toner: ev.target.value || undefined })}
            className="w-72 max-w-full"
            opciones={[
              { valor: '', etiqueta: 'Todos los modelos' },
              ...modelos.map((m) => ({ valor: String(m.id), etiqueta: `${m.marca} ${m.modelo}` })),
            ]}
          />
          <div className="max-w-full lg:ml-auto">
            <Segmented etiqueta="Período" valor={periodo.tipo} onCambiar={(tipo) => pedir({ periodo: tipo })} opciones={PERIODOS} />
          </div>
        </div>
        <div className="flex flex-wrap items-center justify-center gap-2 border-t border-line-soft px-5 py-3">
          <IconButton icono="chevron_left" etiqueta="Período anterior" onClick={() => pedir({ fecha: periodo.anterior })} />
          <p className="min-w-0 text-center text-sm font-black text-title sm:min-w-80" role="status">
            {etiquetaPeriodo(periodo)}
          </p>
          <IconButton
            icono="chevron_right"
            etiqueta="Período siguiente"
            onClick={() => pedir({ fecha: periodo.siguiente })}
            disabled={esActual}
            className="disabled:cursor-not-allowed disabled:opacity-35"
          />
          {!esActual && (
            <Button variante="contorno" forma="esquinas" tamano="sm" icono="today" onClick={() => pedir({ fecha: undefined })}>
              Ir al actual
            </Button>
          )}
        </div>
      </Card>

      <IndicadoresToner totales={e.totales} />

      <EvolucionToner
        titulo="Evolución del consumo"
        subtitulo={SUBTITULOS[periodo.tipo]}
        tipo={periodo.tipo}
        serie={e.serie}
        total={e.totales.reemplazados}
      />

      {/* Con un solo modelo no hay con qué comparar. */}
      {!filtros.toner_id && (
        <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
          <RankingModelos
            titulo="Modelos de mayor rendimiento"
            icono="speed"
            modelos={e.modelos}
            valorDe={(m) => m.promedio}
            formato={(v) => `${numero(v)} páginas`}
            columna="Páginas por unidad"
            vacio="Todavía no se reemplazó ningún tóner con registros completos en este período."
          />
          <RankingModelos
            titulo="Modelos más consumidos"
            icono="inventory_2"
            modelos={e.modelos}
            valorDe={(m) => m.reemplazados || null}
            formato={(v) => `${numero(v)} ${v === 1 ? 'unidad' : 'unidades'}`}
            columna="Unidades reemplazadas"
            vacio="Todavía no se reemplazó ningún tóner en este período."
          />
        </div>
      )}

      <PorImpresora impresoras={e.impresoras} />
      <PorModelo modelos={e.modelos} />
    </div>
  )
}

function PorImpresora({ impresoras }) {
  return (
    <Card>
      <CardHeader icono="print" titulo="Consumo por impresora" contador={impresoras.length} />
      {impresoras.length === 0 ? (
        <Vacio icono="print" titulo="Sin datos">
          Ninguna impresora reemplazó tóner en este período.
        </Vacio>
      ) : (
        <Tabla etiqueta="Consumo de tóner por impresora">
          <thead>
            <tr>
              <Th>Impresora</Th>
              <Th>Área</Th>
              <Th className="text-right">Tóner reemplazados</Th>
              <Th className="text-right">Páginas impresas</Th>
            </tr>
          </thead>
          <tbody>
            {impresoras.map((i) => (
              <Fila key={i.numero ?? i.impresora}>
                <Td>
                  <Principal titulo={i.impresora} detalle={i.numero ? `N.º ${i.numero}` : 'Impresora eliminada'} />
                </Td>
                <Td>{ubicacion(i) || SIN_DATOS}</Td>
                <Td className="text-right font-semibold text-title tabular-nums">{numero(i.reemplazados)}</Td>
                <Td className="text-right tabular-nums">{i.completos ? numero(i.paginas) : SIN_DATOS}</Td>
              </Fila>
            ))}
          </tbody>
        </Tabla>
      )}
    </Card>
  )
}

function PorModelo({ modelos }) {
  return (
    <Card>
      <CardHeader icono="inventory_2" titulo="Por modelo" contador={modelos.length} />
      {modelos.length === 0 ? (
        <Vacio icono="inventory_2" titulo="Todavía no cargaste tóner">
          Cargá los modelos desde la pestaña Tóner.
        </Vacio>
      ) : (
        <Tabla etiqueta="Estadísticas por modelo de tóner">
          <thead>
            <tr>
              <Th>Modelo</Th>
              <Th className="text-right">Reemplazadas</Th>
              <Th className="text-right">Páginas impresas</Th>
              <Th className="text-right">
                Con datos para
                <br />
                el promedio
              </Th>
              <Th className="text-right">
                Promedio
                <br />
                por unidad
              </Th>
              <Th className="text-right">
                Duración
                <br />
                promedio
              </Th>
            </tr>
          </thead>
          <tbody>
            {modelos.map((m) => (
              <Fila key={m.id}>
                <Td className="font-semibold whitespace-nowrap text-title">
                  {m.marca} {m.modelo}
                </Td>
                <Td className="text-right tabular-nums">{numero(m.reemplazados)}</Td>
                <Td className="text-right tabular-nums">{m.completos ? numero(m.paginas) : SIN_DATOS}</Td>
                <Td className="text-right tabular-nums">{numero(m.completos)}</Td>
                <Td className="text-right tabular-nums">{m.promedio === null ? SIN_DATOS : <span className="font-semibold text-title">{numero(m.promedio)}</span>}</Td>
                <Td className="text-right whitespace-nowrap tabular-nums">{m.duracion === null ? SIN_DATOS : dias(m.duracion)}</Td>
              </Fila>
            ))}
          </tbody>
        </Tabla>
      )}
    </Card>
  )
}
