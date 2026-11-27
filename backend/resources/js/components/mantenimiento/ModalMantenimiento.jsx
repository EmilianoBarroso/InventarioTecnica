import Modal from '@/components/ui/Modal'
import { TIPOS } from '@/lib/tipos'
import FormularioImpresora from './formularios/FormularioImpresora'
import FormularioPc from './formularios/FormularioPc'
import FormularioRouter from './formularios/FormularioRouter'
import FormularioTelefono from './formularios/FormularioTelefono'

// El formulario de cada equipo (las piezas comunes están en formularios/CamposComunes.jsx).
const FORMULARIOS = { pc: FormularioPc, impresora: FormularioImpresora, telefono: FormularioTelefono, router: FormularioRouter }

/**
 * Alta y edición de un mantenimiento de un equipo (PC, impresora, teléfono o router).
 * `equipo`: el equipo fijo (si se abre desde su fila o su ficha). Sin él, se elige entre `equipos`, del tipo `tipo`.
 * `mantenimiento`: el que se edita (null para uno nuevo).
 */
export default function ModalMantenimiento({
  abierto,
  onCerrar,
  tipo = 'pc',
  equipo = null,
  mantenimiento = null,
  equipos,
  onGuardado,
}) {
  const fijo = equipo ?? mantenimiento?.equipo ?? null
  const tipoEquipo = fijo?.tipo ?? tipo
  const textos = TIPOS[tipoEquipo].mantenimiento
  const Formulario = FORMULARIOS[tipoEquipo]
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo={mantenimiento ? textos.tituloEditar : textos.tituloNuevo}
      descripcion={fijo ? `${fijo.nombre} · N.º ${fijo.numero_inventario}` : undefined}
    >
      <Formulario
        equipo={equipo}
        mantenimiento={mantenimiento}
        equipos={equipos}
        onCerrar={onCerrar}
        onGuardado={onGuardado}
      />
    </Modal>
  )
}
