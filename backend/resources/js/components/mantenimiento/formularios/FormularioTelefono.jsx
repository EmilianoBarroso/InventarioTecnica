import { usePage } from '@inertiajs/react'
import {
  Botones,
  CampoDescripcion,
  CampoEquipo,
  CampoTecnico,
  FechaYTipo,
  FormularioBase,
  useFormularioMantenimiento,
} from './CamposComunes'

/** Mantenimiento de un teléfono: fecha, tipo, qué se hizo y técnico. */
export default function FormularioTelefono({ equipo, mantenimiento, equipos, onCerrar, onGuardado }) {
  const { sugerencias } = usePage().props
  const formulario = useFormularioMantenimiento({ tipo: 'telefono', equipo, mantenimiento, onGuardado })

  return (
    <FormularioBase formulario={formulario}>
      <CampoEquipo formulario={formulario} tipo="telefono" equipos={equipos} />
      <FechaYTipo formulario={formulario} />
      <CampoDescripcion formulario={formulario} frases={sugerencias?.descripciones} />
      <CampoTecnico formulario={formulario} tecnicos={sugerencias?.tecnicos} />
      <Botones formulario={formulario} mantenimiento={mantenimiento} onCerrar={onCerrar} />
    </FormularioBase>
  )
}
