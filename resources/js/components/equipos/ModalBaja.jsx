import { usePage } from '@inertiajs/react'
import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input, Textarea } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { generoDe } from '@/lib/tipos'
import { equiposApi } from '@/services/equipos'
import ReemplazoTelefono, { datosReemplazo, quedaSinTelefono, reemplazoInicial } from './ReemplazoTelefono'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const g = generoDe(equipo.tipo, equipo)
  const telefonos = usePage().props.telefonos ?? []
  const esTelefono = equipo.tipo === 'telefono'
  const form = useFormulario({
    ubicacion: '',
    observaciones: '',
    ...(esTelefono && reemplazoInicial(equipo, telefonos)),
  })
  const { valores, campo, errores, errorGeneral, enviando, enviar } = form
  // El último teléfono de un sector no se va sin reemplazo.
  const pideReemplazo = esTelefono && quedaSinTelefono(equipo, telefonos)

  const guardar = async ({ ubicacion, observaciones }) => {
    await equiposApi.darDeBaja(equipo.id, { ubicacion, observaciones, ...(pideReemplazo && { reemplazo: datosReemplazo(valores) }) })
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">
        {g.este} {g.config.singular} sale del inventario activo y pasa a la sección Depósito, con todos sus datos y su
        historial. Su IP{esTelefono ? ' y su interno quedan libres' : ' queda libre'} para otro equipo.
      </p>

      <Field id="ubicacion" etiqueta="Ubicación física" requerido error={errores.ubicacion} ayuda="Por ahora se escribe a mano.">
        <Input {...campo('ubicacion', { ayuda: true })} maxLength={120} autoComplete="off" placeholder="Ej.: Estante 3, caja 2" />
      </Field>

      <Field id="observaciones" etiqueta="Observaciones" error={errores.observaciones} ayuda="Opcional.">
        <Textarea {...campo('observaciones', { ayuda: true })} rows={2} maxLength={300} />
      </Field>

      {pideReemplazo && (
        <ReemplazoTelefono form={form} equipo={equipo} ayudaInterno="El interno queda libre: lo toma el reemplazo, o indicá otro." />
      )}

      <AvisoRegistro />

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="archive" cargando={enviando}>
          Dar de baja
        </Button>
      </div>
    </form>
  )
}

/** Ventana para dar de baja un equipo: dónde queda en el Depósito y observaciones. La fecha y el usuario van solos. */
export default function ModalBaja({ abierto, onCerrar, equipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Dar de baja"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      {equipo && <Formulario equipo={equipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
