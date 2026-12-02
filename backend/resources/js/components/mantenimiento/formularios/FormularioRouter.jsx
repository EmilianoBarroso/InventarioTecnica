import { usePage } from '@inertiajs/react'
import {
  Botones,
  CampoDescripcion,
  CampoEquipo,
  FormularioBase,
  TecnicoTipoYFecha,
  useFormularioMantenimiento,
} from './CamposComunes'

/** Mantenimiento de un router: técnico, tipo, fecha y qué se hizo. */
export default function FormularioRouter({ equipo, mantenimiento, equipos, onCerrar, onGuardado }) {
  const { sugerencias } = usePage().props
  const formulario = useFormularioMantenimiento({ tipo: 'router', equipo, mantenimiento, onGuardado })

  return (
    <FormularioBase formulario={formulario}>
      <CampoEquipo formulario={formulario} tipo="router" equipos={equipos} />
      <TecnicoTipoYFecha formulario={formulario} tecnicos={sugerencias?.tecnicos} />
      <CampoDescripcion formulario={formulario} frases={sugerencias?.descripciones} />
      <Botones formulario={formulario} mantenimiento={mantenimiento} onCerrar={onCerrar} />
    </FormularioBase>
  )
}
