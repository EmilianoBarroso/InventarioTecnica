import { Field, Input } from '@/components/ui/Campos'

/** Dónde está instalado un servidor (texto libre). La usan el alta, la edición y la vuelta del Depósito. */
export default function CampoUbicacionFisica({ valor, error, onCambiar, ayuda = 'Dónde está instalado dentro del hospital.', className }) {
  return (
    <Field id="ubicacion_fisica" etiqueta="Ubicación física" requerido error={error} ayuda={ayuda} className={className}>
      <Input
        id="ubicacion_fisica"
        value={valor}
        onChange={(e) => onCambiar(e.target.value)}
        placeholder="Ej.: Sala de servidores, rack 2"
        maxLength={120}
        autoComplete="off"
        aria-required
        invalido={Boolean(error)}
        aria-invalid={error ? true : undefined}
        aria-describedby={error ? 'ubicacion_fisica-error' : 'ubicacion_fisica-ayuda'}
      />
    </Field>
  )
}
