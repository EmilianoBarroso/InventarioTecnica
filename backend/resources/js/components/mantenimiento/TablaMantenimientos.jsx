import { useState } from 'react'
import { Link } from '@/lib/navegacion'
import Badge from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import ModalReparada from '@/components/equipos/ModalReparada'
import Icon from '@/components/ui/Icon'
import { MenuFila } from '@/components/ui/Menu'
import { Confirmar } from '@/components/ui/Modal'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import TextoLargo from '@/components/ui/TextoLargo'
import { useToast } from '@/hooks/contexto'
import { estaDeBaja, estaEnReparacion, resumenComponente } from '@/lib/equipo'
import { fechaMedia } from '@/lib/fechas'
import { TIPOS, TIPOS_MANTENIMIENTO } from '@/lib/tipos'
import { equiposApi } from '@/services/equipos'
import { mantenimientosApi } from '@/services/mantenimientos'

/**
 * Tabla de mantenimientos con editar y eliminar.
 * `tipo`: de qué equipos es el historial (el título de la columna). `sinPc`: oculta la columna del equipo
 * (cuando ya se está dentro de la ficha de uno).
 * `onEditar(m)`: abre la ventana de edición. `onCambio()`: recarga tras eliminar.
 * `onNuevo(equipo)`: si se pasa, cada fila trae un botón para registrar otro mantenimiento de esa misma PC
 * (para cuando la PC vuelve a entrar).
 */
export default function TablaMantenimientos({ items, tipo = 'pc', sinPc = false, onEditar, onNuevo, onCambio }) {
  const columna = TIPOS[tipo].singular.charAt(0).toUpperCase() + TIPOS[tipo].singular.slice(1)
  // Las impresoras se mandan a un proveedor externo: se muestra el proveedor y el problema, no el tipo ni qué se hizo.
  const conProveedor = tipo === 'impresora'
  // Una impresora «En reparación» está en el proveedor: no se le registran mantenimientos hasta que vuelve.
  const enProveedor = (equipo) => equipo.tipo === 'impresora' && estaEnReparacion(equipo)
  const toast = useToast()
  const [aEliminar, setAEliminar] = useState(null)
  const [eliminando, setEliminando] = useState(false)
  const [aDarDeAlta, setADarDeAlta] = useState(null)
  const [dandoDeAlta, setDandoDeAlta] = useState(false)
  const [aMarcarReparada, setAMarcarReparada] = useState(null)

  // Al volver a dar de alta, Laravel recarga la página y la fila pasa sola de «De baja» a «Nuevo mantenimiento».
  const darDeAlta = async () => {
    setDandoDeAlta(true)
    try {
      await equiposApi.darDeAlta(aDarDeAlta.id)
      toast.exito(`«${aDarDeAlta.nombre}» volvió a estar de alta.`)
    } catch (e) {
      toast.error(e.message || 'No se pudo dar de alta.')
    } finally {
      setADarDeAlta(null)
      setDandoDeAlta(false)
    }
  }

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
            <Th>{conProveedor ? 'Enviada' : 'Fecha'}</Th>
            {!sinPc && <Th>{columna}</Th>}
            {conProveedor ? (
              <>
                <Th>Proveedor</Th>
                <Th>Problema</Th>
                <Th>Volvió</Th>
              </>
            ) : (
              <>
                <Th>Tipo</Th>
                <Th>Qué se hizo</Th>
              </>
            )}
            {!conProveedor && <Th>Técnico</Th>}
            <Th>
              <span className="sr-only">Acciones</span>
            </Th>
          </tr>
        </thead>
        <tbody>
          {items.map((m) => {
            const tipo = TIPOS_MANTENIMIENTO[m.tipo]
            return (
              <Fila key={m.id}>
                <Td className="min-w-24">{fechaMedia(m.fecha)}</Td>
                {!sinPc && (
                  <Td>
                    {m.equipo ? (
                      <Link to={`${TIPOS[m.equipo.tipo]?.ruta ?? '/pc'}/${m.equipo.id}`} className="block rounded-md hover:underline">
                        <Principal titulo={m.equipo.nombre} detalle={`N.º ${m.equipo.numero_inventario}`} />
                      </Link>
                    ) : (
                      '—'
                    )}
                  </Td>
                )}
                {conProveedor ? (
                  <>
                    <Td className="min-w-24 xl:min-w-32">{m.proveedor || '—'}</Td>
                    <Td className="w-full min-w-28 xl:min-w-36">
                      <div className="w-0 min-w-full">
                        <TextoLargo>{m.descripcion}</TextoLargo>
                      </div>
                    </Td>
                    <Td className="min-w-24">
                      {m.fecha_regreso ? (
                        <>
                          <div className="whitespace-nowrap">{fechaMedia(m.fecha_regreso)}</div>
                          {m.resultado && <div className="mt-0.5 text-xs text-muted">{m.resultado}</div>}
                        </>
                      ) : m.envio_en_curso ? (
                        <Badge tono="aviso">En el proveedor</Badge>
                      ) : estaDeBaja(m.equipo) ? (
                        '—'
                      ) : (
                        <Badge tono="exito">Volvió</Badge>
                      )}
                    </Td>
                  </>
                ) : (
                  <>
                    <Td>
                      <Badge tono={tipo?.tono}>{tipo?.etiqueta ?? m.tipo}</Badge>
                    </Td>
                    <Td className="w-full min-w-28 xl:min-w-36">
                      <div className="w-0 min-w-full">
                        <TextoLargo>{m.descripcion}</TextoLargo>
                        {m.componentes?.length > 0 && (
                          <ul className="mt-1.5 flex flex-col gap-0.5 text-[13px] text-muted">
                            {m.componentes.map((c) => (
                              <li key={c.componente} className="flex items-start gap-1.5">
                                <Icon name="memory" size={14} className="mt-0.5 shrink-0" />
                                <span>{resumenComponente(c)}</span>
                              </li>
                            ))}
                          </ul>
                        )}
                      </div>
                    </Td>
                  </>
                )}
                {!conProveedor && <Td className="min-w-20">{m.tecnico}</Td>}
                <Td>
                  <div className="flex items-center justify-end gap-2">
                    {onNuevo && m.equipo && estaDeBaja(m.equipo) && (
                      <div className="flex flex-1 justify-center">
                        <Badge tono="peligro" grande>
                          De baja
                        </Badge>
                      </div>
                    )}
                    {onNuevo && m.equipo && enProveedor(m.equipo) && (
                      <div className="flex flex-1 justify-center">
                        <Badge tono="aviso" grande title="Está en el proveedor: no se le pueden registrar mantenimientos hasta que vuelva">
                          En reparación
                        </Badge>
                      </div>
                    )}
                    {onNuevo && m.equipo && !estaDeBaja(m.equipo) && !enProveedor(m.equipo) && (
                      <Button
                        variante="suave"
                        forma="esquinas"
                        tamano="sm"
                        icono="add"
                        onClick={() => onNuevo(m.equipo)}
                        aria-label={`Registrar un mantenimiento nuevo de ${m.equipo.nombre}`}
                        title={`Registrar un mantenimiento nuevo de ${m.equipo.nombre}`}
                      >
                        {conProveedor ? 'Enviar a reparación' : 'Nuevo mantenimiento'}
                      </Button>
                    )}
                    <MenuFila
                      etiqueta="Más acciones del mantenimiento"
                      items={[
                        ...(onNuevo && m.equipo && estaDeBaja(m.equipo)
                          ? [{ etiqueta: 'Dar de alta', icono: 'unarchive', onClick: () => setADarDeAlta(m.equipo) }, 'separador']
                          : []),
                        ...(onNuevo && m.equipo && enProveedor(m.equipo)
                          ? [{ etiqueta: 'Marcar como reparada', icono: 'build_circle', onClick: () => setAMarcarReparada(m.equipo) }, 'separador']
                          : []),
                        { etiqueta: 'Editar', icono: 'edit', onClick: () => onEditar(m) },
                        'separador',
                        { etiqueta: 'Eliminar', icono: 'delete', peligro: true, onClick: () => setAEliminar(m) },
                      ]}
                    />
                  </div>
                </Td>
              </Fila>
            )
          })}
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

      <Confirmar
        abierto={Boolean(aDarDeAlta)}
        onCerrar={() => !dandoDeAlta && setADarDeAlta(null)}
        onConfirmar={darDeAlta}
        cargando={dandoDeAlta}
        titulo="Volver a dar de alta"
        textoConfirmar="Dar de alta"
        variante="primario"
        icono="unarchive"
      >
        <strong className="font-semibold text-title">{aDarDeAlta?.nombre}</strong> va a volver a aparecer en la lista y se le podrán
        registrar mantenimientos.
      </Confirmar>
    </>
  )
}
