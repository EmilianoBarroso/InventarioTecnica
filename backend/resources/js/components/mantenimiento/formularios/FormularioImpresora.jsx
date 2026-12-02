import { usePage } from '@inertiajs/react'
import { Field, Input } from '@/components/ui/Campos'
import {
  Botones,
  CampoDescripcion,
  CampoEquipo,
  CampoFecha,
  CampoTecnico,
  FormularioBase,
  useFormularioMantenimiento,
} from './CamposComunes'

/**
 * Envío de una impresora a reparación. Las impresoras no se arreglan en el hospital: se mandan a un proveedor externo
 * (siempre correctivo, por eso no se elige el tipo) y quedan «En reparación» hasta que se marcan como reparadas.
 */
export default function FormularioImpresora({ equipo, mantenimiento, equipos, onCerrar, onGuardado }) {
  const { sugerencias } = usePage().props
  const formulario = useFormularioMantenimiento({
    tipo: 'impresora',
    equipo,
    mantenimiento,
    onGuardado,
    extra: { proveedor: mantenimiento?.proveedor ?? '' },
  })

  return (
    <FormularioBase formulario={formulario}>
      <CampoEquipo formulario={formulario} tipo="impresora" equipos={equipos} />
      <CampoTecnico formulario={formulario} tecnicos={sugerencias?.tecnicos} />
      <CampoFecha formulario={formulario} etiqueta="Fecha de envío al proveedor" />

      <Field
        id="proveedor"
        etiqueta="Proveedor"
        requerido
        error={formulario.errores.proveedor}
        ayuda={
          mantenimiento
            ? 'A quién se le envió la impresora.'
            : 'A quién se le envió la impresora. Al registrarlo, queda «En reparación» hasta que la marques como reparada.'
        }
      >
        <Input {...formulario.campo('proveedor', { ayuda: true })} maxLength={120} autoComplete="off" list="proveedor-lista" />
        <datalist id="proveedor-lista">
          {(sugerencias?.proveedores ?? []).map((p) => (
            <option key={p} value={p} />
          ))}
        </datalist>
      </Field>

      <CampoDescripcion
        formulario={formulario}
        frases={sugerencias?.problemas}
        etiqueta="Qué problema tiene"
        ayuda="Por ejemplo: «Se atasca el papel» o «Imprime con manchas»."
      />
      <Botones formulario={formulario} mantenimiento={mantenimiento} onCerrar={onCerrar} texto="Enviar a reparación" />
    </FormularioBase>
  )
}
