import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { configDe } from '@/lib/tipos'
import { equiposApi } from '@/services/equipos'
import CamposDestino, { destinoInicial } from './CamposDestino'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const form = useFormulario(destinoInicial(equipo))
  const { errorGeneral, enviando, enviar } = form

  const guardar = async ({ area, sector, ubicacion_fisica }) => {
    await equiposApi.cambiarUbicacion(equipo.id, { area, sector, ubicacion_fisica })
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">Indicá dónde quedó. El cambio se guarda en el historial.</p>

      <CamposDestino
        form={form}
        ubicacionFisica={configDe(equipo.tipo, equipo).ubicacionFisica}
        ayudaArea="Viene elegida la actual."
        ayudaFisica="Dónde está instalado dentro del hospital."
        cuando="al guardar"
      />

      <AvisoRegistro conHora />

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

/** «Editar ubicación» de un equipo de red de alta. Cada cambio queda como un movimiento en su historial. */
export default function ModalCambiarUbicacion({ abierto, onCerrar, equipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Editar ubicación"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      {equipo && <Formulario equipo={equipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
