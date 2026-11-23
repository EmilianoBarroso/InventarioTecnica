import { createContext } from 'react'

export const TemaContext = createContext(null)
export const ToastContext = createContext(null)
/** Lo usa AppLayout para que cada página defina el título del encabezado. */
export const PaginaContext = createContext(() => {})
