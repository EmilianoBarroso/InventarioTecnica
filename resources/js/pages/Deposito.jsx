import { usePage } from '@inertiajs/react'
import { useMemo, useState } from 'react'
import ConfirmarEliminacion from '@/components/equipos/ConfirmarEliminacion'
import ModalUbicacionDeposito from '@/components/equipos/ModalUbicacionDeposito'
import ModalVolverAlta from '@/components/equipos/ModalVolverAlta'
import Button from '@/components/ui/Button'
import { Buscador } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import { MenuFila } from '@/components/ui/Menu'
import Paginacion from '@/components/ui/Paginacion'
import Segmented from '@/components/ui/Segmented'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { POR_PAGINA } from '@/config'
import { usePagina, useToast } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { fechaCorta } from '@/lib/fechas'
import { Link, useNavigate } from '@/lib/navegacion'
import { configDe, LISTA_TIPOS, TIPOS } from '@/lib/tipos'
import { coincide, sugerir } from '@/lib/utils'

const FILTROS = { q: '', tipo: 'todos' }

const singular = (config) => config.singular.charAt(0).toUpperCase() + config.singular.slice(1)

/** «PC · N.º INF-0010», «Servidor · N.º SRV-0001» */
const detalle = (e) => `${singular(configDe(e.tipo, e))} · N.º ${e.numero_inventario}`

const ficha = (e) => `${TIPOS[e.tipo].ruta}/${e.id}`

const buscable = (e) => [e.nombre, e.numero_inventario, e.ip, e.interno, e.marca, e.modelo]

/** Una celda con un dato que puede faltar (en las bajas viejas): «Sin indicar», «Sin registrar». */
function Dato({ valor, falta }) {
  return (
    <div className="truncate" title={valor || falta}>
      {valor || <span className="text-muted italic">{falta}</span>}
    </div>
  )
}

/** En las bajas con motivo: «Motivo: …» y, debajo, la observación. */
function Observaciones({ equipo }) {
  const renglones = [equipo.motivo_baja && `Motivo: ${equipo.motivo_baja}`, equipo.observacion_baja].filter(Boolean)
  if (renglones.length === 0) return <span className="text-muted">—</span>
  return (
    <div className="min-w-0" title={renglones.join(' · ')}>
      <div className="truncate text-title">{renglones[0]}</div>
      {renglones[1] && <div className="mt-0.5 truncate text-xs text-muted">{renglones[1]}</div>}
    </div>
  )
}

/** Depósito: los equipos dados de baja de los cuatro tipos, guardados hasta que vuelvan al inventario. */
export default function Deposito() {
  usePagina({ titulo: 'Depósito', subtitulo: 'Equipos dados de baja, guardados hasta que vuelvan al inventario' })
  const toast = useToast()
  const navigate = useNavigate()
  const { equipos: datos, auth } = usePage().props
  const administrador = Boolean(auth.user?.administrador)
  // El visor solo consulta: sin «Dar de alta» ni ⋮ (el ⋮ no se dibuja si no le queda ninguna opción).
  const puedeEditar = Boolean(auth.user?.puedeEditar)
  const [f, setFiltro] = useFiltros(FILTROS)
  const [aDarDeAlta, setADarDeAlta] = useState(null)
  const [aCambiar, setACambiar] = useState(null)
  const [aEliminar, setAEliminar] = useState(null)

  const equipos = useMemo(() => datos ?? [], [datos])
  const tipo = TIPOS[f.tipo] ? f.tipo : 'todos'

  const filtrados = useMemo(
    () =>
      equipos.filter(
        (e) =>
          (tipo === 'todos' || e.tipo === tipo) &&
          coincide(f.q, ...buscable(e), e.ubicacion_deposito, e.motivo_baja, e.observacion_baja),
      ),
    [equipos, tipo, f.q],
  )

  // Mientras se escribe, se sugieren los equipos del Depósito; al elegir uno se abre su ficha.
  const sugerencias = useMemo(
    () =>
      sugerir(equipos, f.q, buscable, (e) => ({
        id: e.id,
        titulo: e.nombre,
        detalle: detalle(e),
        icono: TIPOS[e.tipo].icono,
        ruta: ficha(e),
      })),
    [equipos, f.q],
  )

  const { items, pagina, total } = paginar(filtrados, f.pagina, POR_PAGINA)

  const limpiar = () => {
    setFiltro('q', '')
    setFiltro('tipo', 'todos')
  }

  return (
    <Card>
      <CardHeader icono="warehouse" titulo="Depósito" contador={equipos.length} />

      {equipos.length === 0 ? (
        <Vacio icono="warehouse" titulo="No hay equipos en el Depósito.">
          Cuando des de baja un equipo, queda guardado acá con su historial.
        </Vacio>
      ) : (
        <>
          <div className="flex flex-wrap items-center gap-3 px-5 pb-4 md:flex-nowrap">
            <Buscador
              value={f.q}
              onChange={(e) => setFiltro('q', e.target.value)}
              placeholder="Equipo, N.º, ubicación u observaciones…"
              aria-label="Buscar en el Depósito"
              sugerencias={sugerencias}
              onElegir={(s) => navigate(s.ruta)}
              className="min-w-56 flex-1 basis-64 md:min-w-0 md:basis-32 lg:max-w-sm"
            />
            <Segmented
              etiqueta="Tipo de equipo"
              valor={tipo}
              onCambiar={(v) => setFiltro('tipo', v)}
              className="max-w-full md:ml-auto md:shrink-0"
              opciones={[
                { valor: 'todos', etiqueta: 'Todos', cantidad: equipos.length },
                ...LISTA_TIPOS.map((t) => ({
                  valor: t.clave,
                  etiqueta: t.plural,
                  cantidad: equipos.filter((e) => e.tipo === t.clave).length,
                })),
              ]}
            />
          </div>

          {filtrados.length === 0 ? (
            <Vacio
              icono="search_off"
              titulo="Ningún resultado coincide"
              accion={
                <Button variante="contorno" forma="esquinas" icono="filter_alt_off" onClick={limpiar}>
                  Limpiar filtros
                </Button>
              }
            >
              Probá con otra búsqueda o cambiá los filtros.
            </Vacio>
          ) : (
            <Tabla etiqueta="Equipos en el Depósito">
              <thead>
                <tr>
                  <Th>Equipo</Th>
                  <Th>Ubicación</Th>
                  <Th>Observaciones</Th>
                  <Th>Fecha de baja</Th>
                  <Th>Responsable</Th>
                  <Th>
                    <span className="sr-only">Acciones</span>
                  </Th>
                </tr>
              </thead>
              <tbody>
                {items.map((e) => (
                  <Fila key={e.id} a={ficha(e)}>
                    <Td className="w-[25%] max-w-0">
                      <Link to={ficha(e)} className="block rounded-md hover:underline" title={e.nombre}>
                        <Principal titulo={e.nombre} detalle={detalle(e)} truncar />
                      </Link>
                    </Td>
                    <Td className="w-[16%] max-w-0">
                      <Dato valor={e.ubicacion_deposito} falta="Sin indicar" />
                    </Td>
                    <Td className="w-[26%] max-w-0">
                      <Observaciones equipo={e} />
                    </Td>
                    <Td className="whitespace-nowrap tabular-nums">{fechaCorta(e.fecha_baja)}</Td>
                    <Td className="w-[15%] max-w-0">
                      <Dato valor={e.responsable_baja} falta="Sin registrar" />
                    </Td>
                    <Td className="w-px whitespace-nowrap">
                      <div className="flex justify-end gap-2">
                        {puedeEditar && (
                          <Button
                            variante="contorno"
                            forma="esquinas"
                            tamano="sm"
                            icono="unarchive"
                            onClick={() => setADarDeAlta(e)}
                            aria-label={`Dar de alta ${e.nombre}`}
                          >
                            Dar de alta
                          </Button>
                        )}
                        <MenuFila
                          etiqueta={`Más acciones de ${e.nombre}`}
                          items={[
                            { etiqueta: 'Cambiar ubicación', icono: 'edit_location_alt', oculto: !puedeEditar, onClick: () => setACambiar(e) },
                            ...(administrador
                              ? ['separador', { etiqueta: 'Eliminar definitivamente', icono: 'delete_forever', peligro: true, onClick: () => setAEliminar(e) }]
                              : []),
                          ]}
                        />
                      </div>
                    </Td>
                  </Fila>
                ))}
              </tbody>
            </Tabla>
          )}

          <Paginacion pagina={pagina} total={total} porPagina={POR_PAGINA} onCambiar={(p) => setFiltro('pagina', p)} />
        </>
      )}

      <ConfirmarEliminacion
        abierto={Boolean(aEliminar)}
        onCerrar={() => setAEliminar(null)}
        equipo={aEliminar}
        onEliminado={(e) => {
          toast.exito(`Se eliminó definitivamente «${e.nombre}».`)
          setAEliminar(null)
        }}
      />

      <ModalUbicacionDeposito
        abierto={Boolean(aCambiar)}
        onCerrar={() => setACambiar(null)}
        equipo={aCambiar}
        onGuardado={(e) => {
          toast.exito(`Se cambió la ubicación de «${e.nombre}».`)
          setACambiar(null)
        }}
      />

      <ModalVolverAlta
        abierto={Boolean(aDarDeAlta)}
        onCerrar={() => setADarDeAlta(null)}
        equipo={aDarDeAlta}
        onGuardado={(e) => {
          toast.exito(`«${e.nombre}» volvió a estar de alta.`)
          setADarDeAlta(null)
        }}
      />
    </Card>
  )
}
