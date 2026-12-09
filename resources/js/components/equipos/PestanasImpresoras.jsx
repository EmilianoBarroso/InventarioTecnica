import Pestanas from '@/components/ui/Pestanas'
import { useNavigate } from '@/lib/navegacion'

const RUTAS = { impresoras: '/impresoras', toner: '/toner' }

/** Las dos pestañas de arriba, «Impresoras · Tóner»: cambiar de una a otra navega entre /impresoras y /toner. */
export default function PestanasImpresoras({ activa, cantidadImpresoras, cantidadToner, acciones }) {
  const navigate = useNavigate()
  return (
    <Pestanas
      etiqueta="Impresoras y tóner"
      valor={activa}
      onCambiar={(valor) => valor !== activa && navigate(RUTAS[valor])}
      acciones={acciones}
      opciones={[
        { valor: 'impresoras', etiqueta: 'Impresoras', icono: 'print', cantidad: cantidadImpresoras },
        { valor: 'toner', etiqueta: 'Tóner', icono: 'inventory_2', cantidad: cantidadToner },
      ]}
    />
  )
}
