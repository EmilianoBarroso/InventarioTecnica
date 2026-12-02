import { useCallback, useMemo, useState } from 'react'
import { TemaContext } from './contextos'

const CLAVE = 'inventario-tecnica:tema'

export default function TemaProvider({ children }) {
  // index.html ya aplicó la clase .dark antes de pintar; acá solo se lee.
  const [oscuro, setOscuro] = useState(() => document.documentElement.classList.contains('dark'))

  const alternar = useCallback(() => {
    setOscuro((actual) => {
      const nuevo = !actual
      document.documentElement.classList.toggle('dark', nuevo)
      try {
        localStorage.setItem(CLAVE, nuevo ? 'oscuro' : 'claro')
      } catch {
        // Sin almacenamiento: el tema dura hasta recargar.
      }
      return nuevo
    })
  }, [])

  const valor = useMemo(() => ({ oscuro, alternar }), [oscuro, alternar])
  return <TemaContext.Provider value={valor}>{children}</TemaContext.Provider>
}
