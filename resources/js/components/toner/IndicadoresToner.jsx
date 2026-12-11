import Indicador from '@/components/ui/Indicador'
import { dias, numero } from '@/lib/numeros'

/** Las cuatro cifras de arriba de las estadísticas de tóner (en la página y en el Tablero). */
export default function IndicadoresToner({ totales: t }) {
  return (
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
      <Indicador compacto numero={numero(t.reemplazados)} etiqueta="Unidades reemplazadas" ayuda="En el período" icono="print" />
      <Indicador
        compacto
        numero={t.completos ? numero(t.paginas) : 'Sin datos'}
        etiqueta="Páginas impresas"
        ayuda="De las que tienen registros completos"
        icono="description"
      />
      <Indicador
        compacto
        numero={t.promedio === null ? 'Sin datos' : numero(t.promedio)}
        etiqueta="Promedio por unidad"
        ayuda={t.completos ? `Calculado con ${numero(t.completos)} de ${numero(t.reemplazados)} reemplazadas` : 'Sin registros completos'}
        icono="speed"
      />
      <Indicador
        compacto
        numero={t.duracion === null ? 'Sin datos' : dias(t.duracion)}
        etiqueta="Duración promedio"
        ayuda="Entre instalación y reemplazo"
        icono="calendar_month"
      />
    </div>
  )
}
