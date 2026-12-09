import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { hoyISO } from '@/lib/fechas'
import { moneda, numero } from '@/lib/numeros'
import { tonerApi } from '@/services/toner'

// Los mismos mensajes que `TonerService`.
const esEntero = (texto) => /^\d+$/.test(String(texto).trim())

function FormularioToner({ toner, onCerrar, onGuardado }) {
  // Un modelo con compras o instalaciones ya no admite corregir el stock inicial: el stock sale de los movimientos.
  const pideStock = !toner || (toner.compradas === 0 && toner.consumidas === 0)
  const { campo, errores, errorGeneral, enviando, enviar } = useFormulario(
    {
      marca: toner?.marca ?? '',
      modelo: toner?.modelo ?? '',
      cantidad: String(toner?.stock_inicial ?? 0),
      minimo: String(toner?.minimo ?? 1),
    },
    (v) => ({
      ...(!v.marca.trim() && { marca: 'Indicá la marca.' }),
      ...(!v.modelo.trim() && { modelo: 'Indicá el modelo.' }),
      ...(pideStock && !esEntero(v.cantidad) && { cantidad: 'La cantidad tiene que ser un número entero, 0 o más.' }),
      ...(!esEntero(v.minimo) && { minimo: 'El mínimo tiene que ser un número entero, 0 o más.' }),
    }),
  )

  const guardar = async ({ cantidad, ...valores }) => {
    const datos = pideStock ? { ...valores, cantidad } : valores
    if (toner) await tonerApi.actualizar(toner.id, datos)
    else await tonerApi.crear(datos)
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
        {pideStock ? (
          <Field
            id="cantidad"
            etiqueta="Stock inicial"
            requerido
            error={errores.cantidad}
            ayuda="Las unidades que ya tenés. Después, el stock cambia con las compras y las instalaciones."
          >
            <Input {...campo('cantidad', { ayuda: true })} type="number" min="0" step="1" inputMode="numeric" />
          </Field>
        ) : (
          <div className="flex flex-col gap-1.5">
            <p className="text-sm font-semibold text-title">Stock</p>
            <p className="text-sm text-title tabular-nums">{numero(toner.cantidad)}</p>
            <p className="text-[13px] text-muted">El stock cambia con las compras y las instalaciones.</p>
          </div>
        )}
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

const precioValido = (texto) => /^\d+([.,]\d{1,2})?$/.test(String(texto).trim())
const aNumero = (texto) => Number(String(texto).trim().replace(',', '.'))

function FormularioCompra({ toner, onCerrar, onGuardado }) {
  const { campo, valores, errores, errorGeneral, enviando, enviar } = useFormulario(
    { fecha: hoyISO(), cantidad: '1', precio_unitario: '' },
    (v) => ({
      ...(!v.fecha && { fecha: 'Indicá una fecha válida.' }),
      ...(v.fecha > hoyISO() && { fecha: 'La fecha no puede ser futura.' }),
      ...((!esEntero(v.cantidad) || Number(v.cantidad) < 1) && {
        cantidad: 'Indicá cuántas unidades, un número entero de 1 o más.',
      }),
      ...(!v.precio_unitario.trim()
        ? { precio_unitario: 'Indicá el precio unitario.' }
        : (!precioValido(v.precio_unitario) || aNumero(v.precio_unitario) <= 0) && {
            precio_unitario: 'El precio tiene que ser un número mayor a 0, con hasta 2 decimales.',
          }),
    }),
  )

  const guardar = async (v) => {
    await tonerApi.registrarCompra(toner.id, v)
    onGuardado(toner, Number(v.cantidad))
  }

  const total =
    esEntero(valores.cantidad) && precioValido(valores.precio_unitario)
      ? Number(valores.cantidad) * aNumero(valores.precio_unitario)
      : null

  return (
    <form id="form-compra" onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}
      <p className="text-sm text-muted">
        Stock actual: <strong className="font-semibold text-title">{numero(toner.cantidad)}</strong> · Mínimo:{' '}
        <strong className="font-semibold text-title">{numero(toner.minimo)}</strong>
        {toner.ultimo_precio !== null && toner.ultimo_precio !== undefined && (
          <>
            {' '}
            · Última compra: <strong className="font-semibold text-title">{moneda(toner.ultimo_precio)}</strong> c/u
          </>
        )}
      </p>
      <div className="grid gap-4 sm:grid-cols-3">
        <Field id="fecha" etiqueta="Fecha de la compra" requerido error={errores.fecha}>
          <Input {...campo('fecha')} type="date" max={hoyISO()} />
        </Field>
        <Field id="cantidad" etiqueta="Cuántas llegaron" requerido error={errores.cantidad}>
          <Input {...campo('cantidad')} type="number" min="1" step="1" inputMode="numeric" autoFocus />
        </Field>
        <Field id="precio_unitario" etiqueta="Precio unitario ($)" requerido error={errores.precio_unitario}>
          <Input {...campo('precio_unitario')} type="number" min="0" step="0.01" inputMode="decimal" placeholder="0,00" />
        </Field>
      </div>
      <p className="text-sm text-muted" aria-live="polite">
        Total de la compra: <strong className="font-semibold text-title">{moneda(total)}</strong>
      </p>
      <AvisoRegistro />
      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="add" cargando={enviando}>
          Registrar compra
        </Button>
      </div>
    </form>
  )
}

/** «Registrar compra»: llegó tóner, con su fecha y precio unitario. */
export function ModalCompra({ abierto, onCerrar, toner, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Registrar compra"
      descripcion={toner ? `${toner.marca} ${toner.modelo}` : undefined}
      ancho="max-w-xl"
    >
      {toner && <FormularioCompra toner={toner} onCerrar={onCerrar} onGuardado={onGuardado} />}
    </Modal>
  )
}
