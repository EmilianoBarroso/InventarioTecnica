import { useState } from 'react'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import Icon from '@/components/ui/Icon'
import Modal, { Confirmar } from '@/components/ui/Modal'
import { useToast } from '@/hooks/contexto'
import { ubicacionesApi } from '@/services/ubicaciones'
import CampoUbicacion from './CampoUbicacion'

const cantidad = (n, uno, varios) => (n === 1 ? `1 ${uno}` : `${n} ${varios}`)
const lista = (nombres) =>
  nombres.length === 1 ? `«${nombres[0]}»` : `${nombres.slice(0, -1).map((n) => `«${n}»`).join(', ')} y «${nombres.at(-1)}»`

const eliminar = (item, destino) =>
  item.que === 'area' ? ubicacionesApi.eliminarArea(item.id, destino) : ubicacionesApi.eliminarSector(item.id, destino)

/** Lo que se elimina con un área: sus sectores. */
function SusSectores({ item }) {
  const sectores = item.que === 'area' ? (item.sectores ?? []) : []
  if (sectores.length === 0) return null
  return (
    <>
      {' '}
      También se {sectores.length === 1 ? 'elimina su sector' : `eliminan sus ${sectores.length} sectores:`} {lista(sectores)}.
    </>
  )
}

/**
 * Con equipos: antes de eliminar, se elige a qué área y sector pasan (todos, también los de baja).
 * En las listas no aparece lo que se elimina; el destino también puede ser uno nuevo.
 */
function MoverYEliminar({ item, ubicaciones, onCerrar, onEliminado }) {
  const toast = useToast()
  const esArea = item.que === 'area'
  // Para un sector, el área ya viene elegida (lo más común es pasarlos a otro sector de la misma área).
  const [destino, setDestino] = useState({ area: esArea ? '' : item.area, area_nueva: false, sector: '', sector_nuevo: false })
  const [errores, setErrores] = useState({})
  const [enviando, setEnviando] = useState(false)

  const areas = ubicaciones.map((u) => u.nombre).filter((n) => !(esArea && n === item.nombre))
  const guardada = destino.area_nueva ? null : ubicaciones.find((u) => u.nombre === destino.area)
  const sectores = (guardada?.sectores ?? [])
    .map((s) => s.nombre)
    .filter((n) => !(!esArea && destino.area === item.area && n === item.nombre))

  const elegirArea = (area, nueva) => {
    setDestino((d) => (d.area === area && d.area_nueva === nueva ? d : { area, area_nueva: nueva, sector: '', sector_nuevo: false }))
    setErrores({})
  }
  const elegirSector = (sector, nuevo) => {
    setDestino((d) => ({ ...d, sector, sector_nuevo: nuevo }))
    setErrores((e) => ({ ...e, destino_sector: undefined }))
  }

  const confirmar = async () => {
    if (!destino.area) return setErrores({ destino_area: 'Elegí a qué área pasan sus equipos.' })
    if (!destino.sector) return setErrores({ destino_sector: 'Elegí a qué sector pasan sus equipos.' })
    setEnviando(true)
    try {
      await eliminar(item, { destino_area: destino.area, destino_sector: destino.sector })
      const equipos = cantidad(item.equipos, 'equipo pasó', 'equipos pasaron')
      toast.exito(`Se eliminó ${esArea ? 'el área' : 'el sector'} «${item.nombre}». ${item.equipos === 1 ? 'Su' : 'Sus'} ${equipos} a «${destino.area} › ${destino.sector}».`)
      onEliminado(item, destino)
    } catch (e) {
      setEnviando(false)
      if (e.errores) setErrores(e.errores)
      else toast.error(e.message || `No se pudo eliminar ${esArea ? 'el área' : 'el sector'}.`)
    }
  }

  return (
    <Modal
      abierto
      onCerrar={() => !enviando && onCerrar()}
      titulo={esArea ? 'Eliminar el área' : 'Eliminar el sector'}
      pie={
        <>
          <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
            Cancelar
          </Button>
          <Button variante="peligro" icono="drive_file_move" onClick={confirmar} cargando={enviando}>
            Mover y eliminar
          </Button>
        </>
      }
    >
      <div className="flex gap-3">
        <span className="grid size-9 shrink-0 place-items-center rounded-full bg-peligro-soft text-peligro dark:bg-peligro/20 dark:text-[#f8a59d]">
          <Icon name="warning" relleno size={20} />
        </span>
        <div className="min-w-0 flex-1 text-sm text-ink">
          <p>
            <strong className="font-semibold text-title">«{item.nombre}»</strong>
            {!esArea && ` (de «${item.area}»)`} tiene{' '}
            <strong className="font-semibold text-title">{cantidad(item.equipos, 'equipo', 'equipos')}</strong> (contando los de
            baja). Elegí a dónde {item.equipos === 1 ? 'pasa' : 'pasan'} antes de eliminar{esArea ? 'la' : 'lo'}.
            <SusSectores item={item} />
          </p>

          <div className="mt-4 grid gap-4">
            <CampoUbicacion
              que="area"
              id="destino_area"
              etiqueta="Área de destino"
              valor={destino.area}
              pendiente={destino.area_nueva && destino.area ? destino.area : null}
              existentes={areas}
              error={errores.destino_area}
              ayuda="A dónde pasan los equipos."
              placeholder="Elegí un área…"
              onElegir={elegirArea}
            />
            <CampoUbicacion
              que="sector"
              id="destino_sector"
              etiqueta="Sector de destino"
              valor={destino.sector}
              pendiente={destino.sector_nuevo && destino.sector ? destino.sector : null}
              existentes={sectores}
              error={errores.destino_sector}
              ayuda={destino.area ? `Los sectores de «${destino.area}».` : 'Elegí primero el área.'}
              placeholder={destino.area ? 'Elegí un sector…' : 'Elegí primero el área'}
              deshabilitado={!destino.area}
              area={destino.area}
              onElegir={elegirSector}
            />
            {(destino.area_nueva || destino.sector_nuevo) && (
              <Alert tono="info">
                {destino.area_nueva ? `El área «${destino.area}»` : `El sector «${destino.sector}»`}
                {destino.area_nueva && destino.sector_nuevo && ` y su sector «${destino.sector}»`} se{' '}
                {destino.area_nueva && destino.sector_nuevo ? 'crean' : 'crea'} al confirmar.
              </Alert>
            )}
          </div>
        </div>
      </div>
    </Modal>
  )
}

/**
 * Eliminar un área o un sector que ya está guardado.
 * `item`: { que: 'area' | 'sector', id, nombre, equipos, sectores? (del área), area? (del sector) }.
 * Sin equipos, pide confirmación y lo elimina. Con equipos (de cualquier estado), primero hay que elegir a dónde
 * pasan. `onEliminado(item, destino)`: `destino` es { area, sector } si se movieron equipos.
 */
export default function ModalEliminarUbicacion({ item, ubicaciones, onCerrar, onEliminado }) {
  const toast = useToast()
  const [eliminando, setEliminando] = useState(false)
  const esArea = item?.que === 'area'
  const que = esArea ? 'el área' : 'el sector'

  if (item && item.equipos > 0) {
    return (
      <MoverYEliminar
        key={`${item.que}-${item.id}`}
        item={item}
        ubicaciones={ubicaciones}
        onCerrar={onCerrar}
        onEliminado={onEliminado}
      />
    )
  }

  const confirmar = async () => {
    setEliminando(true)
    try {
      await eliminar(item)
      toast.exito(`Se eliminó ${que} «${item.nombre}».`)
      onEliminado(item, null)
    } catch (e) {
      toast.error(e.message || `No se pudo eliminar ${que}.`)
      onCerrar()
    } finally {
      setEliminando(false)
    }
  }

  return (
    <Confirmar
      abierto={Boolean(item)}
      onCerrar={() => !eliminando && onCerrar()}
      onConfirmar={confirmar}
      cargando={eliminando}
      titulo={esArea ? 'Eliminar el área' : 'Eliminar el sector'}
      textoConfirmar={esArea ? 'Eliminar área' : 'Eliminar sector'}
      icono="delete"
    >
      {item && (
        <>
          ¿Eliminar {que} <strong className="font-semibold text-title">«{item.nombre}»</strong>
          {!esArea && item.area && ` de «${item.area}»`}? No tiene equipos cargados.
          <SusSectores item={item} />
        </>
      )}
    </Confirmar>
  )
}
