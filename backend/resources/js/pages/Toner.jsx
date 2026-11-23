import { usePage } from '@inertiajs/react'
import { useMemo, useState } from 'react'
import { ModalMovimiento, ModalToner } from '@/components/toner/ModalesToner'
import Badge from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Buscador } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import { MenuFila } from '@/components/ui/Menu'
import { Confirmar } from '@/components/ui/Modal'
import Paginacion from '@/components/ui/Paginacion'
import Segmented from '@/components/ui/Segmented'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { POR_PAGINA } from '@/config'
import { usePagina, useToast } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { estaBajo } from '@/lib/toner'
import { cn, coincide } from '@/lib/utils'
import { tonerApi } from '@/services/toner'

const FILTROS = { q: '', estado: 'todos' }

/** Tóner: stock con mínimo, entradas y salidas, y aviso cuando queda por debajo del mínimo. */
export default function Toner() {
  usePagina({ titulo: 'Tóner', subtitulo: 'Stock de tóner y en qué impresoras se usa' })
  const toast = useToast()
  const { toners: datos } = usePage().props
  const [f, setFiltro] = useFiltros(FILTROS)
  const [edicion, setEdicion] = useState({ abierta: false, toner: null })
  const [movimiento, setMovimiento] = useState({ abierta: false, toner: null, tipo: 'entrada' })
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

  const nuevo = (
    <Button icono="add" forma="esquinas" onClick={() => setEdicion({ abierta: true, toner: null })}>
      Nuevo tóner
    </Button>
  )

  return (
    <Card>
      <CardHeader icono="inventory_2" titulo="Tóner" contador={items.length} acciones={nuevo} />

      {items.length === 0 ? (
        <Vacio icono="inventory_2" titulo="Todavía no cargaste tóner" accion={nuevo}>
          Cargá cada modelo con su cantidad y el mínimo que querés tener.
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
                  <Th className="text-right">Mínimo</Th>
                  <Th>
                    <span className="sr-only">Acciones</span>
                  </Th>
                </tr>
              </thead>
              <tbody>
                {pagina.map((t) => (
                  <Fila key={t.id}>
                    <Td>
                      <Principal
                        titulo={`${t.marca} ${t.modelo}`}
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
                          {t.cantidad}
                        </span>
                      </div>
                    </Td>
                    <Td className="text-right tabular-nums">{t.minimo}</Td>
                    <Td>
                      <div className="flex items-center justify-end gap-2">
                        <Button
                          variante="contorno"
                          forma="esquinas"
                          tamano="sm"
                          icono="remove"
                          disabled={t.cantidad === 0}
                          onClick={() => setMovimiento({ abierta: true, toner: t, tipo: 'salida' })}
                          aria-label={`Registrar salida de ${t.marca} ${t.modelo}`}
                        >
                          Salida
                        </Button>
                        <Button
                          variante="contorno"
                          forma="esquinas"
                          tamano="sm"
                          icono="add"
                          onClick={() => setMovimiento({ abierta: true, toner: t, tipo: 'entrada' })}
                          aria-label={`Registrar entrada de ${t.marca} ${t.modelo}`}
                        >
                          Entrada
                        </Button>
                        <MenuFila
                          etiqueta={`Más acciones de ${t.marca} ${t.modelo}`}
                          items={[
                            { etiqueta: 'Editar', icono: 'edit', onClick: () => setEdicion({ abierta: true, toner: t }) },
                            'separador',
                            { etiqueta: 'Eliminar', icono: 'delete', peligro: true, onClick: () => setAEliminar(t) },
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

      <ModalMovimiento
        abierto={movimiento.abierta}
        onCerrar={() => setMovimiento((m) => ({ ...m, abierta: false }))}
        toner={movimiento.toner}
        tipo={movimiento.tipo}
        onGuardado={(guardado, cantidad) => {
          const nombre = `${guardado.marca} ${guardado.modelo}`
          if (movimiento.tipo === 'salida' && estaBajo(guardado)) {
            toast.aviso(`Salida registrada. Quedan ${guardado.cantidad} de ${nombre}, por debajo del mínimo.`)
          } else {
            toast.exito(
              movimiento.tipo === 'salida'
                ? `Se registró la salida de ${cantidad} de ${nombre}.`
                : `Se registró la entrada de ${cantidad} de ${nombre}.`,
            )
          }
          setMovimiento((m) => ({ ...m, abierta: false }))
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
        Vas a eliminar <strong className="font-semibold text-title">{aEliminar?.marca} {aEliminar?.modelo}</strong> y su
        stock. No se puede deshacer.
      </Confirmar>
    </Card>
  )
}
