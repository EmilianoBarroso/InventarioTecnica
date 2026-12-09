import { usePage } from '@inertiajs/react'
import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { configDe, conMantenimiento } from '@/lib/tipos'
import { equiposApi } from '@/services/equipos'
import CampoUbicacion from './CampoUbicacion'
import CampoUbicacionFisica from './CampoUbicacionFisica'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const ubicaciones = usePage().props.ubicaciones ?? []
  const config = configDe(equipo.tipo, equipo)
  // Arranca con el área y el sector que tenía antes de ir al Depósito.
  const { valores, setValores, errores, setErrores, errorGeneral, enviando, enviar } = useFormulario({
    area: equipo.area ?? '',
    area_nueva: false,
    sector: equipo.sector ?? '',
    sector_nuevo: false,
    ubicacion_fisica: equipo.ubicacion_fisica ?? '',
  })

  const areaPendiente = valores.area_nueva && valores.area ? valores.area : null
  const sectorPendiente = valores.sector_nuevo && valores.sector ? valores.sector : null
  const guardada = valores.area_nueva ? null : ubicaciones.find((u) => u.nombre === valores.area)

  // Cada área tiene sus sectores: al cambiarla, el sector se vuelve a elegir.
  const elegirArea = (area, nueva) => {
    setValores((v) => (v.area === area && v.area_nueva === nueva ? v : { ...v, area, area_nueva: nueva, sector: '', sector_nuevo: false }))
    setErrores((e) => ({ ubicacion_fisica: e.ubicacion_fisica }))
  }
  const elegirSector = (sector, nuevo) => {
    setValores((v) => ({ ...v, sector, sector_nuevo: nuevo }))
    setErrores((e) => ({ ...e, sector: undefined }))
  }

  const guardar = async ({ area, sector, ubicacion_fisica }) => {
    await equiposApi.darDeAlta(equipo.id, { area, sector, ubicacion_fisica })
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">
        Va a volver a aparecer en la lista{conMantenimiento(config) && ' y se le podrán registrar mantenimientos'}. Indicá dónde queda.
      </p>

      <CampoUbicacion
        que="area"
        etiqueta="Área"
        valor={valores.area}
        pendiente={areaPendiente}
        existentes={ubicaciones.map((u) => u.nombre)}
        error={errores.area}
        ayuda="Viene elegida la que tenía."
        placeholder="Elegí un área…"
        onElegir={elegirArea}
      />
      <CampoUbicacion
        que="sector"
        etiqueta="Sector"
        valor={valores.sector}
        pendiente={sectorPendiente}
        existentes={guardada?.sectores.map((s) => s.nombre) ?? []}
        error={errores.sector}
        ayuda={valores.area ? `Los sectores de «${valores.area}».` : 'Elegí primero el área.'}
        placeholder={valores.area ? 'Elegí un sector…' : 'Elegí primero el área'}
        deshabilitado={!valores.area}
        area={valores.area}
        onElegir={elegirSector}
      />
      {config.ubicacionFisica && (
        <CampoUbicacionFisica
          ejemplo={config.ubicacionFisica.ejemplo}
          valor={valores.ubicacion_fisica}
          error={errores.ubicacion_fisica}
          ayuda="Viene cargada la que tenía."
          onCambiar={(v) => {
            setValores((actual) => ({ ...actual, ubicacion_fisica: v }))
            setErrores((e) => ({ ...e, ubicacion_fisica: undefined }))
          }}
        />
      )}

      {(areaPendiente || sectorPendiente) && (
        <Alert tono="info">
          {areaPendiente ? `El área «${areaPendiente}»` : `El sector «${sectorPendiente}»`}
          {areaPendiente && sectorPendiente && ` y su sector «${sectorPendiente}»`} se{' '}
          {areaPendiente && sectorPendiente ? 'crean' : 'crea'} al dar de alta.
        </Alert>
      )}

      <AvisoRegistro />

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="unarchive" cargando={enviando}>
          Dar de alta
        </Button>
      </div>
    </form>
  )
}

/**
 * Ventana para sacar un equipo del Depósito: pide a qué área y sector vuelve (y, en servidores, routers y access points, la ubicación física). La vuelta queda como un movimiento.
 * Lee `ubicaciones` de las props de la página (Depósito, ficha e historial de mantenimiento).
 */
export default function ModalVolverAlta({ abierto, onCerrar, equipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Volver a dar de alta"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      {equipo && <Formulario equipo={equipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
