import { useEffect, useId, useRef } from 'react'
import { createPortal } from 'react-dom'
import { cn } from '@/lib/utils'
import Button, { IconButton } from './Button'
import Icon from './Icon'

/** Ventana modal sobre <dialog> nativo: atrapa el foco y se cierra con Esc o tocando afuera. */
export default function Modal({ abierto, onCerrar, titulo, descripcion, children, pie, ancho = 'max-w-lg' }) {
  const ref = useRef(null)
  const idTitulo = useId()

  useEffect(() => {
    const dialogo = ref.current
    if (!dialogo) return
    if (abierto && !dialogo.open) dialogo.showModal()
    if (!abierto && dialogo.open) dialogo.close()
  }, [abierto])

  // Se dibuja en <body> para que nunca quede dentro de un <form> (los formularios no se anidan).
  return createPortal(
    <dialog
      ref={ref}
      aria-labelledby={idTitulo}
      onCancel={(e) => {
        // Solo el Esc de esta ventana: si hay otra abierta encima (dibujada desde esta), su evento también llega
        // acá por el árbol de React, y no tiene que cerrar las dos.
        if (e.target !== ref.current) return
        e.preventDefault()
        onCerrar()
      }}
      onClick={(e) => {
        if (e.target === ref.current) onCerrar()
      }}
      className={cn(
        'm-auto w-[calc(100%-2rem)] rounded-2xl border border-line-soft bg-card p-0 text-ink shadow-[0_24px_60px_rgba(0,40,74,0.25)] backdrop:backdrop-blur-[1px]',
        ancho,
      )}
    >
      {abierto && (
        <div className="flex max-h-[85dvh] flex-col">
          <div className="flex items-start justify-between gap-4 px-6 pt-5 pb-4">
            <div>
              <h2 id={idTitulo} className="text-base font-black text-title">
                {titulo}
              </h2>
              {descripcion && <p className="mt-1 text-sm text-muted">{descripcion}</p>}
            </div>
            <IconButton icono="close" etiqueta="Cerrar" onClick={onCerrar} className="-mt-1 -mr-2" />
          </div>
          <div className="overflow-y-auto px-6 pb-2">{children}</div>
          {pie && <div className="flex flex-wrap justify-end gap-2 px-6 pt-4 pb-5">{pie}</div>}
        </div>
      )}
    </dialog>,
    document.body,
  )
}

/** Confirmación antes de una acción (eliminar, dar de baja, registrar devolución…). */
export function Confirmar({
  abierto,
  onCerrar,
  onConfirmar,
  titulo,
  children,
  textoConfirmar = 'Confirmar',
  variante = 'peligro',
  icono = 'warning',
  cargando = false,
}) {
  const tonoIcono =
    variante === 'peligro'
      ? 'bg-peligro-soft text-peligro dark:bg-peligro/20 dark:text-[#f8a59d]'
      : 'bg-primary-faint text-primary dark:bg-primary-bright/15 dark:text-[#a9c6e6]'
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo={titulo}
      ancho="max-w-md"
      pie={
        <>
          <Button variante="fantasma" onClick={onCerrar} disabled={cargando}>
            Cancelar
          </Button>
          <Button variante={variante} onClick={onConfirmar} cargando={cargando} autoFocus>
            {textoConfirmar}
          </Button>
        </>
      }
    >
      <div className="flex gap-3">
        <span className={cn('grid size-9 shrink-0 place-items-center rounded-full', tonoIcono)}>
          <Icon name={icono} relleno size={20} />
        </span>
        <div className="text-sm text-ink">{children}</div>
      </div>
    </Modal>
  )
}
