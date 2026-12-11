import { useState } from 'react'
import GraficoMensual from '@/components/GraficoMensual'
import { Card, CardHeader } from '@/components/ui/Card'
import Segmented from '@/components/ui/Segmented'
import { diaCorto, diaLargo, fechaDe, rangoCorto, rangoLargo } from '@/lib/fechas'

// Cómo se rotulan los tramos de cada período; en «seis_meses» valen los del gráfico (por mes).
const TRAMOS = {
  semanal: { columna: 'Día', etiquetaCorta: (d) => diaCorto(d.desde), etiquetaLarga: (d) => diaLargo(d.desde) },
  mensual: { columna: 'Semana', etiquetaCorta: (d) => rangoCorto(d.desde, d.hasta), etiquetaLarga: (d) => rangoLargo(d.desde, d.hasta) },
  seis_meses: {},
}

/** Tóner reemplazados en cada tramo del período, con vista «Gráfico / Tabla» (en las estadísticas y en el Tablero). */
export default function EvolucionToner({ titulo, subtitulo, icono = 'bar_chart', tipo, serie, total }) {
  const [vista, setVista] = useState('grafico')
  const datos = serie.map((g) => ({ ...g, fecha: fechaDe(g.desde), valor: g.reemplazados }))

  return (
    <Card>
      <CardHeader
        icono={icono}
        titulo={titulo}
        contador={total}
        acciones={
          <Segmented
            etiqueta="Forma de ver el consumo"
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
        {subtitulo && <p className="mb-2 text-xs font-semibold text-muted">{subtitulo}</p>}
        <GraficoMensual datos={datos} vista={vista} unidad={['tóner', 'tóner']} titulo={subtitulo ?? titulo} {...TRAMOS[tipo]} />
      </div>
    </Card>
  )
}
