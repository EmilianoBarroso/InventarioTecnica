import { normalizar } from './utils'

// Lo propio de las PC (sistema operativo y componentes) y utilidades de IP.
// La configuración de cada tipo de equipo (PC, impresora, teléfono, router) está en tipos.js.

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

/** Motivos habituales para dar de baja un equipo (se puede escribir otro). */
export const MOTIVOS_BAJA = [
  'Sin reparación',
  'Obsolescencia',
  'Robo o extravío',
  'Donación',
  'Devolución al proveedor',
]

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
      { campo: 'marca', etiqueta: 'Marca', ejemplo: 'Ej.: Intel', requerido: true, error: 'Indicá la marca.' },
      {
        campo: 'modelo',
        etiqueta: 'Modelo o descripción',
        ejemplo: 'Ej.: Core i5-12500',
        requerido: true,
        error: 'Indicá el modelo o la descripción.',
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
      { campo: 'marca', etiqueta: 'Marca', ejemplo: 'Ej.: Kingston' },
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
      { campo: 'marca', etiqueta: 'Marca', ejemplo: 'Ej.: Kingston' },
    ],
  },
]

/** Componentes que se sugieren al registrar un mantenimiento de PC (se puede escribir otro). */
export const COMPONENTES_MANTENIMIENTO = [
  'Disco',
  'Memoria RAM',
  'Fuente',
  'Procesador',
  'Placa madre',
  'Placa de video',
  'Cooler',
  'Lectora',
  'Placa de red',
]

// Repuestos habituales de cada componente: se ofrecen siempre en «Por cuál se reemplazó»,
// aunque todavía no haya nada cargado, y se suman a lo que ya se escribió antes.
export const REPUESTOS_FRECUENTES = {
  Disco: ['Kingston A400 240 GB', 'Kingston A400 480 GB', 'Kingston A400 960 GB', 'Crucial MX500 500 GB', 'WD Blue 1 TB', 'Seagate Barracuda 1 TB'],
  'Memoria RAM': ['Kingston DDR4 4 GB', 'Kingston DDR4 8 GB', 'Kingston DDR4 16 GB', 'Kingston DDR3 4 GB', 'Kingston DDR3 8 GB', 'Crucial DDR4 8 GB'],
  Fuente: ['Fuente 500 W', 'Fuente 550 W', 'Fuente 600 W', 'Fuente 650 W', 'Fuente 750 W'],
  Procesador: ['Intel Core i3-10100', 'Intel Core i5-12500', 'Intel Core i5-7400', 'AMD Ryzen 5 5600G'],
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

/** «Core i5-12400 Intel 12.ª gen»: el componente en una sola línea (nombre, marca y modelo). */
export const textoComponente = (c) =>
  [c?.nombre, c?.marca, c?.modelo]
    .map((t) => String(t ?? '').trim())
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
 */
export function valoresUsados(pcs, campo, { tipo = '', marca = '' } = {}) {
  const todos = pcs.flatMap((p) => p.componentes ?? [])
  let candidatos = campo === 'tipo' ? todos : tipo.trim() ? todos.filter((c) => normalizar(c.tipo) === normalizar(tipo)) : []
  if (campo !== 'tipo' && campo !== 'marca' && marca.trim()) {
    const deLaMarca = candidatos.filter((c) => normalizar(c.marca) === normalizar(marca))
    if (deLaMarca.length) candidatos = deLaMarca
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
