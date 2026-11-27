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

/** Mantenimiento de un router: fecha, tipo, qué se hizo y técnico. */
export default function FormularioRouter({ equipo, mantenimiento, equipos, onCerrar, onGuardado }) {
  const { sugerencias } = usePage().props
  const formulario = useFormularioMantenimiento({ tipo: 'router', equipo, mantenimiento, onGuardado })

  return (
    <FormularioBase formulario={formulario}>
      <CampoEquipo formulario={formulario} tipo="router" equipos={equipos} />
      <FechaYTipo formulario={formulario} />
      <CampoDescripcion formulario={formulario} frases={sugerencias?.descripciones} />
      <CampoTecnico formulario={formulario} tecnicos={sugerencias?.tecnicos} />
      <Botones formulario={formulario} mantenimiento={mantenimiento} onCerrar={onCerrar} />
    </FormularioBase>
  )
}
