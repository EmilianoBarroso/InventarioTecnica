import { CLASIFICACIONES_RED } from '../equipo'
import { inventario, ip, marca, modelo, nombre } from './comun'

const esDe =
  (...clases) =>
  (d) =>
    clases.includes(d.clasificacion)

const SI_NO = [
  { valor: 'si', etiqueta: 'Sí' },
  { valor: 'no', etiqueta: 'No' },
]

/**
 * Equipos de red del hospital (sin mantenimiento). Equivale a `RedService.php`.
 * `red` es lo que vale mientras no se eligió el tipo de equipo; cada uno tiene debajo sus palabras (ver `configDe`).
 */
export const red = {
  clave: 'red',
  ruta: '/equipos-de-red',
  singular: 'equipo de red',
  plural: 'Equipos de red',
  articulo: 'el',
  nueva: 'Nuevo equipo de red',
  editar: 'Editar equipo de red',
  icono: 'lan',
  subtitulo: 'Routers, switches y access points del hospital',
  pasoDatos: { titulo: 'Datos del equipo de red', descripcion: 'Tipo, nombre, N.º de inventario, modelo, IP y ubicación' },
  conComponentes: false,
  conMantenimiento: false,
  // Lleva historial de movimientos: al editar, la IP y la ubicación se ven pero no se cambian (equivale a
  // `RedService::camposFijos()`). Cada texto dice con qué ventana se cambian.
  fijosAlEditar: {
    ip: 'Se cambia con «Cambiar IP» desde la ficha, así queda en el historial.',
    ubicacion: 'Se cambia con «Editar ubicación» desde la ficha, así queda en el historial.',
  },
  campos: [
    {
      campo: 'clasificacion',
      etiqueta: 'Tipo de equipo',
      tipo: 'clasificacion',
      opciones: CLASIFICACIONES_RED,
      requerido: true,
      ancho: true,
      ayuda: 'Después de guardar no se puede cambiar.',
      error: 'Elegí el tipo de equipo.',
    },
    nombre('el equipo de red', 'Router de borde'),
    inventario('RTR-0006'),
    marca(true, 'MikroTik'),
    modelo(false, 'RB4011iGS+'),
    {
      campo: 'puertos',
      etiqueta: 'Cantidad de bocas o puertos',
      requerido: true,
      placeholder: 'Ej.: 8',
      maxLength: 3,
      inputMode: 'numeric',
      visible: esDe('router', 'switch'),
      error: 'Indicá la cantidad de bocas.',
      validar: (v) => (/^[1-9]\d{0,2}$/.test(String(v).trim()) ? null : 'La cantidad de bocas es un número entero de 1 a 999.'),
    },
    {
      campo: 'wifi',
      etiqueta: 'Wi-Fi',
      tipo: 'opciones',
      opciones: SI_NO,
      requerido: true,
      ayuda: '¿El router tiene Wi-Fi?',
      visible: esDe('router'),
      error: 'Indicá si tiene Wi-Fi.',
    },
    ip({ requerido: true, placeholder: 'Ej.: 10.10.254.1' }),
  ],
}

/** La configuración de un tipo de equipo de red: las palabras, el ícono y los ejemplos. */
function variante({ singular, plural, icono, ejemplos, ubicacionFisica }) {
  return {
    ...red,
    singular,
    plural,
    icono,
    nueva: `Nuevo ${singular}`,
    editar: `Editar ${singular}`,
    pasoDatos: { ...red.pasoDatos, titulo: `Datos del ${singular}` },
    // Sin `ubicacionFisica` (el switch) no se pide.
    ubicacionFisica: ubicacionFisica && { ejemplo: ubicacionFisica },
    campos: red.campos.map((c) => {
      const cambios = ejemplos[c.campo] ? { placeholder: `Ej.: ${ejemplos[c.campo]}` } : {}
      if (c.campo === 'nombre') cambios.error = `Indicá un nombre para reconocer el ${singular}.`
      return { ...c, ...cambios }
    }),
  }
}

export const VARIANTES_RED = {
  router: variante({
    singular: 'router',
    plural: 'Routers',
    icono: 'router',
    ejemplos: { nombre: 'Router de borde', numero_inventario: 'RTR-0006', marca: 'MikroTik', modelo: 'RB4011iGS+', puertos: '8' },
    ubicacionFisica: 'Ej.: Rack principal, planta baja',
  }),
  switch: variante({
    singular: 'switch',
    plural: 'Switches',
    icono: 'settings_ethernet',
    ejemplos: { nombre: 'Switch de farmacia', numero_inventario: 'SW-0004', marca: 'Cisco', modelo: 'CBS350-24T', puertos: '24' },
  }),
  access_point: variante({
    singular: 'access point',
    plural: 'Access Points',
    icono: 'wifi',
    ejemplos: { nombre: 'AP de guardia', numero_inventario: 'AP-0005', marca: 'Ubiquiti', modelo: 'UniFi 6 Lite' },
    ubicacionFisica: 'Ej.: Techo del pasillo, frente a la sala 3',
  }),
}
