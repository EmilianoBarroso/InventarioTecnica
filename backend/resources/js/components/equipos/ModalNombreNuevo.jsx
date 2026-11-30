import { useState } from 'react'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import { buscarParecida } from '@/lib/utils'

/**
 * Textos de cada ventana. `femenino` cambia «la misma / el mismo», «Elegila / Elegilo»…
 * El área y el sector usan esta misma ventana.
 */
export const NOMBRE_NUEVO = {
  area: {
    id: 'area-nueva',
    titulo: 'Agregar un área nueva',
    descripcion: () => 'Revisá que no esté ya en la lista: así los equipos no quedan repartidos en áreas duplicadas.',
    etiqueta: 'Nombre del área',
    ayuda: 'Escribila completa, por ejemplo «Pediatría».',
    ejemplo: 'Ej.: Pediatría',
    boton: 'Agregar área',
    femenino: true,
  },
  sector: {
    id: 'sector-nuevo',
    titulo: 'Agregar un sector nuevo',
    descripcion: (area) =>
      `Se agrega al área «${area}». Revisá que no esté ya en la lista: así los equipos no quedan repartidos en sectores duplicados.`,
    etiqueta: 'Nombre del sector',
    ayuda: 'Escribilo completo, por ejemplo «Box 3».',
    ejemplo: 'Ej.: Box 3',
    boton: 'Agregar sector',
    femenino: false,
  },
}

function Formulario({ textos, existentes, onUsar, onAgregar, onCerrar }) {
  const [nombre, setNombre] = useState('')
  const limpio = nombre.trim()
  const parecida = buscarParecida(limpio, existentes)
  const f = textos.femenino

  const agregar = (evento) => {
    evento.preventDefault()
    // En React los eventos suben por el árbol de componentes aunque la ventana esté en otro lugar del DOM:
    // sin esto, también se enviaría el formulario del asistente que la contiene.
    evento.stopPropagation()
    if (!limpio || parecida?.exacta) return
    onAgregar(limpio)
  }

  return (
    <form id={`form-${textos.id}`} onSubmit={agregar} noValidate>
      <Field id={textos.id} etiqueta={textos.etiqueta} requerido ayuda={textos.ayuda}>
        <Input
          id={textos.id}
          value={nombre}
          onChange={(e) => setNombre(e.target.value)}
          placeholder={textos.ejemplo}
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
            ? `Eleg${f ? 'ila' : 'ilo'} de la lista en vez de crear ${f ? 'otra igual' : 'otro igual'}.`
            : `¿Es ${f ? 'la misma' : 'el mismo'}? Si no, podés crear${f ? 'la' : 'lo'} igual.`}
        </Alert>
      )}

      <div className="flex flex-wrap justify-end gap-2 pt-5 pb-1">
        <Button variante="fantasma" onClick={onCerrar}>
          Cancelar
        </Button>
        <Button type="submit" icono="add" disabled={!limpio || Boolean(parecida?.exacta)}>
          {textos.boton}
        </Button>
      </div>
    </form>
  )
}

/**
 * Ventana para agregar un área o un sector nuevo (`que`: 'area' | 'sector'). Avisa si el nombre ya existe o se
 * parece a uno de `existentes` (para el sector, solo los de su área, que llega en `area`).
 */
export default function ModalNombreNuevo({ que, area, abierto, onCerrar, existentes, onUsar, onAgregar }) {
  const textos = NOMBRE_NUEVO[que]
  return (
    <Modal abierto={abierto} onCerrar={onCerrar} titulo={textos.titulo} descripcion={textos.descripcion(area)}>
      <Formulario textos={textos} existentes={existentes} onUsar={onUsar} onAgregar={onAgregar} onCerrar={onCerrar} />
    </Modal>
  )
}
