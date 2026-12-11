import { estaDeBaja } from '@/lib/equipo'
import { simplificar } from '@/lib/utils'

// Detecta si un equipo que se está cargando ya existe (por su N.º de inventario, su IP o, en teléfonos, su interno),
// para que quien carga no repita el mismo equipo por error. El nombre no se compara: puede repetirse.

const soloNumero = (texto) => simplificar(texto).replace(/\D/g, '').replace(/^0+/, '')

/** Compara dos números: 'igual', o 'parecido' si tienen el mismo número con otro formato («INV-0012» y «12»). */
function compararNumeros(escrito, existente) {
  const q = simplificar(escrito)
  const l = simplificar(existente)
  if (!q || !l) return null
  if (q === l) return 'igual'
  const n = soloNumero(q)
  return n && n === soloNumero(l) ? 'parecido' : null
}

/**
 * Equipos ya cargados que coinciden con lo que se está escribiendo.
 * Devuelve [{ equipo, exacta, motivos: ['el N.º de inventario'] }], las exactas primero.
 * Se compara el N.º de inventario, la IP y, en los teléfonos, también el N.º de interno.
 * `equipos`: los del mismo tipo. `idPropio`: el equipo que se está editando, para que no se compare consigo mismo.
 */
export function buscarCoincidencias(valores, equipos, idPropio = null, tipo = 'pc') {
  const esTelefono = tipo === 'telefono'
  const encontradas = []
  for (const equipo of equipos) {
    if (idPropio !== null && equipo.id === Number(idPropio)) continue
    const resultados = [['el N.º de inventario', compararNumeros(valores.numero_inventario, equipo.numero_inventario)]]
    // La baja libera el interno y la IP: solo se comparan contra los equipos de alta.
    if (!estaDeBaja(equipo)) {
      if (esTelefono) resultados.unshift(['el N.º de interno', compararNumeros(valores.interno, equipo.interno)])
      const ip = String(valores.ip ?? '').trim()
      if (ip && ip === equipo.ip) resultados.push(['la dirección IP', 'igual'])
    }
    const motivos = resultados.filter(([, r]) => r).map(([titulo]) => titulo)
    if (!motivos.length) continue
    encontradas.push({ equipo, exacta: resultados.some(([, r]) => r === 'igual'), motivos })
  }
  return encontradas.sort((a, b) => Number(b.exacta) - Number(a.exacta))
}
