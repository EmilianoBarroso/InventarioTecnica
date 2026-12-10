import { useMemo, useState } from 'react'
import TablaUtilizacion from '@/components/toner/TablaUtilizacion'
import Button from '@/components/ui/Button'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Paginacion from '@/components/ui/Paginacion'
import { POR_PAGINA } from '@/config'
import { usePermisos } from '@/hooks/contexto'
import { paginar } from '@/hooks/useFiltros'
import { fechaCorta } from '@/lib/fechas'
import { Link } from '@/lib/navegacion'
import { numero } from '@/lib/numeros'

/** Tarjeta «Tóner» de la ficha de una impresora: el que tiene instalado y todos los que usó, con su rendimiento. */
export default function TonerImpresora({ utilizaciones, puedeCambiar, onCambiar }) {
  const [pagina, setPagina] = useState(1)
  // El visor solo consulta: no ve «Cambiar tóner».
  const { puedeEditar } = usePermisos()
  const actual = utilizaciones.find((u) => u.en_uso)
  const { items, pagina: paginaActual, total } = useMemo(() => paginar(utilizaciones, pagina, POR_PAGINA), [utilizaciones, pagina])

  return (
    <Card id="toner">
      <CardHeader
        icono="inventory_2"
        titulo="Tóner"
        contador={utilizaciones.length}
        nivel={3}
        acciones={
          puedeEditar && (
            <Button variante="contorno" forma="esquinas" icono="print" onClick={onCambiar} disabled={!puedeCambiar}>
              {actual ? 'Cambiar tóner' : 'Instalar tóner'}
            </Button>
          )
        }
      />
      {actual && (
        <p className="px-5 pb-4 text-sm text-body">
          Instalado:{' '}
          <Link to={`/toner/${actual.toner_id}`} className="rounded-md font-semibold text-title hover:underline">
            {actual.toner}
          </Link>{' '}
          desde el {fechaCorta(actual.fecha_instalacion)}, con {numero(actual.contador_inicial)} páginas en el contador.
        </p>
      )}
      {utilizaciones.length === 0 ? (
        <Vacio icono="inventory_2" titulo="Todavía no se registró ningún tóner" className="pt-2">
          {!puedeEditar
            ? 'Acá se ve cada tóner que se le instale, con su rendimiento.'
            : puedeCambiar
            ? 'Con «Instalar tóner» queda el modelo, la fecha y el contador, y se mide cuánto rinde cada uno.'
            : 'Cuando vuelva a estar de alta, podés registrar el tóner que se le instale.'}
        </Vacio>
      ) : (
        <>
          <TablaUtilizacion items={items} conToner etiqueta="Tóner de la impresora" />
          <Paginacion pagina={paginaActual} total={total} porPagina={POR_PAGINA} onCambiar={setPagina} />
        </>
      )}
    </Card>
  )
}
