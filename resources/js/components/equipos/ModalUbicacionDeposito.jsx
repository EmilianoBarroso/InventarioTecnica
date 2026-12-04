import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input, Textarea } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { equiposApi } from '@/services/equipos'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario({
    ubicacion: '',
    observaciones: '',
  })

  const guardar = async (valores) => {
    await equiposApi.cambiarUbicacionDeposito(equipo.id, valores)
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm wrap-break-word text-muted">
        Ubicación actual: <strong className="font-semibold text-title">{equipo.ubicacion_deposito || 'sin indicar'}</strong>
      </p>

      <Field id="ubicacion" etiqueta="Nueva ubicación" requerido error={errores.ubicacion} ayuda="Por ahora se escribe a mano.">
        <Input {...campo('ubicacion', { ayuda: true })} maxLength={120} autoComplete="off" placeholder="Ej.: Estante 3, caja 2" />
      </Field>

      <Field id="observaciones" etiqueta="Observaciones" error={errores.observaciones} ayuda="Opcional.">
        <Textarea {...campo('observaciones', { ayuda: true })} rows={2} maxLength={300} />
      </Field>

      <AvisoRegistro />

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="edit_location_alt" cargando={enviando}>
          Guardar ubicación
        </Button>
      </div>
    </form>
  )
}

/** Ventana para cambiar dónde está guardado un equipo del Depósito. Cada cambio queda como un movimiento nuevo. */
export default function ModalUbicacionDeposito({ abierto, onCerrar, equipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Cambiar ubicación"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      {equipo && <Formulario equipo={equipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
