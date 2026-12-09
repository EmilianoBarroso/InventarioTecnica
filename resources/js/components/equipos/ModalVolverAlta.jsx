import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { configDe, conMantenimiento } from '@/lib/tipos'
import { equiposApi } from '@/services/equipos'
import CamposDestino, { destinoInicial } from './CamposDestino'

function Formulario({ equipo, onCerrar, onGuardado }) {
  const config = configDe(equipo.tipo, equipo)
  // Arranca con el área y el sector que tenía antes de ir al Depósito.
  const esTelefono = equipo.tipo === 'telefono'
  const form = useFormulario({ ...destinoInicial(equipo), ...(esTelefono && { interno: equipo.interno }) })
  const { campo, errores, errorGeneral, enviando, enviar } = form

  const guardar = async ({ area, sector, ubicacion_fisica, interno }) => {
    await equiposApi.darDeAlta(equipo.id, { area, sector, ubicacion_fisica, ...(esTelefono && { interno }) })
    onGuardado(equipo)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      <p className="text-sm text-muted">
        Va a volver a aparecer en la lista{conMantenimiento(config) && ' y se le podrán registrar mantenimientos'}. Indicá dónde queda.
      </p>

      <CamposDestino
        form={form}
        ubicacionFisica={config.ubicacionFisica}
        ayudaArea="Viene elegida la que tenía."
        ayudaFisica="Viene cargada la que tenía."
        cuando="al dar de alta"
      />

      {esTelefono && (
        <Field id="interno" etiqueta="N.º de interno" requerido error={errores.interno} ayuda="Viene cargado el que tenía.">
          <Input {...campo('interno', { ayuda: true })} maxLength={20} inputMode="numeric" autoComplete="off" aria-required />
        </Field>
      )}

      <AvisoRegistro />

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="unarchive" cargando={enviando}>
          Dar de alta
        </Button>
      </div>
    </form>
  )
}

/**
 * Ventana para sacar un equipo del Depósito: pide a qué área y sector vuelve (en servidores, routers y access points, también la ubicación física; en teléfonos, el interno). La vuelta queda como un movimiento.
 * Lee `ubicaciones` de las props de la página (Depósito, ficha e historial de mantenimiento).
 */
export default function ModalVolverAlta({ abierto, onCerrar, equipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Volver a dar de alta"
      descripcion={equipo ? `${equipo.nombre} · N.º ${equipo.numero_inventario}` : undefined}
    >
      {equipo && <Formulario equipo={equipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
