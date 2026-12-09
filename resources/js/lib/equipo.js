import { normalizar } from './utils'

// Lo propio de las PC (sistema operativo y componentes) y utilidades de IP.
// La configuración de cada tipo de equipo (PC, impresora, teléfono, equipo de red) está en tipos.js.

/**
 * Los sistemas operativos que se pueden elegir (lista cerrada). Equivale a `app/Support/SistemasOperativos.php`.
 * `tono`: el color de la insignia según su soporte (Windows 10 ya no tiene soporte; Windows 7, mucho menos).
 */
export const SISTEMAS_OPERATIVOS = [
  { valor: 'Windows 7', etiqueta: 'Windows 7', tono: 'peligro', ayuda: 'Sin soporte' },
  { valor: 'Windows 10', etiqueta: 'Windows 10', tono: 'aviso', ayuda: 'Sin soporte desde octubre de 2025' },
  { valor: 'Windows 11', etiqueta: 'Windows 11', tono: 'exito', ayuda: 'Con soporte' },
  { valor: 'Linux', etiqueta: 'Linux', tono: 'info', ayuda: 'Linux' },
]

export const sistemaOperativo = (valor) => SISTEMAS_OPERATIVOS.find((s) => s.valor === valor)

/** La clasificación de una PC (lista cerrada). Equivale a `Equipo::CLASIFICACIONES`. */
export const CLASIFICACIONES = [
  { valor: 'pc', etiqueta: 'PC' },
  { valor: 'servidor', etiqueta: 'Servidor' },
]

/** El tipo de un equipo de red (lista cerrada, en la misma columna). Equivale a `Equipo::CLASIFICACIONES_RED`. */
export const CLASIFICACIONES_RED = [
  { valor: 'router', etiqueta: 'Router' },
  { valor: 'switch', etiqueta: 'Switch' },
  { valor: 'access_point', etiqueta: 'Access Point' },
]

/** «Switch», «Access Point». */
export const tipoDeRed = (equipo) => CLASIFICACIONES_RED.find((c) => c.valor === equipo?.clasificacion)?.etiqueta ?? ''

/** Un servidor es una PC clasificada como tal. */
export const esServidor = (equipo) => equipo?.clasificacion === 'servidor'

/** Los movimientos de un equipo en el Depósito (las claves equivalen a las constantes de `EquipoMovimiento`). */
export const MOVIMIENTOS_DEPOSITO = {
  baja: { etiqueta: 'Baja', tono: 'peligro' },
  ubicacion: { etiqueta: 'Cambio de ubicación', tono: 'info' },
  alta: { etiqueta: 'Alta', tono: 'exito' },
}

/** Lo que suele pasarle a una PC que va a reparación (se puede escribir otro). */
export const MOTIVOS_REPARACION = [
  'No enciende',
  'No arranca el sistema',
  'Falla del disco',
  'Muy lenta',
  'Sin imagen',
  'No tiene red',
]

/** Dónde está un equipo, en una línea: «Guardia › Triage» (o solo el área, si no tiene sector). */
export const ubicacion = (e) => [e?.area, e?.sector].filter(Boolean).join(' › ')

/** Los equipos cargados antes de existir el estado cuentan como de alta. */
export const estaDeBaja = (equipo) => equipo?.estado === 'baja'

/** Una PC en reparación sigue de alta (está en el inventario) pero fuera de servicio por ahora. */
export const estaEnReparacion = (equipo) => equipo?.estado === 'reparacion'

/**
 * Componentes que se ofrecen en el paso «Componentes».
 * `principal`: siempre está, no se puede quitar y sus campos `requerido` son obligatorios (equivale a
 * `app/Support/ComponentesPrincipales.php`); `falta`: el error si no está. `inicial`: viene cargado al agregar una PC.
 * `multiple`: se puede agregar más de uno (los agregados piden los mismos campos). `etiqueta`: texto del botón.
 * `campos`: los campos propios del componente, en orden (sin `requerido`, son opcionales). `sugerencias`: se ofrecen
 * al escribir junto con lo ya cargado, pero se puede escribir otra cosa.
 * Sin `campos` (los «otros»): marca, nombre y modelo, con la marca obligatoria.
 */
export const COMPONENTES_SUGERIDOS = [
  {
    tipo: 'Procesador',
    principal: true,
    falta: 'Falta el procesador.',
    inicial: true,
    icono: 'memory',
    campos: [
      {
        campo: 'marca',
        etiqueta: 'Marca',
        ejemplo: 'Ej.: Intel',
        requerido: true,
        error: 'Indicá la marca.',
        opciones: ['Intel', 'AMD'],
      },
      {
        campo: 'modelo',
        etiqueta: 'Modelo o descripción',
        ejemplo: 'Ej.: Core i5-12500',
        requerido: true,
        error: 'Indicá el modelo o la descripción.',
        porMarca: {
          Intel: ['Core i3-10100', 'Core i3-12100', 'Core i5-10400', 'Core i5-12400', 'Core i5-12500', 'Core i7-12700'],
          AMD: ['Ryzen 3 3200G', 'Ryzen 5 5600G', 'Ryzen 5 5600', 'Ryzen 7 5700X'],
        },
      },
    ],
  },
  {
    tipo: 'Memoria RAM',
    etiqueta: 'RAM',
    principal: true,
    falta: 'Falta la memoria RAM.',
    multiple: true,
    icono: 'memory',
    campos: [
      {
        campo: 'nombre',
        etiqueta: 'Tipo de memoria',
        ejemplo: 'Ej.: DDR4',
        requerido: true,
        error: 'Indicá el tipo de memoria.',
        sugerencias: ['DDR3', 'DDR4', 'DDR5'],
      },
      {
        campo: 'modelo',
        etiqueta: 'Capacidad',
        ejemplo: 'Ej.: 8 GB',
        requerido: true,
        error: 'Indicá la capacidad.',
        sugerencias: ['4 GB', '8 GB', '16 GB', '32 GB'],
      },
      {
        campo: 'marca',
        etiqueta: 'Marca',
        ejemplo: 'Ej.: Kingston',
        opciones: ['Kingston', 'Crucial', 'Corsair', 'HyperX', 'Samsung', 'ADATA'],
      },
    ],
  },
  {
    tipo: 'Disco',
    principal: true,
    falta: 'Falta el disco.',
    multiple: true,
    icono: 'hard_drive',
    campos: [
      {
        campo: 'nombre',
        etiqueta: 'Tipo de disco',
        ejemplo: 'Ej.: SSD',
        requerido: true,
        error: 'Indicá el tipo de disco.',
        sugerencias: ['HDD', 'SSD', 'SSD NVMe'],
      },
      {
        campo: 'modelo',
        etiqueta: 'Capacidad',
        ejemplo: 'Ej.: 480 GB',
        requerido: true,
        error: 'Indicá la capacidad.',
        sugerencias: ['240 GB', '480 GB', '500 GB', '1 TB', '2 TB'],
      },
      {
        campo: 'marca',
        etiqueta: 'Marca',
        ejemplo: 'Ej.: Kingston',
        opciones: ['Kingston', 'Crucial', 'WD', 'Seagate', 'Samsung', 'ADATA', 'Toshiba'],
      },
    ],
  },
]

/**
 * Los otros componentes que se ofrecen al registrar un mantenimiento de PC, además de los principales (el procesador, la
 * RAM y el disco, de `PRINCIPALES`). «Otro componente…» permite escribir uno que no esté en la lista.
 */
export const OTROS_COMPONENTES = ['Fuente', 'Placa madre', 'Placa de video', 'Cooler', 'Lectora', 'Placa de red']

/** El valor de «Otro componente…» en el desplegable (no es un componente: pide escribir cuál es). */
export const OTRO_COMPONENTE = '__otro__'

// Repuestos habituales de cada «otro» componente: se ofrecen siempre en «Por cuál se reemplazó», aunque todavía no haya
// nada cargado, y se suman a lo que ya se escribió antes. (El procesador, la RAM y el disco piden sus campos.)
export const REPUESTOS_FRECUENTES = {
  Fuente: ['Fuente 500 W', 'Fuente 550 W', 'Fuente 600 W', 'Fuente 650 W', 'Fuente 750 W'],
  'Placa madre': ['Gigabyte H510M', 'ASUS Prime H610M', 'MSI B450M', 'ASRock B450M'],
  'Placa de video': ['NVIDIA GT 710', 'NVIDIA GT 1030', 'NVIDIA GTX 1650'],
  Cooler: ['Cooler Intel original', 'Cooler AMD original', 'Cooler Cooler Master Hyper 212'],
  Lectora: ['Lectora DVD-RW LG', 'Lectora DVD-RW ASUS'],
  'Placa de red': ['TP-Link TG-3468', 'Realtek RTL8111', 'Intel Gigabit CT'],
}

export const ACCIONES_COMPONENTE = [
  { valor: 'reemplazado', etiqueta: 'Reemplazado' },
  { valor: 'reparado', etiqueta: 'Reparado' },
]

/**
 * El componente en una sola línea. Procesador, RAM y disco, en el orden de su formulario («Intel Core i5-12500»,
 * «SSD NVMe 1 TB Kingston»; equivale a `ComponentesPrincipales::texto`); el resto: nombre, marca y modelo.
 */
export const textoComponente = (c) =>
  (sugerido(c?.tipo)?.campos.map((x) => x.campo) ?? ['nombre', 'marca', 'modelo'])
    .map((campo) => String(c?.[campo] ?? '').trim())
    .filter(Boolean)
    .join(' ')

/** Por cuál se reemplazó, en texto libre. Los mantenimientos viejos lo guardaban en nombre, marca y modelo. */
export const detalleComponente = (c) => (c?.detalle ?? textoComponente(c)).trim()

/** Una línea del historial: «Disco: reemplazado por Kingston A400 (antes: WD Blue 500 GB)». */
export function resumenComponente(c) {
  if (c.accion === 'reparado') return `${c.componente}: reparado`
  const nuevo = detalleComponente(c)
  return `${c.componente}: reemplazado${nuevo ? ` por ${nuevo}` : ''}${c.anterior ? ` (antes: ${c.anterior})` : ''}`
}

/**
 * Columnas de la tabla de componentes (resumen del alta y ficha), después de «Componente». `nombre` es el tipo (DDR4, SSD).
 * Marca y Tipo con el mismo ancho, para que Marca, Tipo y Modelo queden a la misma distancia; Modelo se queda con el resto.
 */
export const CAMPOS_COMPONENTE = [
  { campo: 'marca', etiqueta: 'Marca', ancho: 'w-[16%]' },
  { campo: 'nombre', etiqueta: 'Tipo', ancho: 'w-[16%]' },
  { campo: 'modelo', etiqueta: 'Modelo / capacidad' },
]

export function sugerido(tipo) {
  return COMPONENTES_SUGERIDOS.find((c) => normalizar(c.tipo) === normalizar(tipo))
}

/** Los componentes que siempre tiene una PC (el procesador, la memoria RAM y el disco). */
export const PRINCIPALES = COMPONENTES_SUGERIDOS.filter((s) => s.principal)

/**
 * Las opciones del desplegable «Componente» de un mantenimiento: los principales y los otros (más los demás tipos que
 * ya tiene esa PC, `propios`) y, al final, «Otro componente…».
 */
export function opcionesComponente(propios = []) {
  const vistos = new Set([...PRINCIPALES.map((p) => p.tipo), ...OTROS_COMPONENTES].map(normalizar))
  const deLaPc = []
  for (const tipo of propios) {
    if (tipo && !vistos.has(normalizar(tipo))) {
      vistos.add(normalizar(tipo))
      deLaPc.push(tipo)
    }
  }
  const opcion = (t) => ({ valor: t, etiqueta: t })
  return [
    { grupo: 'Componentes principales', opciones: PRINCIPALES.map((p) => opcion(p.tipo)) },
    {
      grupo: 'Otros componentes',
      opciones: [...OTROS_COMPONENTES, ...deLaPc].map(opcion).concat({ valor: OTRO_COMPONENTE, etiqueta: 'Otro componente…' }),
    },
  ]
}

/** La opción del desplegable que es ese componente («disco» → «Disco»), o null si no está en la lista. */
export function valorDeLista(tipo, opciones) {
  const buscado = normalizar(tipo)
  if (!buscado) return null
  return opciones.flatMap((g) => g.opciones).find((o) => o.valor !== OTRO_COMPONENTE && normalizar(o.valor) === buscado)?.valor ?? null
}

/** Índices de los componentes principales (el primero de cada tipo), en el orden de `PRINCIPALES`. */
export function indicesPrincipales(componentes) {
  return PRINCIPALES.map((p) => componentes.findIndex((c) => normalizar(c.tipo) === normalizar(p.tipo))).filter((i) => i >= 0)
}

/**
 * Los campos obligatorios de un componente: { campo: mensaje }.
 * Los principales (y los otros del mismo tipo), los suyos; el resto, la marca.
 */
export function camposObligatorios(tipo) {
  const s = sugerido(tipo)
  if (!s?.campos) return { marca: 'Indicá la marca.' }
  return Object.fromEntries(s.campos.filter((c) => c.requerido).map((c) => [c.campo, c.error]))
}

export const iconoComponente = (tipo) => sugerido(tipo)?.icono ?? 'extension'

export function componenteVacio(tipo = '') {
  return { tipo, nombre: '', marca: '', modelo: '' }
}

/**
 * Valores ya usados en los componentes de las PC cargadas, para sugerir al escribir (los más usados primero).
 * `campo`: 'tipo', 'nombre', 'marca' o 'modelo'. `tipo`: el componente (por ejemplo «Procesador»); sin él no hay sugerencias.
 * `marca`: si se escribió una y hay coincidencias, se sugiere solo lo de esa marca (modelos de Intel, no de AMD).
 * `soloMarca`: con marca, nunca se sugiere lo de otra (aunque no haya coincidencias).
 */
export function valoresUsados(pcs, campo, { tipo = '', marca = '', soloMarca = false } = {}) {
  const todos = pcs.flatMap((p) => p.componentes ?? [])
  let candidatos = campo === 'tipo' ? todos : tipo.trim() ? todos.filter((c) => normalizar(c.tipo) === normalizar(tipo)) : []
  if (campo !== 'tipo' && campo !== 'marca' && marca.trim()) {
    const deLaMarca = candidatos.filter((c) => normalizar(c.marca) === normalizar(marca))
    if (deLaMarca.length || soloMarca) candidatos = deLaMarca
  }

  const cuenta = new Map()
  for (const c of candidatos) {
    const valor = String(c[campo] ?? '').trim()
    if (!valor) continue
    const clave = normalizar(valor)
    const actual = cuenta.get(clave) ?? { valor, veces: 0 }
    actual.veces += 1
    cuenta.set(clave, actual)
  }
  return [...cuenta.values()].sort((a, b) => b.veces - a.veces || a.valor.localeCompare(b.valor, 'es')).map((x) => x.valor)
}

/**
 * Las opciones del desplegable de un campo de procesador, RAM o disco en un mantenimiento: las fijas del campo y, a
 * continuación, lo que ya tienen cargado las PC (sin repetir, sin importar mayúsculas ni tildes). El modelo del
 * procesador muestra solo los de la `marca` elegida (todos si no hay marca).
 */
export function opcionesDeCampo(pcs, tipo, campo, marca = '') {
  const def = sugerido(tipo)?.campos.find((c) => c.campo === campo)
  if (!def) return []
  let fijas = def.opciones ?? def.sugerencias ?? []
  if (def.porMarca) {
    const entradas = Object.entries(def.porMarca)
    fijas = marca.trim()
      ? (entradas.find(([m]) => normalizar(m) === normalizar(marca))?.[1] ?? [])
      : entradas.flatMap(([, modelos]) => modelos)
  }
  const vistos = new Set()
  return [...fijas, ...valoresUsados(pcs, campo, { tipo, marca, soloMarca: Boolean(def.porMarca) })].filter((v) => {
    const clave = normalizar(v)
    if (vistos.has(clave)) return false
    vistos.add(clave)
    return true
  })
}

/** Nombres ya cargados (sin repetidos, sin importar mayúsculas ni tildes), en el orden en que vienen los equipos. */
export function nombresUsados(equipos) {
  const vistos = new Map()
  for (const e of equipos) {
    const nombre = String(e.nombre ?? '').trim()
    if (nombre && !vistos.has(normalizar(nombre))) vistos.set(normalizar(nombre), nombre)
  }
  return [...vistos.values()]
}

const OCTETO ='(25[0-5]|2[0-4]\\d|1\\d\\d|[1-9]?\\d)'
const IPV4 = new RegExp(`^${OCTETO}(\\.${OCTETO}){3}$`)

export const esIpValida = (ip) => IPV4.test(String(ip).trim())
