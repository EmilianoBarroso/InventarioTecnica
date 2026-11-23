import { useCallback, useMemo, useRef, useState } from 'react'
import Icon from '@/components/ui/Icon'
import { cn } from '@/lib/utils'
import { ToastContext } from './contextos'

const DURACION_MS = 5000

const TONOS = {
  exito: { icono: 'check', circulo: 'bg-exito-soft text-exito dark:bg-exito/20 dark:text-[#7fdcb3]', barra: 'bg-exito' },
  error: { icono: 'priority_high', circulo: 'bg-peligro-soft text-peligro dark:bg-peligro/25 dark:text-[#f8a59d]', barra: 'bg-peligro' },
  aviso: { icono: 'warning', circulo: 'bg-secondary-faint text-secondary-dark dark:bg-secondary/20 dark:text-secondary', barra: 'bg-secondary' },
  info: { icono: 'info', circulo: 'bg-primary-faint text-primary dark:bg-primary-bright/20 dark:text-[#a9c6e6]', barra: 'bg-primary-light' },
}

export default function ToastProvider({ children }) {
  const [toasts, setToasts] = useState([])
  const contador = useRef(0)

  const quitar = useCallback((id) => setToasts((lista) => lista.filter((t) => t.id !== id)), [])

  const mostrar = useCallback(
    (tono, mensaje) => {
      const id = ++contador.current
      setToasts((lista) => [...lista.slice(-2), { id, tono, mensaje }])
      setTimeout(() => quitar(id), DURACION_MS)
    },
    [quitar],
  )

  const api = useMemo(
    () => ({
      exito: (m) => mostrar('exito', m),
      error: (m) => mostrar('error', m),
      aviso: (m) => mostrar('aviso', m),
      info: (m) => mostrar('info', m),
    }),
    [mostrar],
  )

  return (
    <ToastContext.Provider value={api}>
      {children}
      <div
        aria-live="polite"
        className="pointer-events-none fixed inset-x-4 bottom-4 z-[60] flex flex-col items-end gap-2 sm:left-auto sm:right-6 sm:bottom-6"
      >
        {toasts.map((t) => {
          const tono = TONOS[t.tono] ?? TONOS.info
          return (
            <div
              key={t.id}
              role={t.tono === 'error' ? 'alert' : 'status'}
              className="pointer-events-auto relative flex w-full max-w-sm animate-[aparecer_.2s_ease-out] items-center gap-3 overflow-hidden rounded-xl border border-line-soft bg-card py-3 pr-2 pl-3.5 shadow-[0_10px_30px_rgba(0,40,74,0.14)] sm:w-auto sm:min-w-80 dark:shadow-[0_10px_30px_rgba(0,0,0,0.5)]"
            >
              <span className={cn('grid size-7 shrink-0 place-items-center rounded-full', tono.circulo)}>
                <Icon name={tono.icono} size={18} />
              </span>
              <p className="flex-1 text-sm font-semibold text-title">{t.mensaje}</p>
              <button
                type="button"
                onClick={() => quitar(t.id)}
                className="grid size-8 shrink-0 place-items-center rounded-lg text-muted transition-colors hover:bg-hover hover:text-ink"
                aria-label="Cerrar aviso"
              >
                <Icon name="close" size={18} />
              </button>
              <span
                aria-hidden="true"
                className={cn('absolute inset-x-0 bottom-0 h-[3px] origin-left', tono.barra)}
                style={{ animation: `toast-progreso ${DURACION_MS}ms linear forwards` }}
              />
            </div>
          )
        })}
      </div>
    </ToastContext.Provider>
  )
}
