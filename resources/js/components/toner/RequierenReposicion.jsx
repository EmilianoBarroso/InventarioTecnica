import Badge from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { usePermisos } from '@/hooks/contexto'
import { numero } from '@/lib/numeros'

/** Los modelos que conviene comprar: stock, mínimo y la compra sugerida, con «Registrar compra» en cada uno. */
export default function RequierenReposicion({ modelos, onComprar }) {
  // El visor solo consulta: ve qué conviene comprar, sin «Registrar compra».
  const { puedeEditar } = usePermisos()
  return (
    <Card>
      <CardHeader icono="shopping_cart" titulo="Requieren reposición" contador={modelos.length} />
      {modelos.length === 0 ? (
        <Vacio icono="check_circle" titulo="No hace falta comprar">
          Con el stock actual alcanza para el consumo del período y el mínimo de cada modelo.
        </Vacio>
      ) : (
        <Tabla etiqueta="Modelos que requieren reposición">
          <thead>
            <tr>
              <Th>Tóner</Th>
              <Th className="text-right">Stock</Th>
              <Th className="text-right">Mínimo</Th>
              <Th className="text-right">Compra sugerida</Th>
              <Th>
                <span className="sr-only">Acciones</span>
              </Th>
            </tr>
          </thead>
          <tbody>
            {modelos.map((m) => (
              <Fila key={m.id}>
                <Td>
                  <Principal titulo={`${m.marca} ${m.modelo}`} />
                </Td>
                <Td className="text-right">
                  <div className="flex items-center justify-end gap-2">
                    {m.bajo_minimo && <Badge tono="peligro">Bajo el mínimo</Badge>}
                    <span className="tabular-nums">{numero(m.stock)}</span>
                  </div>
                </Td>
                <Td className="text-right tabular-nums">{numero(m.minimo)}</Td>
                <Td className="text-right font-black text-title tabular-nums">{numero(m.sugerida)}</Td>
                <Td className="text-right">
                  {puedeEditar && (
                    <Button
                      variante="contorno"
                      forma="esquinas"
                      tamano="sm"
                      icono="add"
                      onClick={() => onComprar({ id: m.id, marca: m.marca, modelo: m.modelo, cantidad: m.stock, minimo: m.minimo, ultimo_precio: m.precio })}
                      aria-label={`Registrar compra de ${m.marca} ${m.modelo}`}
                    >
                      Registrar compra
                    </Button>
                  )}
                </Td>
              </Fila>
            ))}
          </tbody>
        </Tabla>
      )}
    </Card>
  )
}
