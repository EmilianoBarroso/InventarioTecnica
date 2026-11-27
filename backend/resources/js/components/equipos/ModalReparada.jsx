import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input, Textarea } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { hoyISO } from '@/lib/fechas'
import { equiposApi } from '@/services/equipos'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const esImpresora = equipo.tipo === 'impresora'
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario({ fecha: hoyISO(), resultado: '' })

  const guardar = async (valores) => {
    await equiposApi.marcarReparada(equipo.id, esImpresora ? valores : {})
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">
        {esImpresora
          ? 'La impresora volvió del proveedor y va a quedar de alta: se le podrán registrar envíos de nuevo.'
          : 'Va a volver a estar en servicio. Si le hiciste algo, registrale el mantenimiento.'}
      </p>

      {esImpresora && (
        <>
          <Field id="fecha" etiqueta="Fecha en que volvió" requerido error={errores.fecha}>
            <Input {...campo('fecha')} type="date" max={hoyISO()} />
          </Field>
          <Field id="resultado" etiqueta="Qué le hizo el proveedor" error={errores.resultado} ayuda="Opcional. Por ejemplo: «Cambio de rodillos».">
            <Textarea {...campo('resultado', { ayuda: true })} maxLength={300} />
          </Field>
        </>
      )}

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="build_circle" cargando={enviando}>
          Marcar como reparada
        </Button>
      </div>
    </form>
  )
}

/** Ventana para marcar un equipo como reparado. En las impresoras pide cuándo volvió y qué le hizo el proveedor. */
export default function ModalReparada({ abierto, onCerrar, equipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Marcar como reparada"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      {equipo && <Formulario equipo={equipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
