import { usePage } from '@inertiajs/react'
import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input, Textarea } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { normalizar } from '@/lib/utils'
import { equiposApi } from '@/services/equipos'
import CamposDestino, { destinoInicial } from './CamposDestino'
import ReemplazoTelefono, { datosReemplazo, quedaSinTelefono, reemplazoInicial } from './ReemplazoTelefono'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const telefonos = usePage().props.telefonos ?? []
  const form = useFormulario({
    ...destinoInicial(equipo),
    interno: equipo.interno,
    descripcion: '',
    ...reemplazoInicial(equipo, telefonos),
  })
  const { valores, campo, errores, errorGeneral, enviando, enviar } = form

  const otro = (nuevo, actual) => Boolean(nuevo) && normalizar(nuevo) !== normalizar(actual)
  const seMuda = otro(valores.area, equipo.area) || otro(valores.sector, equipo.sector)
  const pideReemplazo = seMuda && quedaSinTelefono(equipo, telefonos)

  const guardar = async ({ area, sector, interno, descripcion }) => {
    await equiposApi.cambiarAsignacion(equipo.id, {
      area,
      sector,
      interno,
      descripcion,
      ...(pideReemplazo && { reemplazo: datosReemplazo(valores) }),
    })
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">
        {pideReemplazo
          ? 'El cambio queda en el historial de los dos teléfonos.'
          : seMuda
            ? 'El sector no queda sin teléfono, así que no pide reemplazo.'
            : 'El cambio queda en el historial.'}
      </p>

      <CamposDestino form={form} ayudaArea="Viene elegida la actual." cuando="al guardar" />

      <Field id="interno" etiqueta="N.º de interno de este teléfono" requerido error={errores.interno}>
        <Input {...campo('interno')} maxLength={20} inputMode="numeric" autoComplete="off" aria-required />
      </Field>

      {pideReemplazo && <ReemplazoTelefono form={form} equipo={equipo} ayudaInterno="Viene con el del que se va: podés cambiarlo." />}

      <Field id="descripcion" etiqueta="Descripción" error={errores.descripcion} ayuda="Opcional.">
        <Textarea {...campo('descripcion', { ayuda: true })} rows={2} maxLength={300} />
      </Field>

      <AvisoRegistro conHora />

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="swap_horiz" cargando={enviando}>
          Guardar cambio
        </Button>
      </div>
    </form>
  )
}

/** «Corregir asignación» (administrador): área, sector e interno de un teléfono mal cargado. Queda en su historial. */
export default function ModalCambiarAsignacion({ abierto, onCerrar, equipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Corregir asignación"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      {equipo && <Formulario equipo={equipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
