import { usePage } from '@inertiajs/react'
import Alert from '@/components/ui/Alert'
import CampoUbicacion from './CampoUbicacion'
import CampoUbicacionFisica from './CampoUbicacionFisica'

/** Con qué arranca el formulario: el área, el sector y la ubicación física que tiene el equipo. */
export const destinoInicial = (equipo) => ({
  area: equipo.area ?? '',
  area_nueva: false,
  sector: equipo.sector ?? '',
  sector_nuevo: false,
  ubicacion_fisica: equipo.ubicacion_fisica ?? '',
})

/**
 * Área, sector y, si el equipo la usa (`ubicacionFisica`), la ubicación física. Los usan «Volver a dar de alta» y
 * «Editar ubicación». `form`: el de `useFormulario`. `cuando`: cuándo se crean el área o el sector nuevos.
 * Lee `ubicaciones` de las props de la página.
 */
export default function CamposDestino({ form, ubicacionFisica, ayudaArea, ayudaFisica, cuando }) {
  const ubicaciones = usePage().props.ubicaciones ?? []
  const { valores, setValores, errores, setErrores } = form
  const areaPendiente = valores.area_nueva && valores.area ? valores.area : null
  const sectorPendiente = valores.sector_nuevo && valores.sector ? valores.sector : null
  const guardada = valores.area_nueva ? null : ubicaciones.find((u) => u.nombre === valores.area)

  // Cada área tiene sus sectores: al cambiarla, el sector se vuelve a elegir.
  const elegirArea = (area, nueva) => {
    setValores((v) => (v.area === area && v.area_nueva === nueva ? v : { ...v, area, area_nueva: nueva, sector: '', sector_nuevo: false }))
    setErrores((e) => ({ ...e, area: undefined, sector: undefined }))
  }
  const elegirSector = (sector, nuevo) => {
    setValores((v) => ({ ...v, sector, sector_nuevo: nuevo }))
    setErrores((e) => ({ ...e, sector: undefined }))
  }

  return (
    <>
      <CampoUbicacion
        que="area"
        etiqueta="Área"
        valor={valores.area}
        pendiente={areaPendiente}
        existentes={ubicaciones.map((u) => u.nombre)}
        error={errores.area}
        ayuda={ayudaArea}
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
      {ubicacionFisica && (
        <CampoUbicacionFisica
          ejemplo={ubicacionFisica.ejemplo}
          valor={valores.ubicacion_fisica}
          error={errores.ubicacion_fisica}
          ayuda={ayudaFisica}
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
          {areaPendiente && sectorPendiente ? 'crean' : 'crea'} {cuando}.
        </Alert>
      )}
    </>
  )
}
