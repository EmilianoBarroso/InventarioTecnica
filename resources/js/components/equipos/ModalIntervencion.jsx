import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Select, Textarea } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { estaDeBaja, ubicacion } from '@/lib/equipo'
import { equiposApi } from '@/services/equipos'

const opcion = (t) => ({ valor: String(t.id), etiqueta: `Interno ${t.interno} · ${estaDeBaja(t) ? 'en el Depósito' : ubicacion(t)}` })

// Los mismos mensajes que `TelefonoService::registrarIntervencion()`.
const validar = (v) => ({
  ...(!v.equipo_id && { equipo_id: 'Elegí el teléfono.' }),
  ...(!v.descripcion.trim() && { descripcion: 'Contá qué se hizo.' }),
})

function Formulario({ equipo, equipos, onCerrar, onGuardado }) {
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario(
    { equipo_id: equipo ? String(equipo.id) : '', descripcion: '' },
    validar,
  )

  const guardar = async ({ equipo_id, descripcion }) => {
    await equiposApi.registrarIntervencion(equipo_id, { descripcion })
    onGuardado(equipo ?? equipos.find((t) => String(t.id) === equipo_id))
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">Contá qué se hizo. Queda en el historial del teléfono.</p>

      {!equipo && (
        <Field id="equipo_id" etiqueta="Teléfono" requerido error={errores.equipo_id}>
          <Select
            {...campo('equipo_id')}
            placeholder="Elegí el teléfono"
            opciones={[...equipos].sort((a, b) => a.interno.localeCompare(b.interno, 'es', { numeric: true })).map(opcion)}
            aria-required
          />
        </Field>
      )}

      <Field id="descripcion" etiqueta="Qué se hizo" requerido error={errores.descripcion}>
        <Textarea {...campo('descripcion')} rows={3} maxLength={300} aria-required />
      </Field>

      <AvisoRegistro conHora />

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="build" cargando={enviando}>
          Registrar
        </Button>
      </div>
    </form>
  )
}

/** «Registrar intervención» de un teléfono. Sin `equipo`, se elige entre `equipos`. */
export default function ModalIntervencion({ abierto, onCerrar, equipo, equipos = [], onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Registrar intervención"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      <Formulario equipo={equipo} equipos={equipos} onCerrar={onCerrar} onGuardado={onGuardado} />
    </Modal>
  )
}
