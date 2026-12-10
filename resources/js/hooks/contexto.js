import { router, usePage } from '@inertiajs/react'
import { useContext, useEffect } from 'react'
import { APP } from '@/config'
import { PaginaContext, TemaContext, ToastContext } from '@/context/contextos'

export const useTema = () => useContext(TemaContext)
export const useToast = () => useContext(ToastContext)

/** La sesión viene de Laravel con cada página: { usuario: { nombre, email, rol }, salir }. */
export function useAuth() {
  const { auth } = usePage().props
  return { usuario: auth.user, salir: () => router.post('/salir') }
}

/**
 * Lo que puede hacer el usuario de la sesión: `administrador` (eliminar, anular, «Técnicos») y `puedeEditar`
 * (todos salvo el visor, que solo consulta). Lo que no puede se oculta; el backend igual lo rechaza.
 */
export function usePermisos() {
  const { auth } = usePage().props
  return { administrador: Boolean(auth.user?.administrador), puedeEditar: Boolean(auth.user?.puedeEditar) }
}

/**
 * Define el encabezado de la página actual.
 * @param {{ titulo: string, subtitulo?: string, volver?: string, insignia?: { texto: string, tono: string } }} pagina
 */
export function usePagina(pagina) {
  const setPagina = useContext(PaginaContext)
  const clave = JSON.stringify(pagina)

  useEffect(() => {
    const datos = JSON.parse(clave)
    setPagina(datos)
    document.title = datos.titulo ? `${datos.titulo} · ${APP.nombre}` : APP.nombre
  }, [clave, setPagina])
}
