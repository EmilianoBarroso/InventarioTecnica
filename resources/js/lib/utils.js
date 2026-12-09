/** Une clases de Tailwind ignorando valores vacíos. */
export function cn(...clases) {
  return clases.filter(Boolean).join(' ')
}

/** Quita acentos y pasa a minúsculas, para buscar sin importar tildes. */
export function normalizar(texto) {
  return String(texto ?? '')
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .trim()
}

/** true si alguno de los campos contiene el texto buscado. */
export function coincide(busqueda, ...campos) {
  const q = normalizar(busqueda)
  if (!q) return true
  return campos.some((campo) => normalizar(campo).includes(q))
}

/** Como `normalizar`, y además sin signos ni espacios repetidos: «PC-ADM 04» y «pc adm 04» son iguales. */
export const simplificar = (texto) =>
  normalizar(texto)
    .replace(/[^a-z0-9 ]/g, ' ')
    .replace(/\s+/g, ' ')
    .trim()

/** Hasta cuántas sugerencias se muestran a la vez en los buscadores. */
const MAX_SUGERENCIAS = 6

/** Sugerencias para un buscador: los elementos que coinciden con lo escrito, ya con la forma que pide <Buscador>. */
export function sugerir(elementos, escrito, campos, aSugerencia) {
  if (!normalizar(escrito)) return []
  return elementos
    .filter((e) => coincide(escrito, ...campos(e)))
    .slice(0, MAX_SUGERENCIAS)
    .map(aSugerencia)
}

const limpio = simplificar

/** Distancia de Levenshtein: cuántas letras hay que cambiar para pasar de una palabra a otra. */
function distancia(a, b) {
  const fila = Array.from({ length: b.length + 1 }, (_, j) => j)
  for (let i = 1; i <= a.length; i++) {
    let anterior = fila[0]
    fila[0] = i
    for (let j = 1; j <= b.length; j++) {
      const guardado = fila[j]
      fila[j] = Math.min(fila[j] + 1, fila[j - 1] + 1, anterior + (a[i - 1] === b[j - 1] ? 0 : 1))
      anterior = guardado
    }
  }
  return fila[b.length]
}

/**
 * Busca en una lista de nombres uno igual o parecido al escrito.
 * Devuelve { nombre, exacta } o null.
 * «Igual» ignora mayúsculas, tildes y signos; «parecido» es una diferencia de 1 o 2 letras,
 * o que uno contenga al otro (p. ej. «Internación 2» y «Internación 2.º piso»).
 */
export function buscarParecida(escrito, lista) {
  const q = limpio(escrito)
  if (!q) return null

  const exacta = lista.find((n) => limpio(n) === q)
  if (exacta) return { nombre: exacta, exacta: true }

  const parecida = lista.find((n) => {
    const l = limpio(n)
    if (Math.min(l.length, q.length) >= 4 && (l.includes(q) || q.includes(l))) return true
    return distancia(l, q) <= (Math.max(l.length, q.length) >= 8 ? 2 : 1)
  })
  return parecida ? { nombre: parecida, exacta: false } : null
}

/** Nombres únicos (sin importar mayúsculas ni tildes), ordenados. */
export function unicos(nombres) {
  const mapa = new Map()
  for (const n of nombres) if (n && !mapa.has(normalizar(n))) mapa.set(normalizar(n), n)
  return [...mapa.values()].sort((a, b) => a.localeCompare(b, 'es'))
}
