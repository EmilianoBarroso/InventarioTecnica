import Indicador from '@/components/ui/Indicador'
import { monedaEntera, numero } from '@/lib/numeros'

/** Las cinco cifras de arriba de las estadísticas de tóner (en la página y en el Tablero). */
export default function IndicadoresToner({ totales }) {
  return (
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
      <Indicador compacto numero={numero(totales.consumidos)} etiqueta="Tóner consumidos" ayuda="Instalados en el período" icono="print" />
      <Indicador compacto numero={numero(totales.paginas)} etiqueta="Páginas impresas" ayuda="De los tóner reemplazados" icono="description" />
      <Indicador
        compacto
        numero={numero(totales.rendimiento)}
        etiqueta="Rendimiento promedio"
        ayuda="Páginas por unidad"
        icono="speed"
      />
      <Indicador compacto numero={monedaEntera(totales.gasto)} etiqueta="Gasto en compras" ayuda="Unidades × precio unitario" />
      <Indicador
        compacto
        numero={numero(totales.para_reponer)}
        etiqueta="Para reponer"
        ayuda="Modelos con compra sugerida"
        icono="shopping_cart"
        tono={totales.para_reponer ? 'aviso' : 'neutro'}
      />
    </div>
  )
}
