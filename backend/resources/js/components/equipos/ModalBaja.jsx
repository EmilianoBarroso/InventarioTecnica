import { Sugerencias } from '@/components/equipos/PasosAlta'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input, Textarea } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { MOTIVOS_BAJA } from '@/lib/equipo'
import { hoyISO } from '@/lib/fechas'
import { generoDe } from '@/lib/tipos'
import { equiposApi } from '@/services/equipos'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const g = generoDe(equipo.tipo)
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario({
    fecha: hoyISO(),
    motivo: '',
    observacion: '',
  })

  const guardar = async (valores) => {
    await equiposApi.darDeBaja(equipo.id, valores)
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">
        {g.este} {g.config.singular} sigue en el inventario con todo su historial, pero deja de aparecer en la lista y no se le
        pueden registrar mantenimientos. Su IP{equipo.tipo === 'telefono' ? ' y su interno quedan libres' : ' queda libre'} para otro equipo.
      </p>

      <Field id="fecha" etiqueta="Fecha de la baja" requerido error={errores.fecha}>
        <Input {...campo('fecha')} type="date" max={hoyISO()} />
      </Field>

      <Field id="motivo" etiqueta="Motivo" requerido error={errores.motivo} ayuda="Elegí uno de la lista o escribí otro.">
        <Input {...campo('motivo', { ayuda: true })} maxLength={80} autoComplete="off" list="motivo-baja-lista" placeholder="Ej.: Sin reparación" />
        <Sugerencias id="motivo-baja-lista" valores={MOTIVOS_BAJA} />
      </Field>

      <Field id="observacion" etiqueta="Observación" ayuda="Opcional. Por ejemplo, qué se hizo con el equipo.">
        <Textarea {...campo('observacion', { ayuda: true })} maxLength={300} />
      </Field>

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

/** Ventana para dar de baja un equipo (fecha, motivo y observación). */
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
