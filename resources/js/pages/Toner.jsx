import { usePage } from '@inertiajs/react'
import { useMemo, useState } from 'react'
import PestanasImpresoras from '@/components/equipos/PestanasImpresoras'
import ModalInstalarToner from '@/components/toner/ModalInstalarToner'
import { ModalCompra, ModalToner } from '@/components/toner/ModalesToner'
import Badge from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Buscador } from '@/components/ui/Campos'
import { Card } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import { MenuFila } from '@/components/ui/Menu'
import { Confirmar } from '@/components/ui/Modal'
import Paginacion from '@/components/ui/Paginacion'
import Segmented from '@/components/ui/Segmented'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { POR_PAGINA } from '@/config'
import { usePagina, usePermisos, useToast } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { Link } from '@/lib/navegacion'
import { moneda, numero } from '@/lib/numeros'
import { estaBajo } from '@/lib/toner'
import { cn, coincide } from '@/lib/utils'
import { tonerApi } from '@/services/toner'

const FILTROS = { q: '', estado: 'todos' }

/** Tóner (pestaña de «Impresoras y tóner»): stock con compras y consumos, mínimo y último precio. */
export default function Toner() {
  usePagina({ titulo: 'Impresoras y tóner', subtitulo: 'Stock de tóner, sus compras y en qué impresoras se instala' })
  const toast = useToast()
  // El visor solo consulta: sin «Nuevo tóner», «Instalar», «Compra» ni ⋮ (si no queda ninguna opción).
  const { administrador, puedeEditar } = usePermisos()
  const { toners: datos, impresoras, cantidadImpresoras } = usePage().props
  const [f, setFiltro] = useFiltros(FILTROS)
  const [edicion, setEdicion] = useState({ abierta: false, toner: null })
  const [compra, setCompra] = useState({ abierta: false, toner: null })
  const [instalacion, setInstalacion] = useState({ abierta: false, toner: null })
  const [aEliminar, setAEliminar] = useState(null)
  const [eliminando, setEliminando] = useState(false)

  const items = useMemo(() => datos ?? [], [datos])
  const bajos = items.filter(estaBajo).length

  const filtrados = useMemo(
    () =>
      items.filter(
        (t) =>
          coincide(f.q, t.marca, t.modelo, ...t.usado_en.map((i) => i.nombre)) &&
          (f.estado === 'todos' || estaBajo(t)),
      ),
    [items, f.q, f.estado],
  )
  const { items: pagina, pagina: actual, total } = paginar(filtrados, f.pagina, POR_PAGINA)

  const eliminar = async () => {
    setEliminando(true)
    try {
      await tonerApi.eliminar(aEliminar.id)
      toast.exito(`Se eliminó «${aEliminar.marca} ${aEliminar.modelo}».`)
      setAEliminar(null)
    } catch (e) {
      setAEliminar(null)
      toast.error(e.message || 'No se pudo eliminar el tóner.')
    } finally {
      setEliminando(false)
    }
  }

  const nuevo = puedeEditar && (
    <Button icono="add" forma="esquinas" onClick={() => setEdicion({ abierta: true, toner: null })}>
      Nuevo tóner
    </Button>
  )
  const instalar = puedeEditar && (
    <Button
      variante="contorno"
      forma="esquinas"
      icono="print"
      onClick={() => setInstalacion({ abierta: true, toner: null })}
      disabled={items.length === 0 || impresoras.length === 0}
    >
      Instalar tóner
    </Button>
  )
  const acciones = (
    <>
      <Button as={Link} to="/toner/historial" variante="contorno" forma="esquinas" icono="history">
        Historial
      </Button>
      <Button as={Link} to="/toner/estadisticas" variante="contorno" forma="esquinas" icono="bar_chart">
        Estadísticas
      </Button>
      {instalar}
      {nuevo}
    </>
  )

  return (
    <Card>
      <PestanasImpresoras activa="toner" cantidadImpresoras={cantidadImpresoras} cantidadToner={items.length} acciones={acciones} />

      {items.length === 0 ? (
        <Vacio icono="inventory_2" titulo="Todavía no cargaste tóner" accion={nuevo}>
          {puedeEditar && 'Cargá cada modelo con su stock inicial y el mínimo que querés tener.'}
        </Vacio>
      ) : (
        <>
          <div className="flex flex-wrap items-center gap-3 px-5 pb-4">
            <Buscador
              value={f.q}
              onChange={(e) => setFiltro('q', e.target.value)}
              placeholder="Marca, modelo o impresora…"
              aria-label="Buscar tóner"
              className="min-w-56 flex-1 basis-64 lg:max-w-sm"
            />
            <Segmented
              etiqueta="Estado del stock"
              valor={f.estado}
              onCambiar={(v) => setFiltro('estado', v)}
              className="max-w-full lg:ml-auto"
              opciones={[
                { valor: 'todos', etiqueta: 'Todos' },
                { valor: 'bajo', etiqueta: 'Bajo el mínimo', cantidad: bajos },
              ]}
            />
          </div>

          {filtrados.length === 0 ? (
            <Vacio icono="search_off" titulo="Ningún tóner coincide">
              Probá con otra búsqueda o cambiá el filtro.
            </Vacio>
          ) : (
            <Tabla etiqueta="Stock de tóner">
              <thead>
                <tr>
                  <Th>Tóner</Th>
                  <Th className="text-right">Stock</Th>
                  <Th className="text-right">Compradas</Th>
                  <Th className="text-right">Consumidas</Th>
                  <Th className="text-right">Mínimo</Th>
                  <Th className="text-right">Último precio</Th>
                  <Th>
                    <span className="sr-only">Acciones</span>
                  </Th>
                </tr>
              </thead>
              <tbody>
                {pagina.map((t) => (
                  <Fila key={t.id} a={`/toner/${t.id}`}>
                    <Td>
                      <Principal
                        titulo={
                          <Link to={`/toner/${t.id}`} className="rounded-md hover:underline">
                            {t.marca} {t.modelo}
                          </Link>
                        }
                        detalle={
                          t.usado_en.length
                            ? `Sirve en: ${t.usado_en.map((i) => i.nombre).join(', ')}`
                            : 'Sin impresoras asignadas'
                        }
                      />
                    </Td>
                    <Td className="text-right">
                      <div className="flex items-center justify-end gap-2">
                        {estaBajo(t) && <Badge tono="peligro">Bajo el mínimo</Badge>}
                        <span
                          className={cn(
                            'text-base font-black tabular-nums',
                            estaBajo(t) ? 'text-peligro dark:text-[#f8a59d]' : 'text-title',
                          )}
                        >
                          {numero(t.cantidad)}
                        </span>
                      </div>
                    </Td>
                    <Td className="text-right tabular-nums">{numero(t.compradas)}</Td>
                    <Td className="text-right tabular-nums">{numero(t.consumidas)}</Td>
                    <Td className="text-right tabular-nums">{numero(t.minimo)}</Td>
                    <Td className="text-right whitespace-nowrap tabular-nums">{moneda(t.ultimo_precio)}</Td>
                    <Td>
                      <div className="flex items-center justify-end gap-2">
                        {puedeEditar && (
                          <>
                            <Button
                              variante="contorno"
                              forma="esquinas"
                              tamano="sm"
                              icono="add"
                              onClick={() => setCompra({ abierta: true, toner: t })}
                              aria-label={`Registrar compra de ${t.marca} ${t.modelo}`}
                            >
                              Compra
                            </Button>
                            <Button
                              variante="contorno"
                              forma="esquinas"
                              tamano="sm"
                              icono="print"
                              disabled={t.cantidad === 0 || impresoras.length === 0}
                              onClick={() => setInstalacion({ abierta: true, toner: t })}
                              aria-label={`Instalar ${t.marca} ${t.modelo} en una impresora`}
                            >
                              Instalar
                            </Button>
                          </>
                        )}
                        <MenuFila
                          etiqueta={`Más acciones de ${t.marca} ${t.modelo}`}
                          items={[
                            { etiqueta: 'Editar', icono: 'edit', oculto: !puedeEditar, onClick: () => setEdicion({ abierta: true, toner: t }) },
                            ...(administrador ? ['separador'] : []),
                            { etiqueta: 'Eliminar', icono: 'delete', peligro: true, oculto: !administrador, onClick: () => setAEliminar(t) },
                          ]}
                        />
                      </div>
                    </Td>
                  </Fila>
                ))}
              </tbody>
            </Tabla>
          )}

          <Paginacion pagina={actual} total={total} porPagina={POR_PAGINA} onCambiar={(p) => setFiltro('pagina', p)} />
        </>
      )}

      <ModalToner
        abierto={edicion.abierta}
        onCerrar={() => setEdicion((e) => ({ ...e, abierta: false }))}
        toner={edicion.toner}
        onGuardado={() => {
          toast.exito(edicion.toner ? 'Se guardó el tóner.' : 'Se agregó el tóner.')
          setEdicion({ abierta: false, toner: null })
        }}
      />

      <ModalCompra
        abierto={compra.abierta}
        onCerrar={() => setCompra((c) => ({ ...c, abierta: false }))}
        toner={compra.toner}
        onGuardado={(t, cantidad) => {
          toast.exito(`Se registró la compra de ${cantidad} de ${t.marca} ${t.modelo}.`)
          setCompra((c) => ({ ...c, abierta: false }))
        }}
      />

      <ModalInstalarToner
        abierto={instalacion.abierta}
        onCerrar={() => setInstalacion((i) => ({ ...i, abierta: false }))}
        impresoras={impresoras}
        toners={items}
        toner={instalacion.toner}
        onGuardado={(impresora, toner) => {
          toast.exito(`Se instaló ${toner.marca} ${toner.modelo} en «${impresora.nombre}».`)
          setInstalacion((i) => ({ ...i, abierta: false }))
        }}
      />

      <Confirmar
        abierto={Boolean(aEliminar)}
        onCerrar={() => !eliminando && setAEliminar(null)}
        onConfirmar={eliminar}
        cargando={eliminando}
        titulo="Eliminar el tóner"
        textoConfirmar="Eliminar"
        icono="delete"
      >
        Vas a eliminar <strong className="font-semibold text-title">{aEliminar?.marca} {aEliminar?.modelo}</strong>. Un
        tóner con compras o instalaciones registradas no se puede eliminar. No se puede deshacer.
      </Confirmar>
    </Card>
  )
}
