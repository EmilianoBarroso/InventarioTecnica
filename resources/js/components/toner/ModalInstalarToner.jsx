import { useState } from 'react'
import AvisoRegistro from '@/components/equipos/AvisoRegistro'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input, Select } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { useFormulario } from '@/hooks/useFormulario'
import { fechaCorta, hoyISO } from '@/lib/fechas'
import { numero } from '@/lib/numeros'
import { tonerApi } from '@/services/toner'

const esEntero = (texto) => /^\d+$/.test(String(texto).trim())

function Formulario({ impresoras, toners, impresora, toner, onCerrar, onGuardado }) {
  const inicial = impresora ?? (impresoras.length === 1 ? impresoras[0] : null)
  const [elegidaPorUsuario, setElegidaPorUsuario] = useState(false)
  const { campo, valores, cambiar, errores, errorGeneral, enviando, enviar } = useFormulario(
    {
      equipo_id: inicial ? String(inicial.id) : '',
      // Viene elegido el tóner que usa la impresora; si se elige otro, pasa a ser el que usa.
      toner_id: toner ? String(toner.id) : inicial?.toner_id ? String(inicial.toner_id) : '',
      fecha: hoyISO(),
      contador: '',
      paginas: '',
    },
    (v) => {
      const instalado = impresoras.find((i) => String(i.id) === v.equipo_id)?.instalado
      const menor = instalado && esEntero(v.contador) && Number(v.contador) < instalado.contador
      return {
        ...(!v.equipo_id && { equipo_id: 'Elegí la impresora.' }),
        ...(!v.toner_id && { toner_id: 'Elegí el tóner.' }),
        ...(!v.fecha && { fecha: 'Indicá una fecha válida.' }),
        ...(v.fecha > hoyISO() && { fecha: 'La fecha no puede ser futura.' }),
        ...(instalado && v.fecha && v.fecha < instalado.fecha && {
          fecha: `La fecha no puede ser anterior a la instalación del tóner actual (${fechaCorta(instalado.fecha)}).`,
        }),
        ...(!v.contador.trim()
          ? { contador: 'Indicá el contador de páginas.' }
          : !esEntero(v.contador) && { contador: 'El contador tiene que ser un número entero, 0 o más.' }),
        ...(menor && !esEntero(v.paginas) && {
          paginas: `El contador es menor que el de la instalación (${numero(instalado.contador)}): indicá cuántas páginas imprimió según el informe.`,
        }),
      }
    },
  )

  const elegida = impresoras.find((i) => String(i.id) === valores.equipo_id)
  const elegido = toners.find((t) => String(t.id) === valores.toner_id)
  const instalado = elegida?.instalado
  const contadorValido = esEntero(valores.contador)
  const contador = contadorValido ? Number(valores.contador) : null
  const menor = Boolean(instalado && contador !== null && contador < instalado.contador)

  const elegirImpresora = (e) => {
    const id = e.target.value
    cambiar('equipo_id', id)
    // Mientras no se haya elegido otro tóner a mano, se sigue el de la impresora.
    const nueva = impresoras.find((i) => String(i.id) === id)
    if (!elegidaPorUsuario && !toner) cambiar('toner_id', nueva?.toner_id ? String(nueva.toner_id) : '')
  }

  const guardar = async (v) => {
    await tonerApi.instalar({ ...v, paginas: menor ? v.paginas : '' })
    onGuardado(elegida, elegido)
  }

  return (
    <form id="form-instalar" onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}
      <div className="grid gap-4 sm:grid-cols-2">
        <Field id="equipo_id" etiqueta="Impresora" requerido error={errores.equipo_id} className="sm:col-span-2">
          <Select
            {...campo('equipo_id')}
            onChange={elegirImpresora}
            placeholder="Elegí la impresora"
            opciones={impresoras.map((i) => ({ valor: String(i.id), etiqueta: `${i.nombre} · N.º ${i.numero_inventario}` }))}
            disabled={Boolean(impresora)}
            aria-required
          />
        </Field>
        <Field id="toner_id" etiqueta="Tóner que se instala" requerido error={errores.toner_id} className="sm:col-span-2">
          <Select
            {...campo('toner_id')}
            onChange={(e) => {
              setElegidaPorUsuario(true)
              cambiar('toner_id', e.target.value)
            }}
            placeholder="Elegí el tóner"
            opciones={toners.map((t) => ({
              valor: String(t.id),
              etiqueta: `${t.marca} ${t.modelo} · stock ${t.cantidad}`,
              deshabilitada: t.cantidad < 1,
            }))}
            disabled={Boolean(toner)}
            aria-required
          />
        </Field>
        <Field id="fecha" etiqueta="Fecha" requerido error={errores.fecha}>
          <Input {...campo('fecha')} type="date" max={hoyISO()} min={instalado?.fecha} />
        </Field>
        <Field
          id="contador"
          etiqueta="Contador de páginas"
          requerido
          error={errores.contador}
          ayuda="El total que dice el informe de la impresora."
        >
          <Input {...campo('contador', { ayuda: true })} type="number" min="0" step="1" inputMode="numeric" autoFocus />
        </Field>
      </div>

      {instalado && (
        <Alert tono="info">
          Se reemplaza <strong>{instalado.toner}</strong>, instalado el {fechaCorta(instalado.fecha)} con{' '}
          {numero(instalado.contador)} páginas.
          {contador !== null && !menor && (
            <>
              {' '}
              Imprimió <strong>{numero(contador - instalado.contador)}</strong> páginas.
            </>
          )}
        </Alert>
      )}

      {menor && (
        <Field
          id="paginas"
          etiqueta="Páginas impresas"
          requerido
          error={errores.paginas}
          ayuda="Copialas del informe de la impresora."
        >
          <Input {...campo('paginas', { ayuda: true })} type="number" min="0" step="1" inputMode="numeric" />
        </Field>
      )}

      <p className="text-sm text-muted">
        Baja una unidad del stock{elegido ? <> de <strong className="font-semibold text-title">{elegido.marca} {elegido.modelo}</strong> (quedan {Math.max(elegido.cantidad - 1, 0)})</> : ''}.
      </p>
      <AvisoRegistro />
      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="print" cargando={enviando}>
          {instalado ? 'Cambiar tóner' : 'Instalar tóner'}
        </Button>
      </div>
    </form>
  )
}

/**
 * «Instalar tóner»: cierra el que tenía la impresora (con la misma fecha y contador) y abre el nuevo; baja el stock.
 * Con `impresora` o `toner` ya elegidos, no se cambian. `impresoras`: solo las de alta, con su tóner instalado.
 */
export default function ModalInstalarToner({ abierto, onCerrar, impresoras, toners, impresora = null, toner = null, onGuardado }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Instalar tóner"
      descripcion="Se registra en qué impresora se usa y con qué contador, para medir cuánto rinde."
      ancho="max-w-xl"
    >
      <Formulario
        impresoras={impresoras}
        toners={toners}
        impresora={impresora}
        toner={toner}
        onCerrar={onCerrar}
        onGuardado={onGuardado}
      />
    </Modal>
  )
}
