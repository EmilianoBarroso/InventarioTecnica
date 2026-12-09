import { esServidor, PRINCIPALES, camposObligatorios, esIpValida } from './equipo'
import { impresora } from './tipos/impresora'
import { pc, servidor } from './tipos/pc'
import { red, VARIANTES_RED } from './tipos/red'
import { telefono } from './tipos/telefono'
import { normalizar } from './utils'

// Configuración de cada tipo de equipo. Cada uno está en su archivo (lib/tipos/pc.js, impresora.js, telefono.js,
// red.js) y lo común en lib/tipos/comun.js. Con esto se arman el paso «Datos», el resumen, el listado, el
// historial de mantenimiento y las validaciones, así no hay una copia de cada pantalla por tipo.

export { OPCIONES_MANTENIMIENTO, TIPOS_MANTENIMIENTO } from './tipos/comun'
export { TIPOS_TELEFONO } from './tipos/telefono'

const vacio = (v) => !String(v ?? '').trim()

export const TIPOS = { pc, impresora, telefono, red }

export const LISTA_TIPOS = Object.values(TIPOS)

/**
 * La configuración que le corresponde a un equipo: la de su tipo o, si es un servidor o un equipo de red de un tipo ya
 * elegido, la de ese con sus palabras.
 */
export function configDe(tipo, equipo) {
  if (tipo === 'pc' && esServidor(equipo)) return servidor
  if (tipo === 'red') return VARIANTES_RED[equipo?.clasificacion] ?? red
  return TIPOS[tipo]
}

/** Los equipos de red no tienen mantenimiento (ver `TiposEquipo::conMantenimiento()`). */
export const conMantenimiento = (config) => config.conMantenimiento !== false

/** «de la PC», «del servidor». */
export const delEquipo = (config) => (config.articulo === 'la' ? `de la ${config.singular}` : `del ${config.singular}`)

/** El plural en minúscula para usar en medio de una frase; las siglas («PC») se respetan. */
export const pluralMin = (config) =>
  config.plural === config.plural.toUpperCase() ? config.plural : config.plural.toLowerCase()

/** Palabras que cambian con el género de cada tipo («la PC», «el teléfono»). `equipo`: para distinguir un servidor. */
export function generoDe(tipo, equipo) {
  const config = configDe(tipo, equipo)
  const f = config.articulo === 'la'
  return {
    config,
    este: f ? 'Esta' : 'Este',
    un: f ? 'una' : 'un',
    otra: f ? 'otra' : 'otro',
    cargada: f ? 'cargada' : 'cargado',
    dada: f ? 'Dada' : 'Dado',
    misma: f ? 'la misma' : 'el mismo',
    nombre: `${config.articulo} ${config.singular}`,
  }
}

// ------------------------------------------------------------------
// Validaciones. Las usa el asistente (en el navegador) y el servicio al guardar,
// igual que lo hará el FormRequest de Laravel.
// Las claves siguen el formato de Laravel: «componentes.0.tipo».
// ------------------------------------------------------------------

/** Valores vacíos de un formulario de alta, según el tipo. */
export function valoresVacios(tipo) {
  const valores = { area: '', area_nueva: false, sector: '', sector_nuevo: false }
  for (const c of TIPOS[tipo].campos) valores[c.campo] = ''
  // La piden los servidores, routers y access points (ver `PasoUbicacion`).
  if (tipo === 'pc' || tipo === 'red') valores.ubicacion_fisica = ''
  return valores
}

export function erroresDatos(tipo, d) {
  const errores = {}
  for (const c of configDe(tipo, d).campos) {
    if (c.visible && !c.visible(d)) continue
    if (c.requerido && vacio(d[c.campo])) errores[c.campo] = c.error ?? `Completá ${c.etiqueta.toLowerCase()}.`
    else if (c.campo === 'ip' && !vacio(d.ip) && !esIpValida(d.ip)) {
      errores.ip = 'Revisá la IP: son cuatro números del 0 al 255 separados por puntos.'
    } else if (c.validar && !vacio(d[c.campo])) {
      const error = c.validar(d[c.campo])
      if (error) errores[c.campo] = error
    }
  }
  return errores
}

/**
 * Área, sector y, en servidores, routers y access points, la ubicación física (los mismos mensajes que `EquipoBase`).
 * Sin área, el sector todavía no se puede elegir.
 */
export function erroresUbicacion(tipo, d) {
  const errores = {}
  if (vacio(d.area)) errores.area = 'Elegí el área donde está el equipo.'
  else if (vacio(d.sector)) errores.sector = 'Elegí el sector donde está el equipo.'
  const config = configDe(tipo, d)
  if (config.ubicacionFisica && vacio(d.ubicacion_fisica)) {
    errores.ubicacion_fisica = `Indicá dónde está instalado ${config.articulo} ${config.singular}.`
  }
  return errores
}

/** Los mismos mensajes que `PcService::erroresPropios()`. */
export function erroresComponentes(d) {
  const errores = {}
  const componentes = d.componentes ?? []
  for (const p of PRINCIPALES) {
    if (!componentes.some((c) => normalizar(c.tipo) === normalizar(p.tipo))) {
      errores.componentes ??= p.falta
    }
  }
  componentes.forEach((c, i) => {
    if (vacio(c.tipo)) errores[`componentes.${i}.tipo`] = 'Indicá qué componente es.'
    for (const [campo, mensaje] of Object.entries(camposObligatorios(c.tipo))) {
      if (vacio(c[campo])) errores[`componentes.${i}.${campo}`] = mensaje
    }
  })
  return errores
}
