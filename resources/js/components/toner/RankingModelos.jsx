import { useState } from 'react'
import GraficoBarras from '@/components/GraficoBarras'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Segmented from '@/components/ui/Segmented'

const VISIBLES = 5

/**
 * Ranking de modelos en barras horizontales, con vista «Gráfico / Tabla». `valorDe(modelo)` devuelve el número a
 * graficar (o null si el modelo no tiene datos: no entra), `orden` es 1 de menor a mayor y -1 de mayor a menor.
 */
export default function RankingModelos({ titulo, icono, modelos, valorDe, formato, columna, orden = -1, vacio }) {
  const [vista, setVista] = useState('grafico')
  const datos = modelos
    .map((m) => ({ clave: m.id, etiqueta: `${m.marca} ${m.modelo}`, valor: valorDe(m) }))
    .filter((d) => d.valor !== null && d.valor !== undefined)
    .sort((a, b) => orden * (a.valor - b.valor) || a.etiqueta.localeCompare(b.etiqueta, 'es'))
    .slice(0, VISIBLES)
    .map((d) => ({ ...d, texto: formato(d.valor) }))

  return (
    <Card>
      <CardHeader
        icono={icono}
        titulo={titulo}
        acciones={
          datos.length > 0 && (
            <Segmented
              etiqueta="Forma de ver los datos"
              valor={vista}
              onCambiar={setVista}
              opciones={[
                { valor: 'grafico', etiqueta: 'Gráfico' },
                { valor: 'tabla', etiqueta: 'Tabla' },
              ]}
            />
          )
        }
      />
      {datos.length === 0 ? (
        <Vacio icono="bar_chart" titulo="Sin datos">
          {vacio}
        </Vacio>
      ) : (
        <div className="px-5 pb-5">
          <GraficoBarras datos={datos} columna={columna} titulo={titulo} vista={vista} />
        </div>
      )}
    </Card>
  )
}
