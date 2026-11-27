import { VERSIONES_WINDOWS, esIpValida, marcaObligatoria } from './equipo'

// Configuración de cada tipo de equipo. Con esto se arman el paso «Datos», el resumen,
// el listado y las validaciones, así no hay una copia del código por cada tipo.

const vacio = (v) => !String(v ?? '').trim()

export const TIPOS_TELEFONO = [
  { valor: 'analogico', etiqueta: 'Analógico' },
  { valor: 'ip', etiqueta: 'IP' },
]

export const TIPOS_MANTENIMIENTO = {
  preventivo: { etiqueta: 'Preventivo', tono: 'info' },
  correctivo: { etiqueta: 'Correctivo', tono: 'aviso' },
}

export const OPCIONES_MANTENIMIENTO = Object.entries(TIPOS_MANTENIMIENTO).map(([valor, { etiqueta }]) => ({
  valor,
  etiqueta,
}))

const etiquetaTelefono = (valor) => TIPOS_TELEFONO.find((t) => t.valor === valor)?.etiqueta ?? '—'
const marcaYModelo = (e) => [e.marca, e.modelo].filter(Boolean).join(' ') || '—'

// --- Campos reutilizables ---------------------------------------------------
const nombre = (que, ejemplo) => ({
  campo: 'nombre',
  etiqueta: 'Nombre',
  requerido: true,
  ayuda: 'Cómo se lo reconoce en el hospital.',
  placeholder: `Ej.: ${ejemplo}`,
  maxLength: 120,
  ancho: true,
  error: `Indicá un nombre para reconocer ${que}.`,
})

const inventario = (ejemplo) => ({
  campo: 'numero_inventario',
  etiqueta: 'N.º de inventario',
  requerido: true,
  ayuda: 'El que figura en la etiqueta del equipo.',
  placeholder: `Ej.: ${ejemplo}`,
  maxLength: 40,
  error: 'Indicá el número de inventario.',
})

const ip = (extra = {}) => ({
  campo: 'ip',
  etiqueta: 'IP',
  ayuda: 'Dirección IPv4 del equipo en la red del hospital.',
  placeholder: 'Ej.: 10.10.1.21',
  mono: true,
  inputMode: 'decimal',
  error: 'Indicá la IP del equipo.',
  ...extra,
})

const marca = (requerido, ejemplo) => ({
  campo: 'marca',
  etiqueta: 'Marca',
  requerido,
  placeholder: `Ej.: ${ejemplo}`,
  maxLength: 80,
  error: 'Indicá la marca.',
})

const modelo = (requerido, ejemplo) => ({
  campo: 'modelo',
  etiqueta: 'Modelo',
  requerido,
  placeholder: `Ej.: ${ejemplo}`,
  maxLength: 80,
  error: 'Indicá el modelo.',
})

const columnaArea = { etiqueta: 'Área', valor: (e) => e.area, truncar: true }
const columnaIp = { etiqueta: 'IP', valor: (e) => e.ip || '—', mono: true }

export const TIPOS = {
  pc: {
    clave: 'pc',
    ruta: '/pc',
    singular: 'PC',
    plural: 'PC',
    articulo: 'la',
    nueva: 'Nueva PC',
    editar: 'Editar PC',
    icono: 'computer',
    subtitulo: 'Las computadoras del hospital',
    pasoDatos: { titulo: 'Datos de la PC', descripcion: 'Nombre, N.º de inventario, IP y Windows' },
    conComponentes: true,
    campos: [
      nombre('la PC', 'PC de admisión de guardia'),
      inventario('INF-0025'),
      ip({ requerido: true }),
      {
        campo: 'version_windows',
        etiqueta: 'Versión de Windows',
        requerido: true,
        ayuda: 'Elegí una de la lista o escribila.',
        placeholder: 'Ej.: Windows 11 Pro',
        maxLength: 80,
        lista: VERSIONES_WINDOWS,
        ancho: true,
        error: 'Indicá la versión de Windows.',
      },
    ],
    columnas: [
      columnaIp,
      columnaArea,
      { etiqueta: 'Windows', valor: (e) => e.version_windows, insignia: 'windows' },
      { etiqueta: 'Componentes', corta: 'Comp.', valor: (e) => e.componentes.length, centro: true },
    ],
  },

  impresora: {
    clave: 'impresora',
    ruta: '/impresoras',
    singular: 'impresora',
    plural: 'Impresoras',
    articulo: 'la',
    nueva: 'Nueva impresora',
    editar: 'Editar impresora',
    icono: 'print',
    subtitulo: 'Las impresoras del hospital y el tóner que usa cada una',
    pasoDatos: { titulo: 'Datos de la impresora', descripcion: 'Nombre, N.º de inventario, modelo, IP y tóner' },
    conComponentes: false,
    campos: [
      nombre('la impresora', 'Multifunción de guardia'),
      inventario('IMP-0009'),
      marca(true, 'HP'),
      modelo(true, 'LaserJet Pro M404dn'),
      ip({ ayuda: 'Dejala vacía si se conecta por USB.', placeholder: 'Ej.: 10.10.1.100' }),
      {
        campo: 'toner_id',
        etiqueta: 'Tóner que usa',
        tipo: 'toner',
        ayuda: 'Elegilo de la lista. Si no está, cargalo antes en Tóner.',
      },
    ],
    columnas: [
      { etiqueta: 'Marca y modelo', valor: marcaYModelo },
      columnaIp,
      columnaArea,
      { etiqueta: 'Tóner', valor: (e) => (e.toner ? `${e.toner.marca} ${e.toner.modelo}` : '—') },
    ],
  },

  telefono: {
    clave: 'telefono',
    ruta: '/telefonos',
    singular: 'teléfono',
    plural: 'Teléfonos',
    articulo: 'el',
    nueva: 'Nuevo teléfono',
    editar: 'Editar teléfono',
    icono: 'call',
    subtitulo: 'Los teléfonos fijos y sus números de interno',
    pasoDatos: { titulo: 'Datos del teléfono', descripcion: 'Tipo, interno, N.º de inventario y modelo' },
    conComponentes: false,
    campos: [
      {
        campo: 'tipo_telefono',
        etiqueta: 'Tipo',
        tipo: 'select',
        opciones: TIPOS_TELEFONO,
        requerido: true,
        placeholder: 'Elegí el tipo…',
        error: 'Elegí si es analógico o IP.',
      },
      {
        campo: 'interno',
        etiqueta: 'N.º de interno',
        requerido: true,
        placeholder: 'Ej.: 2201',
        maxLength: 20,
        inputMode: 'numeric',
        error: 'Indicá el número de interno.',
      },
      inventario('TEL-0011'),
      marca(false, 'Panasonic'),
      modelo(false, 'KX-T7730'),
      ip({
        requerido: true,
        visible: (d) => d.tipo_telefono === 'ip',
        ayuda: 'Solo para los teléfonos IP.',
        placeholder: 'Ej.: 10.20.1.2',
      }),
    ],
    columnas: [
      { etiqueta: 'Interno', valor: (e) => e.interno, mono: true },
      { etiqueta: 'Tipo', valor: (e) => etiquetaTelefono(e.tipo_telefono) },
      { etiqueta: 'Marca y modelo', valor: marcaYModelo },
      columnaArea,
    ],
  },

  router: {
    clave: 'router',
    ruta: '/routers',
    singular: 'router',
    plural: 'Routers',
    articulo: 'el',
    nueva: 'Nuevo router',
    editar: 'Editar router',
    icono: 'router',
    subtitulo: 'Los routers de la red del hospital',
    pasoDatos: { titulo: 'Datos del router', descripcion: 'Nombre, N.º de inventario, modelo e IP' },
    conComponentes: false,
    campos: [
      nombre('el router', 'Router de borde'),
      inventario('RTR-0006'),
      marca(true, 'MikroTik'),
      modelo(true, 'RB4011iGS+'),
      ip({ requerido: true, placeholder: 'Ej.: 10.10.254.1' }),
    ],
    columnas: [{ etiqueta: 'Marca y modelo', valor: marcaYModelo }, columnaIp, columnaArea],
  },
}

export const LISTA_TIPOS = Object.values(TIPOS)

/** El plural en minúscula para usar en medio de una frase; las siglas («PC») se respetan. */
export const pluralMin = (config) =>
  config.plural === config.plural.toUpperCase() ? config.plural : config.plural.toLowerCase()

/** Palabras que cambian con el género de cada tipo («la PC», «el teléfono»). */
export function generoDe(tipo) {
  const config = TIPOS[tipo]
  const f = config.articulo === 'la'
  return {
    config,
    este: f ? 'Esta' : 'Este',
    un: f ? 'una' : 'un',
    otra: f ? 'otra' : 'otro',
    cargada: f ? 'cargada' : 'cargado',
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
  const valores = { area: '', area_nueva: false }
  for (const c of TIPOS[tipo].campos) valores[c.campo] = ''
  return valores
}

export function erroresDatos(tipo, d) {
  const errores = {}
  for (const c of TIPOS[tipo].campos) {
    if (c.visible && !c.visible(d)) continue
    if (c.requerido && vacio(d[c.campo])) errores[c.campo] = c.error ?? `Completá ${c.etiqueta.toLowerCase()}.`
    else if (c.campo === 'ip' && !vacio(d.ip) && !esIpValida(d.ip)) {
      errores.ip = 'Revisá la IP: son cuatro números del 0 al 255 separados por puntos.'
    }
  }
  return errores
}

export function erroresArea(d) {
  return vacio(d.area) ? { area: 'Elegí el área donde está el equipo.' } : {}
}

export function erroresComponentes(d) {
  const errores = {}
  ;(d.componentes ?? []).forEach((c, i) => {
    if (vacio(c.tipo)) errores[`componentes.${i}.tipo`] = 'Indicá qué componente es.'
    if (marcaObligatoria(c.tipo) && vacio(c.marca)) errores[`componentes.${i}.marca`] = 'Indicá la marca.'
  })
  return errores
}
