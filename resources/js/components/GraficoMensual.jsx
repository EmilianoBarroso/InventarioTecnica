import { useLayoutEffect, useRef, useState } from 'react'
import { nombreMesCorto, nombreMesLargo } from '@/lib/fechas'
import { cn } from '@/lib/utils'
import { Tabla, Td, Th } from './ui/Tabla'

const ALTO = 240
const MARGEN = { arriba: 24, derecha: 8, abajo: 28, izquierda: 32 }
const ANCHO_MAX_BARRA = 24
const RADIO = 4

/** Escala «linda»: tope y paso redondos (1, 2 o 5 × 10ⁿ) con 3–5 líneas. */
function escala(maximo) {
  if (maximo <= 0) return { tope: 4, paso: 1 }
  const crudo = maximo / 4
  const potencia = 10 ** Math.floor(Math.log10(crudo))
  const paso = [1, 2, 5, 10].map((m) => m * potencia).find((p) => p >= crudo)
  const pasoEntero = Math.max(1, Math.round(paso))
  return { tope: Math.ceil(maximo / pasoEntero) * pasoEntero, paso: pasoEntero }
}

/** Columna con 4 px de redondeo arriba y base recta. */
function columna(x, y, ancho, alto) {
  const r = Math.min(RADIO, alto, ancho / 2)
  const base = y + alto
  return `M${x},${base} L${x},${y + r} Q${x},${y} ${x + r},${y} L${x + ancho - r},${y} Q${x + ancho},${y} ${x + ancho},${y + r} L${x + ancho},${base} Z`
}

function useAncho() {
  const ref = useRef(null)
  const [ancho, setAncho] = useState(0)
  useLayoutEffect(() => {
    const el = ref.current
    if (!el) return
    const medir = () => setAncho(el.clientWidth)
    medir()
    const observador = new ResizeObserver(medir)
    observador.observe(el)
    return () => observador.disconnect()
  }, [])
  return [ref, ancho]
}

const porMesCorto = (d) => nombreMesCorto(d.fecha)
const porMesLargo = (d) => nombreMesLargo(d.fecha)

/**
 * Columnas por mes (una sola serie). Cada columna muestra su valor al pasar el mouse
 * o con el teclado; se rotulan solo la última y la máxima. Con `etiquetaCorta`, `etiquetaLarga` y `columna` los tramos
 * pueden ser otros (días o semanas): los rótulos reciben el dato entero.
 *
 * @param {{ fecha: Date, valor: number }[]} datos
 */
export default function GraficoMensual({
  datos,
  unidad = ['equipo', 'equipos'],
  vista = 'grafico',
  titulo,
  columna: tituloColumna = 'Mes',
  etiquetaCorta = porMesCorto,
  etiquetaLarga = porMesLargo,
}) {
  if (vista === 'tabla') {
    return (
      <Tabla etiqueta={titulo}>
        <thead>
          <tr>
            <Th>{tituloColumna}</Th>
            <Th className="text-right">{unidad[1]}</Th>
          </tr>
        </thead>
        <tbody>
          {datos.map((d) => (
            <tr key={d.fecha.toISOString()} className="border-t border-line-soft">
              <Td className="py-2.5">{etiquetaLarga(d)}</Td>
              <Td className="py-2.5 text-right font-semibold text-title tabular-nums">{d.valor}</Td>
            </tr>
          ))}
        </tbody>
      </Tabla>
    )
  }

  return <Columnas datos={datos} unidad={unidad} titulo={titulo} etiquetaCorta={etiquetaCorta} etiquetaLarga={etiquetaLarga} />
}

/**
 * El gráfico es un componente aparte para que se arme de cero cada vez que se vuelve a mostrar:
 * así mide el ancho de su contenedor nuevo (si compartiera hooks con la tabla, seguiría midiendo el viejo).
 */
function Columnas({ datos, unidad, titulo, etiquetaCorta, etiquetaLarga }) {
  const [contenedor, ancho] = useAncho()
  const [activo, setActivo] = useState(null)

  const etiquetaValor = (v) => `${v} ${v === 1 ? unidad[0] : unidad[1]}`

  const { tope, paso } = escala(Math.max(...datos.map((d) => d.valor)))
  const anchoPlot = Math.max(0, ancho - MARGEN.izquierda - MARGEN.derecha)
  const altoPlot = ALTO - MARGEN.arriba - MARGEN.abajo
  const banda = datos.length ? anchoPlot / datos.length : 0
  const anchoBarra = Math.min(ANCHO_MAX_BARRA, banda * 0.6)
  const y = (v) => MARGEN.arriba + altoPlot - (v / tope) * altoPlot
  const lineas = Array.from({ length: tope / paso + 1 }, (_, i) => i * paso)

  const maximo = Math.max(...datos.map((d) => d.valor))
  const indiceMax = datos.findIndex((d) => d.valor === maximo)
  const rotulados = new Set([datos.length - 1, maximo > 0 ? indiceMax : -1])

  const punto = activo !== null ? datos[activo] : null
  const centroActivo = activo !== null ? MARGEN.izquierda + banda * activo + banda / 2 : 0

  return (
    <div ref={contenedor} className="relative w-full" style={{ height: ALTO }}>
      {ancho > 0 && (
        <svg width={ancho} height={ALTO} role="group" aria-label={titulo} className="block overflow-visible">
          {/* Líneas guía: finas, sólidas y discretas */}
          {lineas.map((v) => (
            <g key={v}>
              <line
                x1={MARGEN.izquierda}
                x2={ancho - MARGEN.derecha}
                y1={y(v)}
                y2={y(v)}
                className="stroke-line-soft"
                strokeWidth={1}
                shapeRendering="crispEdges"
              />
              <text x={MARGEN.izquierda - 8} y={y(v)} dy="0.32em" textAnchor="end" className="fill-muted text-[11px]">
                {v}
              </text>
            </g>
          ))}

          {datos.map((d, i) => {
            const centro = MARGEN.izquierda + banda * i + banda / 2
            const alto = (d.valor / tope) * altoPlot
            const etiqueta = `${etiquetaLarga(d)}: ${etiquetaValor(d.valor)}`
            return (
              <g key={d.fecha.toISOString()}>
                {alto > 0 && (
                  <path
                    d={columna(centro - anchoBarra / 2, y(d.valor), anchoBarra, alto)}
                    className={cn('fill-chart transition-opacity', activo !== null && activo !== i && 'opacity-55')}
                  />
                )}
                {rotulados.has(i) && d.valor > 0 && (
                  <text x={centro} y={y(d.valor) - 6} textAnchor="middle" className="fill-title text-[11px] font-semibold">
                    {d.valor}
                  </text>
                )}
                <text
                  x={centro}
                  y={ALTO - 8}
                  textAnchor="middle"
                  className={cn('text-[11px]', i === datos.length - 1 ? 'fill-title font-semibold' : 'fill-muted')}
                >
                  {etiquetaCorta(d)}
                </text>
                {/* Zona de interacción: toda la banda, más grande que la barra */}
                <rect
                  x={centro - banda / 2}
                  y={MARGEN.arriba}
                  width={banda}
                  height={altoPlot}
                  fill="transparent"
                  tabIndex={0}
                  role="img"
                  aria-label={etiqueta}
                  className="cursor-default outline-none focus-visible:stroke-primary-light focus-visible:stroke-2 dark:focus-visible:stroke-secondary"
                  onPointerEnter={() => setActivo(i)}
                  onPointerLeave={() => setActivo(null)}
                  onFocus={() => setActivo(i)}
                  onBlur={() => setActivo(null)}
                />
              </g>
            )
          })}

          {/* Línea base */}
          <line
            x1={MARGEN.izquierda}
            x2={ancho - MARGEN.derecha}
            y1={y(0)}
            y2={y(0)}
            className="stroke-line"
            strokeWidth={1}
            shapeRendering="crispEdges"
          />
        </svg>
      )}

      {punto && (
        <div
          role="presentation"
          className="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-lg border border-line-soft bg-card px-3 py-2 text-center whitespace-nowrap shadow-[0_8px_20px_rgba(0,40,74,0.14)]"
          style={{
            left: Math.min(Math.max(centroActivo, 70), ancho - 70),
            top: y(punto.valor) - 10,
          }}
        >
          <p className="text-base leading-none font-black text-title tabular-nums">{punto.valor}</p>
          <p className="mt-1 text-xs text-muted">
            {punto.valor === 1 ? unidad[0] : unidad[1]} · {etiquetaLarga(punto)}
          </p>
        </div>
      )}
    </div>
  )
}
