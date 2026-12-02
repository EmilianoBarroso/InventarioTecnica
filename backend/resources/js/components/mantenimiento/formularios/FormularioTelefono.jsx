import { usePage } from '@inertiajs/react'
import {
  Botones,
  CampoDescripcion,
  CampoEquipo,
  FormularioBase,
  TecnicoTipoYFecha,
  useFormularioMantenimiento,
} from './CamposComunes'

/** Mantenimiento de un teléfono: técnico, tipo, fecha y qué se hizo. */
export default function FormularioTelefono({ equipo, mantenimiento, equipos, onCerrar, onGuardado }) {
  const { sugerencias } = usePage().props
  const formulario = useFormularioMantenimiento({ tipo: 'telefono', equipo, mantenimiento, onGuardado })

  return (
    <FormularioBase formulario={formulario}>
      <CampoEquipo formulario={formulario} tipo="telefono" equipos={equipos} />
      <TecnicoTipoYFecha formulario={formulario} tecnicos={sugerencias?.tecnicos} />
      <CampoDescripcion formulario={formulario} frases={sugerencias?.descripciones} />
      <Botones formulario={formulario} mantenimiento={mantenimiento} onCerrar={onCerrar} />
    </FormularioBase>
  )
}
