import { router } from '@inertiajs/react'
import { useCallback, useMemo, useRef, useState } from 'react'
import { useLocation } from '@/lib/navegacion'

/**
 * Filtros guardados en la URL (?q=…&estado=…&pagina=2), así al volver atrás
 * o compartir el enlace se mantiene la vista.
 * Cambiar cualquier filtro vuelve a la página 1.
 *
 * El estado vive en la pantalla (para que escribir sea inmediato) y la dirección se actualiza
 * sin pedir nada al servidor: la lista ya llegó completa con la página.
 */
export function useFiltros(porDefecto) {
  const { pathname, search } = useLocation()
  const [params, setParams] = useState(() => new URLSearchParams(search))
  const clave = JSON.stringify(porDefecto)

  const filtros = useMemo(() => {
    const base = JSON.parse(clave)
    const resultado = { ...base, pagina: Number(params.get('pagina')) || 1 }
    for (const nombre of Object.keys(base)) {
      if (params.has(nombre)) resultado[nombre] = params.get(nombre)
    }
    return resultado
  }, [params, clave])

  // Los parámetros más nuevos, incluso los que todavía no se dibujaron: si se cambian varios filtros en el
  // mismo instante («Limpiar filtros»), cada cambio parte del anterior y no se pierde ninguno.
  const ultimos = useRef(params)

  const setFiltro = useCallback(
    (nombre, valor) => {
      const base = JSON.parse(clave)
      const nuevos = new URLSearchParams(ultimos.current)
      if (valor === '' || valor === null || valor === undefined || String(valor) === String(base[nombre] ?? '')) {
        nuevos.delete(nombre)
      } else {
        nuevos.set(nombre, String(valor))
      }
      if (nombre !== 'pagina') nuevos.delete('pagina')
      if (nombre === 'pagina' && Number(valor) === 1) nuevos.delete('pagina')
      ultimos.current = nuevos
      setParams(nuevos)
      const consulta = nuevos.toString()
      router.replace({ url: consulta ? `${pathname}?${consulta}` : pathname, preserveState: true, preserveScroll: true })
    },
    [clave, pathname],
  )

  return [filtros, setFiltro]
}

/** Recorta una lista a la página pedida. */
export function paginar(lista, pagina, porPagina) {
  const paginas = Math.max(1, Math.ceil(lista.length / porPagina))
  const actual = Math.min(Math.max(1, pagina), paginas)
  return {
    items: lista.slice((actual - 1) * porPagina, actual * porPagina),
    pagina: actual,
    total: lista.length,
  }
}
