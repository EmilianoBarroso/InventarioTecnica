import { usePage } from '@inertiajs/react'
import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input, Textarea } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { equiposApi } from '@/services/equipos'
import ReemplazoTelefono, { datosReemplazo, reemplazoInicial } from './ReemplazoTelefono'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const telefonos = usePage().props.telefonos ?? []
  const form = useFormulario({ ubicacion: '', observaciones: '', ...reemplazoInicial(equipo, telefonos) })
  const { valores, campo, errores, errorGeneral, enviando, enviar } = form

  const guardar = async ({ ubicacion, observaciones }) => {
    await equiposApi.cambiarTelefono(equipo.id, { ubicacion, observaciones, reemplazo: datosReemplazo(valores) })
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">
        El interno {equipo.interno} no cambia: lo toma el teléfono que entra. El que sale pasa al Depósito.
      </p>

      <ReemplazoTelefono form={form} equipo={equipo} internoFijo aviso="Elegí el teléfono que entra." />

      <Field
        id="ubicacion"
        etiqueta="Dónde queda el que sale"
        requerido
        error={errores.ubicacion}
        ayuda="Ubicación física dentro del Depósito."
      >
        <Input {...campo('ubicacion', { ayuda: true })} maxLength={120} autoComplete="off" placeholder="Ej.: Estante 3, caja 2" />
      </Field>

      <Field id="observaciones" etiqueta="Observaciones" error={errores.observaciones} ayuda="Opcional. Por ejemplo, por qué se cambia.">
        <Textarea {...campo('observaciones', { ayuda: true })} rows={2} maxLength={300} />
      </Field>

      <AvisoRegistro />

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="swap_horiz" cargando={enviando}>
          Cambiar teléfono
        </Button>
      </div>
    </form>
  )
}

/** «Cambiar teléfono»: sale el aparato de un interno y entra otro en su lugar. */
export default function ModalCambiarTelefono({ abierto, onCerrar, equipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Cambiar teléfono"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      {equipo && <Formulario equipo={equipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
