import { Sugerencias } from '@/components/equipos/PasosAlta'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { MOTIVOS_REPARACION } from '@/lib/equipo'
import { hoyISO } from '@/lib/fechas'
import { generoDe } from '@/lib/tipos'
import { equiposApi } from '@/services/equipos'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const { config } = generoDe(equipo.tipo, equipo)
  const f = config.articulo === 'la'
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario({
    fecha: hoyISO(),
    motivo: '',
  })

  const guardar = async (valores) => {
    await equiposApi.enviarAReparacion(equipo.id, valores)
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">
        {f ? 'La' : 'El'} {config.singular} sigue de alta y se le pueden registrar mantenimientos, pero figura «En
        reparación» en la lista y en el tablero hasta que {f ? 'la marques como reparada' : 'lo marques como reparado'}.
      </p>

      <Field id="fecha" etiqueta="En reparación desde" requerido error={errores.fecha}>
        <Input {...campo('fecha')} type="date" max={hoyISO()} />
      </Field>

      <Field id="motivo" etiqueta="Qué le pasa" requerido error={errores.motivo} ayuda="Elegí uno de la lista o escribí otro.">
        <Input
          {...campo('motivo', { ayuda: true })}
          maxLength={120}
          autoComplete="off"
          list="motivo-reparacion-lista"
          placeholder="Ej.: No enciende"
        />
        <Sugerencias id="motivo-reparacion-lista" valores={MOTIVOS_REPARACION} />
      </Field>

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="build_circle" cargando={enviando}>
          Enviar a reparación
        </Button>
      </div>
    </form>
  )
}

/** Ventana para mandar una PC a reparación (desde cuándo y qué le pasa). */
export default function ModalReparacion({ abierto, onCerrar, equipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Enviar a reparación"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      {equipo && <Formulario equipo={equipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
