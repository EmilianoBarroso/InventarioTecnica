import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { buscarParecida } from '@/lib/utils'
import { ubicacionesApi } from '@/services/ubicaciones'

/** Aviso de un nombre parecido a uno que ya existe, con el botón para usar ese. */
function Parecido({ nombre, onUsar }) {
  return (
    <Alert
      tono="aviso"
      titulo={`¿Quisiste decir «${nombre}»?`}
      accion={
        <Button variante="contorno" forma="esquinas" tamano="sm" onClick={onUsar}>
          Usar «{nombre}»
        </Button>
      }
    />
  )
}

function Formulario({ ubicaciones, onCerrar, onGuardado }) {
  const nombres = ubicaciones.map((a) => a.nombre)
  // Lo mismo que `UbicacionService::crear()`: si el área ya existe se usa esa, y el sector no puede repetirse en ella.
  const existente = (area) => {
    const parecida = buscarParecida(area.trim(), nombres)
    return parecida?.exacta ? ubicaciones.find((a) => a.nombre === parecida.nombre) : null
  }
  const { valores, cambiar, campo, errores, errorGeneral, enviando, enviar } = useFormulario({ area: '', sector: '' }, (v) => {
    const area = existente(v.area)
    const repetido = area && buscarParecida(v.sector.trim(), area.sectores.map((s) => s.nombre))
    return {
      ...(!v.area.trim() && { area: 'Indicá el área.' }),
      ...(!v.sector.trim() && { sector: 'Indicá el sector.' }),
      ...(repetido?.exacta && { sector: `El sector «${repetido.nombre}» ya existe en «${area.nombre}».` }),
    }
  })

  const area = existente(valores.area)
  const areaParecida = !area && buscarParecida(valores.area.trim(), nombres)
  const sectorParecido = area && buscarParecida(valores.sector.trim(), area.sectores.map((s) => s.nombre))

  const guardar = async (v) => {
    const datos = { area: area?.nombre ?? v.area.trim(), sector: v.sector.trim() }
    await ubicacionesApi.crear(datos)
    onGuardado(datos)
  }

  return (
    <form onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}
      <Field id="area" etiqueta="Área" requerido error={errores.area} ayuda={area ? 'Ya existe: se le agrega el sector.' : undefined}>
        <Input
          {...campo('area', { ayuda: Boolean(area) })}
          list="areas-existentes"
          placeholder="Ej.: Pediatría"
          maxLength={120}
          autoComplete="off"
          autoFocus
        />
        <datalist id="areas-existentes">
          {nombres.map((n) => (
            <option key={n} value={n} />
          ))}
        </datalist>
      </Field>
      {areaParecida && <Parecido nombre={areaParecida.nombre} onUsar={() => cambiar('area', areaParecida.nombre)} />}

      <Field id="sector" etiqueta="Sector" requerido error={errores.sector}>
        <Input {...campo('sector')} placeholder="Ej.: Box 3" maxLength={120} autoComplete="off" />
      </Field>
      {sectorParecido && !sectorParecido.exacta && (
        <Parecido nombre={sectorParecido.nombre} onUsar={() => cambiar('sector', sectorParecido.nombre)} />
      )}

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="add" cargando={enviando}>
          Agregar
        </Button>
      </div>
    </form>
  )
}

/**
 * «Área nueva» (solo el administrador): crea un área con un sector, o le suma un sector a un área que ya existe.
 * Los usuarios solo eligen de lo que se carga acá. `ubicaciones`: las áreas que hay, con sus sectores.
 */
export default function ModalAreaNueva({ abierto, onCerrar, ubicaciones, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Área nueva"
      descripcion="Si el área ya existe, se le agrega el sector. Los usuarios solo pueden elegir de lo que cargás acá."
    >
      <Formulario ubicaciones={ubicaciones} onCerrar={onCerrar} onGuardado={onGuardado} />
    </Modal>
  )
}
