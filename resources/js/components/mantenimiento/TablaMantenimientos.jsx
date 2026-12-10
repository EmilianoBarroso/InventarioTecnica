import { useState } from 'react'
import { Link } from '@/lib/navegacion'
import Badge, { ServidorBadge } from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import ModalReparada from '@/components/equipos/ModalReparada'
import ModalVolverAlta from '@/components/equipos/ModalVolverAlta'
import Icon from '@/components/ui/Icon'
import { MenuFila } from '@/components/ui/Menu'
import { Confirmar } from '@/components/ui/Modal'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { usePermisos, useToast } from '@/hooks/contexto'
import { esServidor, estaDeBaja, ubicacion } from '@/lib/equipo'
import { fechaCorta, fechaMedia } from '@/lib/fechas'
import { TIPOS } from '@/lib/tipos'
import { mantenimientosApi } from '@/services/mantenimientos'
import * as ColumnasImpresora from './columnas/ColumnasImpresora'
import * as ColumnasPc from './columnas/ColumnasPc'

// Las columnas propias de cada equipo (entre el equipo y las acciones).
const COLUMNAS = { pc: ColumnasPc, impresora: ColumnasImpresora }

/**
 * Tabla de mantenimientos con editar y eliminar. Lo común (fecha, equipo, acciones) está acá; las columnas de cada
 * equipo, en `columnas/Columnas<Tipo>.jsx`, y sus textos en `lib/tipos/<tipo>.js` (`mantenimiento`).
 * `tipo`: de qué equipos es el historial (el título de la columna). `sinPc`: oculta la columna del equipo
 * (cuando ya se está dentro de la ficha de uno).
 * `onEditar(m)`: abre la ventana de edición. `onCambio()`: recarga tras eliminar.
 * `onNuevo(equipo)`: si se pasa, cada fila trae un botón para registrar otro mantenimiento de esa misma PC
 * (para cuando la PC vuelve a entrar).
 */
export default function TablaMantenimientos({ items, tipo = 'pc', sinPc = false, onEditar, onNuevo, onCambio }) {
  const config = TIPOS[tipo]
  const columna = config.columnaNombre ?? config.singular.charAt(0).toUpperCase() + config.singular.slice(1)
  const Columnas = COLUMNAS[tipo]
  // Por ejemplo, una impresora «En reparación» está en el proveedor: no se le registran mantenimientos hasta que vuelve.
  const bloqueado = (equipo) => Boolean(TIPOS[equipo.tipo]?.mantenimiento.bloqueado(equipo))
  const toast = useToast()
  // El visor solo consulta: sin «Nuevo…» ni lo que cambia algo en el ⋮ (si no queda nada, el ⋮ no se dibuja).
  const { administrador, puedeEditar } = usePermisos()
  const [aEliminar, setAEliminar] = useState(null)
  const [eliminando, setEliminando] = useState(false)
  const [aDarDeAlta, setADarDeAlta] = useState(null)
  const [aMarcarReparada, setAMarcarReparada] = useState(null)

  const eliminar = async () => {
    setEliminando(true)
    try {
      await mantenimientosApi.eliminar(aEliminar.id)
      toast.exito('Se eliminó el mantenimiento.')
      setAEliminar(null)
      onCambio?.()
    } catch (e) {
      toast.error(e.message || 'No se pudo eliminar el mantenimiento.')
    } finally {
      setEliminando(false)
    }
  }

  return (
    <>
      <Tabla etiqueta="Mantenimientos">
        <thead>
          <tr>
            <Th>{config.mantenimiento.columnaFecha}</Th>
            {!sinPc && <Th>{columna}</Th>}
            <Columnas.Encabezados />
            <Th>
              <span className="sr-only">Acciones</span>
            </Th>
          </tr>
        </thead>
        <tbody>
          {items.map((m) => (
            <Fila key={m.id} a={!sinPc && m.equipo ? `${TIPOS[m.equipo.tipo]?.ruta ?? '/pc'}/${m.equipo.id}` : undefined}>
              <Td className="min-w-24">
                <span className="inline-flex items-center gap-1.5 whitespace-nowrap">
                  {fechaMedia(m.fecha)}
                  {m.cambios_fecha?.length > 0 && (
                    <span title={`Se cambió la fecha: antes era ${fechaCorta(m.cambios_fecha[0].fecha_anterior)}`} className="inline-flex">
                      <Icon name="edit_calendar" size={16} />
                      <span className="sr-only">Se cambió la fecha: antes era {fechaCorta(m.cambios_fecha[0].fecha_anterior)}</span>
                    </span>
                  )}
                </span>
              </Td>
              {!sinPc && (
                <Td>
                  {m.equipo ? (
                    <Link to={`${TIPOS[m.equipo.tipo]?.ruta ?? '/pc'}/${m.equipo.id}`} className="block rounded-md hover:underline">
                      <Principal
                        titulo={m.equipo.nombre}
                        detalle={
                          esServidor(m.equipo) ? (
                            <span className="flex items-center gap-1.5 whitespace-nowrap">
                              <ServidorBadge />
                              N.º {m.equipo.numero_inventario}
                            </span>
                          ) : (
                            `N.º ${m.equipo.numero_inventario}`
                          )
                        }
                      />
                      {/* En su propio renglón y sin cortes: junto al N.º se partiría en varias líneas. */}
                      {ubicacion(m.equipo) && (
                        <div className="mt-0.5 text-xs whitespace-nowrap text-muted">{ubicacion(m.equipo)}</div>
                      )}
                    </Link>
                  ) : (
                    '—'
                  )}
                </Td>
              )}
              <Columnas.Celdas m={m} />
              <Td>
                <div className="flex items-center justify-end gap-2">
                  {onNuevo && m.equipo && estaDeBaja(m.equipo) && (
                    <div className="flex flex-1 justify-center">
                      <Badge tono="peligro" grande>
                        De baja
                      </Badge>
                    </div>
                  )}
                  {onNuevo && m.equipo && bloqueado(m.equipo) && (
                    <div className="flex flex-1 justify-center">
                      <Badge tono="aviso" grande title="Está en el proveedor: no se le pueden registrar mantenimientos hasta que vuelva">
                        En reparación
                      </Badge>
                    </div>
                  )}
                  {puedeEditar && onNuevo && m.equipo && !estaDeBaja(m.equipo) && !bloqueado(m.equipo) && (
                    <Button
                      variante="suave"
                      forma="esquinas"
                      tamano="sm"
                      icono="add"
                      onClick={() => onNuevo(m.equipo)}
                      aria-label={`Registrar un mantenimiento nuevo de ${m.equipo.nombre}`}
                      title={`Registrar un mantenimiento nuevo de ${m.equipo.nombre}`}
                    >
                      {config.mantenimiento.botonFila}
                    </Button>
                  )}
                  <MenuFila
                    etiqueta="Más acciones del mantenimiento"
                    items={[
                      ...(onNuevo && m.equipo && estaDeBaja(m.equipo)
                        ? [{ etiqueta: 'Dar de alta', icono: 'unarchive', oculto: !puedeEditar, onClick: () => setADarDeAlta(m.equipo) }, 'separador']
                        : []),
                      ...(onNuevo && m.equipo && bloqueado(m.equipo)
                        ? [
                            { etiqueta: 'Marcar como reparada', icono: 'build_circle', oculto: !puedeEditar, onClick: () => setAMarcarReparada(m.equipo) },
                            'separador',
                          ]
                        : []),
                      { etiqueta: 'Editar', icono: 'edit', oculto: !puedeEditar || !onEditar, onClick: () => onEditar(m) },
                      ...(administrador ? ['separador'] : []),
                      { etiqueta: 'Eliminar', icono: 'delete', peligro: true, oculto: !administrador, onClick: () => setAEliminar(m) },
                    ]}
                  />
                </div>
              </Td>
            </Fila>
          ))}
        </tbody>
      </Tabla>

      <Confirmar
        abierto={Boolean(aEliminar)}
        onCerrar={() => !eliminando && setAEliminar(null)}
        onConfirmar={eliminar}
        cargando={eliminando}
        titulo="Eliminar el mantenimiento"
        textoConfirmar="Eliminar"
        icono="delete"
      >
        Vas a eliminar el mantenimiento del {aEliminar && fechaMedia(aEliminar.fecha)}. No se puede deshacer.
      </Confirmar>

      <ModalReparada
        abierto={Boolean(aMarcarReparada)}
        onCerrar={() => setAMarcarReparada(null)}
        equipo={aMarcarReparada}
        onGuardado={(equipo) => {
          toast.exito(`«${equipo.nombre}» volvió de la reparación.`)
          setAMarcarReparada(null)
        }}
      />

      {/* Al volver a dar de alta, Laravel recarga la página y la fila pasa sola de «De baja» a «Nuevo mantenimiento». */}
      <ModalVolverAlta
        abierto={Boolean(aDarDeAlta)}
        onCerrar={() => setADarDeAlta(null)}
        equipo={aDarDeAlta}
        onGuardado={(equipo) => {
          toast.exito(`«${equipo.nombre}» volvió a estar de alta.`)
          setADarDeAlta(null)
        }}
      />
    </>
  )
}
