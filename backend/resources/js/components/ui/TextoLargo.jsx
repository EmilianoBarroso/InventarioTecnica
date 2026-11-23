import { useLayoutEffect, useRef, useState } from 'react'
import { cn } from '@/lib/utils'

/** Texto que, si no entra en `lineas` renglones, se acorta y ofrece «Ver más» para desplegarlo hacia abajo. */
export default function TextoLargo({ children, lineas = 2, className }) {
  const [abierto, setAbierto] = useState(false)
  const [hayMas, setHayMas] = useState(false)
  const ref = useRef(null)

  // Solo se mide con el texto acortado: si algo queda cortado, se ofrece «Ver más».
  useLayoutEffect(() => {
    if (abierto || !ref.current) return
    setHayMas(ref.current.scrollHeight > ref.current.clientHeight + 1)
  }, [abierto, children])

  return (
    <div className={cn('max-w-full', className)}>
      <p ref={ref} className={cn('wrap-break-word', !abierto && (lineas === 3 ? 'line-clamp-3' : 'line-clamp-2'))}>
        {children}
      </p>
      {(hayMas || abierto) && (
        <button
          type="button"
          onClick={() => setAbierto((v) => !v)}
          aria-expanded={abierto}
          className="mt-1 rounded text-xs font-semibold text-primary hover:underline dark:text-primary-bright"
        >
          {abierto ? 'Ver menos' : 'Ver más'}
        </button>
      )}
    </div>
  )
}
