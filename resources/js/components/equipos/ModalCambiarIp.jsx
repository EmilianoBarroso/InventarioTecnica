import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { esIpValida } from '@/lib/equipo'
import { equiposApi } from '@/services/equipos'

// Los mismos mensajes que `RedService::cambiarIp()`; si la usa otro equipo, lo avisa el servidor.
const validar = (actual) => (v) => {
  const ip = v.ip.trim()
  if (!ip) return { ip: 'Indicá la IP del equipo.' }
  if (!esIpValida(ip)) return { ip: 'Revisá la IP: son cuatro números del 0 al 255 separados por puntos.' }
  return ip === actual ? { ip: 'Es la misma IP que tiene ahora.' } : {}
}

function Formulario({ equipo, onCerrar, onGuardado }) {
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario({ ip: '' }, validar(equipo.ip))

  const guardar = async (valores) => {
    await equiposApi.cambiarIp(equipo.id, valores)
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">La IP anterior queda guardada en el historial.</p>

      <Field id="ip_actual" etiqueta="IP actual">
        <Input id="ip_actual" value={equipo.ip || '—'} readOnly tabIndex={-1} className="font-mono opacity-70" />
      </Field>

      <Field id="ip" etiqueta="Nueva IP" requerido error={errores.ip} ayuda="Tiene que estar libre: no puede usarla otro equipo.">
        <Input
          {...campo('ip', { ayuda: true })}
          maxLength={15}
          inputMode="decimal"
          autoComplete="off"
          spellCheck={false}
          placeholder="Ej.: 10.10.254.9"
          className="font-mono"
          aria-required
        />
      </Field>

      <AvisoRegistro conHora />

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="lan" cargando={enviando}>
          Cambiar IP
        </Button>
      </div>
    </form>
  )
}

/** «Cambiar IP» de un equipo de red. Cada cambio queda como un movimiento en su historial. */
export default function ModalCambiarIp({ abierto, onCerrar, equipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Cambiar IP"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      {equipo && <Formulario equipo={equipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
