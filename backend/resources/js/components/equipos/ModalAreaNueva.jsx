import { useState } from 'react'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { buscarParecida } from '@/lib/utils'

function Formulario({ existentes, onUsar, onAgregar, onCerrar }) {
  const [nombre, setNombre] = useState('')
  const limpio = nombre.trim()
  const parecida = buscarParecida(limpio, existentes)

  const agregar = (evento) => {
    evento.preventDefault()
    // En React los eventos suben por el árbol de componentes aunque la ventana esté en otro lugar del DOM:
    // sin esto, también se enviaría el formulario del asistente que la contiene.
    evento.stopPropagation()
    if (!limpio || parecida?.exacta) return
    onAgregar(limpio)
  }

  return (
    <form id="form-area-nueva" onSubmit={agregar} noValidate>
      <Field id="area-nueva" etiqueta="Nombre del área" requerido ayuda="Escribila completa, por ejemplo «Pediatría».">
        <Input
          id="area-nueva"
          value={nombre}
          onChange={(e) => setNombre(e.target.value)}
          placeholder="Ej.: Pediatría"
          maxLength={120}
          autoComplete="off"
          autoFocus
        />
      </Field>

      {parecida && (
        <Alert
          tono={parecida.exacta ? 'error' : 'aviso'}
          titulo={parecida.exacta ? `Ya existe «${parecida.nombre}»` : `Se parece a «${parecida.nombre}»`}
          className="mt-4"
          accion={
            <Button variante="contorno" forma="esquinas" tamano="sm" onClick={() => onUsar(parecida.nombre)}>
              Usar «{parecida.nombre}»
            </Button>
          }
        >
          {parecida.exacta
            ? 'Elegila de la lista en vez de crear otra igual.'
            : '¿Es la misma? Si no, podés crearla igual.'}
        </Alert>
      )}

      <div className="flex flex-wrap justify-end gap-2 pt-5 pb-1">
        <Button variante="fantasma" onClick={onCerrar}>
          Cancelar
        </Button>
        <Button type="submit" icono="add" disabled={!limpio || Boolean(parecida?.exacta)}>
          Agregar área
        </Button>
      </div>
    </form>
  )
}

/** Ventana para agregar un área nueva: avisa si ya existe o se parece a una existente. */
export default function ModalAreaNueva({ abierto, onCerrar, existentes, onUsar, onAgregar }) {
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo="Agregar un área nueva"
      descripcion="Revisá que no esté ya en la lista: así los equipos no quedan repartidos en áreas duplicadas."
    >
      <Formulario existentes={existentes} onUsar={onUsar} onAgregar={onAgregar} onCerrar={onCerrar} />
    </Modal>
  )
}
