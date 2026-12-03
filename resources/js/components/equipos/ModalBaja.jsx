import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input, Textarea } from '@/components/ui/Campos'
import Icon from '@/components/ui/Icon'
import Modal from '@/components/ui/Modal'
import { useAuth } from '@/hooks/contexto'
import { useFormulario } from '@/hooks/useFormulario'
import { fechaCorta, hoyISO } from '@/lib/fechas'
import { generoDe } from '@/lib/tipos'
import { equiposApi } from '@/services/equipos'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const g = generoDe(equipo.tipo)
  const { usuario } = useAuth()
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario({
    ubicacion: '',
    observaciones: '',
  })

  const guardar = async (valores) => {
    await equiposApi.darDeBaja(equipo.id, valores)
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">
        {g.este} {g.config.singular} sale del inventario activo y pasa a la sección Depósito, con todos sus datos y su
        historial. Su IP{equipo.tipo === 'telefono' ? ' y su interno quedan libres' : ' queda libre'} para otro equipo.
      </p>

      <Field id="ubicacion" etiqueta="Ubicación física" requerido error={errores.ubicacion} ayuda="Por ahora se escribe a mano.">
        <Input {...campo('ubicacion', { ayuda: true })} maxLength={120} autoComplete="off" placeholder="Ej.: Estante 3, caja 2" />
      </Field>

      <Field id="observaciones" etiqueta="Observaciones" error={errores.observaciones} ayuda="Opcional.">
        <Textarea {...campo('observaciones', { ayuda: true })} rows={2} maxLength={300} />
      </Field>

      <div role="note" className="flex items-start gap-2 rounded-xl border border-line-soft bg-primary-faint px-4 py-3 text-[13px] text-muted dark:bg-white/5">
        <Icon name="schedule" size={16} className="mt-px" />
        <span>
          Se registra con la <strong className="font-semibold text-title">fecha de hoy</strong> ({fechaCorta(hoyISO())}) y a
          nombre de <strong className="font-semibold text-title">{usuario.nombre}</strong>.
        </span>
      </div>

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
