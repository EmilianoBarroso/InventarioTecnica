import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { tonerApi } from '@/services/toner'

function FormularioToner({ toner, onCerrar, onGuardado }) {
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario({
    marca: toner?.marca ?? '',
    modelo: toner?.modelo ?? '',
    cantidad: String(toner?.cantidad ?? 0),
    minimo: String(toner?.minimo ?? 1),
  })

  const guardar = async (valores) => {
    if (toner) await tonerApi.actualizar(toner.id, valores)
    else await tonerApi.crear(valores)
    onGuardado({ ...toner, ...valores })
  }

  return (
    <form id="form-toner" onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}
      <div className="grid gap-4 sm:grid-cols-2">
        <Field id="marca" etiqueta="Marca" requerido error={errores.marca}>
          <Input {...campo('marca')} placeholder="Ej.: HP" maxLength={80} autoComplete="off" autoFocus />
        </Field>
        <Field id="modelo" etiqueta="Modelo" requerido error={errores.modelo}>
          <Input {...campo('modelo')} placeholder="Ej.: CF258A" maxLength={80} autoComplete="off" />
        </Field>
        <Field id="cantidad" etiqueta="Cantidad en stock" requerido error={errores.cantidad}>
          <Input {...campo('cantidad')} type="number" min="0" step="1" inputMode="numeric" />
        </Field>
        <Field
          id="minimo"
          etiqueta="Mínimo"
          requerido
          error={errores.minimo}
          ayuda="Por debajo de este número se avisa que hay que pedir."
        >
          <Input {...campo('minimo', { ayuda: true })} type="number" min="0" step="1" inputMode="numeric" />
        </Field>
      </div>
      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="save" cargando={enviando}>
          {toner ? 'Guardar los cambios' : 'Agregar tóner'}
        </Button>
      </div>
    </form>
  )
}

/** Alta y edición de un tóner (`toner` null = uno nuevo). */
export function ModalToner({ abierto, onCerrar, toner = null, onGuardado }) {
  return (
    <Modal abierto={abierto} onCerrar={onCerrar} titulo={toner ? 'Editar tóner' : 'Nuevo tóner'} ancho="max-w-xl">
      <FormularioToner toner={toner} onCerrar={onCerrar} onGuardado={onGuardado} />
    </Modal>
  )
}

function FormularioMovimiento({ toner, tipo, onCerrar, onGuardado }) {
  const salida = tipo === 'salida'
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario({ cantidad: '1' })

  const guardar = async ({ cantidad }) => {
    await tonerApi.registrarMovimiento(toner.id, tipo, cantidad)
    const n = Number(cantidad)
    onGuardado({ ...toner, cantidad: tipo === 'salida' ? toner.cantidad - n : toner.cantidad + n }, n)
  }

  return (
    <form id="form-movimiento" onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}
      <p className="text-sm text-muted">
        Stock actual: <strong className="font-semibold text-title">{toner.cantidad}</strong> · Mínimo:{' '}
        <strong className="font-semibold text-title">{toner.minimo}</strong>
      </p>
      <Field
        id="cantidad"
        etiqueta={salida ? 'Cuántos se usaron' : 'Cuántos llegaron'}
        requerido
        error={errores.cantidad}
      >
        <Input {...campo('cantidad')} type="number" min="1" step="1" inputMode="numeric" autoFocus />
      </Field>
      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono={salida ? 'remove' : 'add'} cargando={enviando}>
          {salida ? 'Registrar salida' : 'Registrar entrada'}
        </Button>
      </div>
    </form>
  )
}

/** Entrada (llegó tóner) o salida (se usó). */
export function ModalMovimiento({ abierto, onCerrar, toner, tipo, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo={tipo === 'salida' ? 'Salida de tóner' : 'Entrada de tóner'}
      descripcion={toner ? `${toner.marca} ${toner.modelo}` : undefined}
      ancho="max-w-sm"
    >
      {toner && <FormularioMovimiento toner={toner} tipo={tipo} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
