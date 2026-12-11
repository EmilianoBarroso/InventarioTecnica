// Las fechas se guardan como texto 'AAAA-MM-DD' (igual que una columna DATE de Laravel).
// Se interpretan siempre en hora local para que no se corran un día.

function aFecha(iso) {
  if (!iso) return null
  const [a, m, d] = String(iso).slice(0, 10).split('-').map(Number)
  return new Date(a, m - 1, d)
}

function aISO(fecha) {
  const a = fecha.getFullYear()
  const m = String(fecha.getMonth() + 1).padStart(2, '0')
  const d = String(fecha.getDate()).padStart(2, '0')
  return `${a}-${m}-${d}`
}

export function hoyISO() {
  return aISO(new Date())
}

export function sumarDias(iso, dias) {
  const f = aFecha(iso)
  f.setDate(f.getDate() + dias)
  return aISO(f)
}

const capitalizar = (t) => t.charAt(0).toUpperCase() + t.slice(1)

const largo = new Intl.DateTimeFormat('es-AR', {
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric',
})
const medio = new Intl.DateTimeFormat('es-AR', { day: 'numeric', month: 'short', year: 'numeric' })
const corta = new Intl.DateTimeFormat('es-AR', { day: '2-digit', month: '2-digit', year: 'numeric' })
const mesCorto = new Intl.DateTimeFormat('es-AR', { month: 'short' })
const mesLargo = new Intl.DateTimeFormat('es-AR', { month: 'long', year: 'numeric' })
const mesSolo = new Intl.DateTimeFormat('es-AR', { month: 'long' })
const semanaCorta = new Intl.DateTimeFormat('es-AR', { weekday: 'short' })
const semanaLarga = new Intl.DateTimeFormat('es-AR', { weekday: 'long' })

/** 'AAAA-MM-DD' → Date en hora local. */
export function fechaDe(iso) {
  return aFecha(iso)
}

/** «lun 7» */
export function diaCorto(iso) {
  const f = aFecha(iso)
  return `${semanaCorta.format(f).replace('.', '')} ${f.getDate()}`
}

/** «Lunes 7 de diciembre» */
export function diaLargo(iso) {
  const f = aFecha(iso)
  return `${capitalizar(semanaLarga.format(f))} ${f.getDate()} de ${mesSolo.format(f)}`
}

/** «1–7 dic», dentro de un mismo mes. */
export function rangoCorto(desde, hasta) {
  const [a, b] = [aFecha(desde), aFecha(hasta)]
  const dias = desde === hasta ? a.getDate() : `${a.getDate()}–${b.getDate()}`
  return `${dias} ${nombreMesCorto(b)}`
}

/** «Del 1 al 7 de diciembre», dentro de un mismo mes. */
export function rangoLargo(desde, hasta) {
  const [a, b] = [aFecha(desde), aFecha(hasta)]
  return desde === hasta ? `${a.getDate()} de ${mesSolo.format(a)}` : `Del ${a.getDate()} al ${b.getDate()} de ${mesSolo.format(b)}`
}

/** El título de un período de estadísticas: «Del 5 al 11 de diciembre de 2026», «Diciembre de 2026», «Julio a diciembre de 2026». */
export function etiquetaPeriodo({ tipo, desde, hasta }) {
  const [a, b] = [aFecha(desde), aFecha(hasta)]
  if (tipo === 'mensual') return nombreMesLargo(a)
  const otroAnio = a.getFullYear() !== b.getFullYear()
  if (tipo === 'semanal') {
    const mes = a.getMonth() !== b.getMonth() ? ` de ${mesSolo.format(a)}` : ''
    const anio = otroAnio ? ` de ${a.getFullYear()}` : ''
    return `Del ${a.getDate()}${mes}${anio} al ${b.getDate()} de ${mesSolo.format(b)} de ${b.getFullYear()}`
  }
  return `${capitalizar(mesSolo.format(a))}${otroAnio ? ` de ${a.getFullYear()}` : ''} a ${mesSolo.format(b)} de ${b.getFullYear()}`
}

/** «Jueves, 22 de octubre de 2026» */
export function fechaLarga(iso) {
  const f = aFecha(iso)
  return f ? capitalizar(largo.format(f)) : '—'
}

/** «22 oct 2026» */
export function fechaMedia(iso) {
  const f = aFecha(iso)
  return f ? medio.format(f).replace('.', '') : '—'
}

/** «30/11/2026» */
export function fechaCorta(iso) {
  const f = aFecha(iso)
  return f ? corta.format(f) : '—'
}

/** «30/11/2026 a las 10:32», desde un texto 'AAAA-MM-DD HH:MM'. */
export function fechaYHora(texto) {
  if (!texto) return '—'
  const [dia, hora] = String(texto).split(' ')
  return hora ? `${fechaCorta(dia)} a las ${hora}` : fechaCorta(dia)
}

/** «oct» */
export function nombreMesCorto(fecha) {
  return mesCorto.format(fecha).replace('.', '')
}

/** «Octubre de 2026» */
export function nombreMesLargo(fecha) {
  return capitalizar(mesLargo.format(fecha))
}
