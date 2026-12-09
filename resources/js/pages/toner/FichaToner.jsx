import { usePage } from '@inertiajs/react'
import { useMemo, useState } from 'react'
import ModalInstalarToner from '@/components/toner/ModalInstalarToner'
import { ModalCompra, ModalToner } from '@/components/toner/ModalesToner'
import Badge from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Card, CardHeader, Datos } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import { Confirmar } from '@/components/ui/Modal'
import Paginacion from '@/components/ui/Paginacion'
import Pestanas from '@/components/ui/Pestanas'
import { Fila, Tabla, Td, Th } from '@/components/ui/Tabla'
import { POR_PAGINA } from '@/config'
import { usePagina, useToast } from '@/hooks/contexto'
import { paginar } from '@/hooks/useFiltros'
import { fechaCorta } from '@/lib/fechas'
import { Link } from '@/lib/navegacion'
import { moneda, numero } from '@/lib/numeros'
import { estaBajo } from '@/lib/toner'
import { tonerApi } from '@/services/toner'

/** Ficha de un modelo de tóner: sus datos, sus compras y sus instalaciones. */
export default function FichaToner({ toner, compras, utilizaciones, impresoras }) {
  usePagina({
    titulo: `${toner.marca} ${toner.modelo}`,
    subtitulo: 'Stock, compras e instalaciones de este tóner',
    volver: '/toner',
  })
  const toast = useToast()
  const administrador = Boolean(usePage().props.auth.user?.administrador)
  const [pestana, setPestana] = useState('compras')
  const [pagina, setPagina] = useState(1)
  const [edicion, setEdicion] = useState(false)
  const [comprando, setComprando] = useState(false)
  const [instalando, setInstalando] = useState(false)
  const [aEliminar, setAEliminar] = useState(null)
  const [eliminando, setEliminando] = useState(false)

  const bajo = estaBajo(toner)
  const lista = pestana === 'compras' ? compras : utilizaciones
  const { items, pagina: actual, total } = useMemo(() => paginar(lista, pagina, POR_PAGINA), [lista, pagina])

  const eliminarCompra = async () => {
    setEliminando(true)
    try {
      await tonerApi.eliminarCompra(aEliminar.id)
      toast.exito('Se eliminó la compra.')
      setAEliminar(null)
    } catch (e) {
      setAEliminar(null)
      toast.error(e.message || 'No se pudo eliminar la compra.')
    } finally {
      setEliminando(false)
    }
  }

  return (
    <div className="flex flex-col gap-5">
      <Card>
        <CardHeader
          icono="inventory_2"
          titulo="Datos del tóner"
          acciones={
            <>
              <Button variante="contorno" forma="esquinas" icono="edit" onClick={() => setEdicion(true)}>
                Editar
              </Button>
              <Button variante="contorno" forma="esquinas" icono="print" disabled={toner.cantidad === 0 || impresoras.length === 0} onClick={() => setInstalando(true)}>
                Instalar
              </Button>
              <Button forma="esquinas" icono="add" onClick={() => setComprando(true)}>
                Registrar compra
              </Button>
            </>
          }
        />
        <div className="px-5 pb-5">
          <Datos
            className="sm:grid-cols-3"
            items={[
              {
                etiqueta: 'Stock',
                valor: (
                  <span className="flex items-center gap-2">
                    <span className="text-lg font-black tabular-nums">{numero(toner.cantidad)}</span>
                    {bajo && <Badge tono="peligro">Bajo el mínimo</Badge>}
                  </span>
                ),
              },
              { etiqueta: 'Mínimo', valor: numero(toner.minimo) },
              { etiqueta: 'Último precio', valor: toner.ultimo_precio === null ? 'Sin compras' : `${moneda(toner.ultimo_precio)} c/u` },
              { etiqueta: 'Stock inicial', valor: numero(toner.stock_inicial) },
              { etiqueta: 'Compradas', valor: numero(toner.compradas) },
              { etiqueta: 'Consumidas', valor: numero(toner.consumidas) },
              {
                etiqueta: 'Sirve en',
                ancho: true,
                valor: toner.usado_en.length ? (
                  <span className="flex flex-wrap gap-x-3 gap-y-1">
                    {toner.usado_en.map((i) => (
                      <Link key={i.id} to={`/impresoras/${i.id}`} className="rounded-md text-primary hover:underline dark:text-primary-bright">
                        {i.nombre}
                      </Link>
                    ))}
                  </span>
                ) : (
                  'Sin impresoras asignadas'
                ),
              },
            ]}
          />
        </div>
      </Card>

      <Card>
        <Pestanas
          etiqueta="Movimientos del tóner"
          valor={pestana}
          onCambiar={(v) => {
            setPestana(v)
            setPagina(1)
          }}
          opciones={[
            { valor: 'compras', etiqueta: 'Compras', icono: 'shopping_cart', cantidad: compras.length },
            { valor: 'instalaciones', etiqueta: 'Instalaciones', icono: 'print', cantidad: utilizaciones.length },
          ]}
        />

        {lista.length === 0 ? (
          <Vacio
            icono={pestana === 'compras' ? 'shopping_cart' : 'print'}
            titulo={pestana === 'compras' ? 'Todavía no hay compras' : 'Todavía no se instaló en ninguna impresora'}
          >
            {pestana === 'compras'
              ? 'Con «Registrar compra» queda la fecha, la cantidad y el precio.'
              : 'Con «Instalar» queda en qué impresora y con qué contador.'}
          </Vacio>
        ) : pestana === 'compras' ? (
          <Tabla etiqueta="Compras del tóner">
            <thead>
              <tr>
                <Th>Fecha</Th>
                <Th className="text-right">Cantidad</Th>
                <Th className="text-right">Precio unitario</Th>
                <Th className="text-right">Total</Th>
                <Th>Registró</Th>
                <Th>
                  <span className="sr-only">Acciones</span>
                </Th>
              </tr>
            </thead>
            <tbody>
              {items.map((c) => (
                <Fila key={c.id}>
                  <Td className="whitespace-nowrap">{fechaCorta(c.fecha)}</Td>
                  <Td className="text-right tabular-nums">{numero(c.cantidad)}</Td>
                  <Td className="text-right whitespace-nowrap tabular-nums">{moneda(c.precio_unitario)}</Td>
                  <Td className="text-right whitespace-nowrap tabular-nums">{moneda(c.total)}</Td>
                  <Td>{c.usuario}</Td>
                  <Td className="text-right">
                    {administrador && (
                      <Button variante="fantasmaPeligro" tamano="sm" icono="delete" onClick={() => setAEliminar(c)} aria-label={`Eliminar la compra del ${fechaCorta(c.fecha)}`}>
                        Eliminar
                      </Button>
                    )}
                  </Td>
                </Fila>
              ))}
            </tbody>
          </Tabla>
        ) : (
          <Tabla etiqueta="Instalaciones del tóner">
            <thead>
              <tr>
                <Th>Impresora</Th>
                <Th>Instalado</Th>
                <Th>Reemplazado</Th>
                <Th className="text-right">Páginas impresas</Th>
                <Th>Registró</Th>
              </tr>
            </thead>
            <tbody>
              {items.map((u) => (
                <Fila key={u.id}>
                  <Td>
                    {u.equipo_id ? (
                      <Link to={`/impresoras/${u.equipo_id}`} className="rounded-md font-semibold text-title hover:underline">
                        {u.impresora}
                      </Link>
                    ) : (
                      <span className="font-semibold text-title">{u.impresora}</span>
                    )}
                  </Td>
                  <Td className="whitespace-nowrap">
                    {fechaCorta(u.fecha_instalacion)} · {numero(u.contador_inicial)}
                  </Td>
                  <Td className="whitespace-nowrap">
                    {u.en_uso ? (
                      <Badge tono="exito">En uso</Badge>
                    ) : (
                      <>
                        {fechaCorta(u.fecha_reemplazo)} · {numero(u.contador_final)}
                      </>
                    )}
                  </Td>
                  <Td className="text-right tabular-nums">{u.en_uso ? '—' : numero(u.paginas)}</Td>
                  <Td>{u.usuario}</Td>
                </Fila>
              ))}
            </tbody>
          </Tabla>
        )}

        <Paginacion pagina={actual} total={total} porPagina={POR_PAGINA} onCambiar={setPagina} />
      </Card>

      <ModalToner
        abierto={edicion}
        onCerrar={() => setEdicion(false)}
        toner={toner}
        onGuardado={() => {
          toast.exito('Se guardó el tóner.')
          setEdicion(false)
        }}
      />
      <ModalCompra
        abierto={comprando}
        onCerrar={() => setComprando(false)}
        toner={toner}
        onGuardado={(t, cantidad) => {
          toast.exito(`Se registró la compra de ${cantidad} de ${t.marca} ${t.modelo}.`)
          setComprando(false)
        }}
      />
      <ModalInstalarToner
        abierto={instalando}
        onCerrar={() => setInstalando(false)}
        impresoras={impresoras}
        toners={[toner]}
        toner={toner}
        onGuardado={(impresora, t) => {
          toast.exito(`Se instaló ${t.marca} ${t.modelo} en «${impresora.nombre}».`)
          setInstalando(false)
        }}
      />
      <Confirmar
        abierto={Boolean(aEliminar)}
        onCerrar={() => !eliminando && setAEliminar(null)}
        onConfirmar={eliminarCompra}
        cargando={eliminando}
        titulo="Eliminar la compra"
        textoConfirmar="Eliminar"
        icono="delete"
      >
        Vas a eliminar la compra del <strong className="font-semibold text-title">{aEliminar && fechaCorta(aEliminar.fecha)}</strong> (
        {aEliminar && numero(aEliminar.cantidad)} unidades). El stock baja en esa cantidad. No se puede deshacer.
      </Confirmar>
    </div>
  )
}
