import { router, usePage } from '@inertiajs/react'
import { useMemo, useState } from 'react'
import GraficoMensual from '@/components/GraficoMensual'
import IndicadoresToner from '@/components/toner/IndicadoresToner'
import { ModalCompra } from '@/components/toner/ModalesToner'
import RankingModelos from '@/components/toner/RankingModelos'
import RequierenReposicion from '@/components/toner/RequierenReposicion'
import Button from '@/components/ui/Button'
import { Input } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Segmented from '@/components/ui/Segmented'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { usePagina, useToast } from '@/hooks/contexto'
import { fechaMedia, hoyISO } from '@/lib/fechas'
import { moneda, numero } from '@/lib/numeros'

const SIN_DATOS = <span className="text-xs text-muted">Sin datos</span>

/** «2026-07» → 1 de julio de 2026, para el gráfico por mes. */
const mesDe = (clave) => {
  const [a, m] = clave.split('-').map(Number)
  return new Date(a, m - 1, 1)
}

/** Consumo, rendimiento, costo por página y reposición de tóner en un período (/toner/estadisticas). */
export default function Estadisticas() {
  usePagina({
    titulo: 'Estadísticas de tóner',
    subtitulo: 'Consumo, rendimiento y qué conviene comprar',
    volver: '/toner',
  })
  const toast = useToast()
  const { estadisticas: e } = usePage().props
  const [desde, setDesde] = useState(e.desde)
  const [hasta, setHasta] = useState(e.hasta)
  const [vistaMes, setVistaMes] = useState('grafico')
  const [compra, setCompra] = useState({ abierta: false, toner: null })

  const rangoInvalido = Boolean(desde && hasta && desde > hasta)
  const esPorDefecto = !desde && !hasta
  const meses = useMemo(() => e.por_mes.map((m) => ({ fecha: mesDe(m.mes), valor: m.valor })), [e.por_mes])

  // Se pide solo cuando el rango es válido; si falta una fecha, el servidor usa la que corresponde.
  const pedir = (nuevoDesde, nuevoHasta) => {
    if (nuevoDesde && nuevoHasta && nuevoDesde > nuevoHasta) return
    router.get(
      '/toner/estadisticas',
      { desde: nuevoDesde || undefined, hasta: nuevoHasta || undefined },
      { preserveState: true, preserveScroll: true, replace: true, only: ['estadisticas'] },
    )
  }
  const cambiar = (campo, valor) => {
    const nuevo = { desde, hasta, [campo]: valor }
    setDesde(nuevo.desde)
    setHasta(nuevo.hasta)
    pedir(nuevo.desde, nuevo.hasta)
  }
  const restablecer = () => {
    setDesde('')
    setHasta('')
    pedir('', '')
  }

  const fecha = (campo, etiqueta, valor, limites) => (
    <label className="flex items-center gap-2 text-sm font-semibold text-title">
      {etiqueta}
      <Input
        type="date"
        value={valor}
        {...limites}
        onChange={(ev) => cambiar(campo, ev.target.value)}
        invalido={rangoInvalido}
        aria-invalid={rangoInvalido || undefined}
        className="h-10 w-auto py-0 font-normal"
      />
    </label>
  )

  return (
    <div className="flex flex-col gap-5">
      <Card>
        <div className="flex flex-wrap items-center gap-x-4 gap-y-3 px-5 py-4">
          <div role="group" aria-label="Período" className="flex flex-wrap items-center gap-x-3 gap-y-2">
            {fecha('desde', 'Desde', desde, { max: hasta || hoyISO() })}
            {fecha('hasta', 'Hasta', hasta, { min: desde || undefined, max: hoyISO() })}
          </div>
          <Button variante="contorno" forma="esquinas" icono="restart_alt" onClick={restablecer} disabled={esPorDefecto && !rangoInvalido}>
            Últimos 6 meses
          </Button>
          <p className="text-sm text-muted lg:ml-auto" role="status">
            {rangoInvalido
              ? `«Hasta» (${fechaMedia(hasta)}) es anterior a «Desde» (${fechaMedia(desde)}). Corregí una de las dos.`
              : `Mostrando del ${fechaMedia(e.desde)} al ${fechaMedia(e.hasta)}.`}
          </p>
        </div>
      </Card>

      <IndicadoresToner totales={e.totales} />

      <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <RankingModelos
          titulo="Modelos de mayor rendimiento"
          icono="speed"
          modelos={e.modelos}
          valorDe={(m) => m.rendimiento}
          formato={(v) => `${numero(v)} páginas`}
          columna="Páginas por unidad"
          vacio="Todavía no se reemplazó ningún tóner en este período."
        />
        <RankingModelos
          titulo="Mejor costo por página"
          icono="payments"
          modelos={e.modelos}
          valorDe={(m) => m.costo_por_pagina}
          formato={(v) => moneda(v)}
          columna="Costo por página"
          orden={1}
          vacio="Hace falta un tóner reemplazado y una compra para calcular el costo."
        />
      </div>

      <Card>
        <CardHeader
          icono="bar_chart"
          titulo="Consumo por mes"
          contador={e.totales.consumidos}
          acciones={
            <Segmented
              etiqueta="Forma de ver el consumo por mes"
              valor={vistaMes}
              onCambiar={setVistaMes}
              opciones={[
                { valor: 'grafico', etiqueta: 'Gráfico' },
                { valor: 'tabla', etiqueta: 'Tabla' },
              ]}
            />
          }
        />
        <div className="px-5 pb-5">
          <GraficoMensual datos={meses} vista={vistaMes} unidad={['tóner', 'tóner']} titulo="Tóner instalados por mes" />
        </div>
      </Card>

      <Card>
        <CardHeader icono="inventory_2" titulo="Por modelo" contador={e.modelos.length} />
        {e.modelos.length === 0 ? (
          <Vacio icono="inventory_2" titulo="Todavía no cargaste tóner">
            Cargá los modelos desde la pestaña Tóner.
          </Vacio>
        ) : (
          <Tabla etiqueta="Estadísticas por modelo de tóner">
            <thead>
              <tr>
                <Th>Tóner</Th>
                <Th className="text-right">Consumidos</Th>
                <Th className="text-right">Páginas</Th>
                <Th className="text-right">Rendimiento promedio</Th>
                <Th className="text-right">Costo por página</Th>
                <Th className="text-right">Stock</Th>
                <Th className="text-right">Mínimo</Th>
                <Th className="text-right">Compra sugerida</Th>
              </tr>
            </thead>
            <tbody>
              {e.modelos.map((m) => (
                <Fila key={m.id}>
                  <Td>
                    <Principal titulo={`${m.marca} ${m.modelo}`} detalle={m.precio !== null ? `Último precio ${moneda(m.precio)}` : 'Sin compras'} />
                  </Td>
                  <Td className="text-right tabular-nums">{numero(m.consumidos)}</Td>
                  <Td className="text-right tabular-nums">{m.reemplazados ? numero(m.paginas) : SIN_DATOS}</Td>
                  <Td className="text-right tabular-nums">{m.rendimiento !== null ? numero(m.rendimiento) : SIN_DATOS}</Td>
                  <Td className="text-right whitespace-nowrap tabular-nums">{m.costo_por_pagina !== null ? moneda(m.costo_por_pagina) : SIN_DATOS}</Td>
                  <Td className="text-right tabular-nums">{numero(m.stock)}</Td>
                  <Td className="text-right tabular-nums">{numero(m.minimo)}</Td>
                  <Td className="text-right font-black text-title tabular-nums">{numero(m.sugerida)}</Td>
                </Fila>
              ))}
            </tbody>
          </Tabla>
        )}
        <p className="border-t border-line-soft px-5 py-3 text-xs text-muted">
          Compra sugerida: lo que se consumiría en 6 meses al ritmo del período, más el mínimo, menos el stock.
        </p>
      </Card>

      <RequierenReposicion modelos={e.reposicion} onComprar={(m) => setCompra({ abierta: true, toner: m })} />

      <ModalCompra
        abierto={compra.abierta}
        onCerrar={() => setCompra((c) => ({ ...c, abierta: false }))}
        toner={compra.toner}
        onGuardado={(t, cantidad) => {
          toast.exito(`Se registró la compra de ${cantidad} de ${t.marca} ${t.modelo}.`)
          setCompra((c) => ({ ...c, abierta: false }))
        }}
      />
    </div>
  )
}
