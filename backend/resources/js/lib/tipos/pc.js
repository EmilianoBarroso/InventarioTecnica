import { VERSIONES_WINDOWS } from '../equipo'
import { MANTENIMIENTO_COMUN, columnaArea, columnaIp, inventario, ip, nombre } from './comun'

/** PC: datos, Windows, componentes y su mantenimiento (con «Componentes cambiados»). Equivale a `PcService.php`. */
export const pc = {
  clave: 'pc',
  ruta: '/pc',
  singular: 'PC',
  plural: 'PC',
  articulo: 'la',
  nueva: 'Nueva PC',
  editar: 'Editar PC',
  icono: 'computer',
  subtitulo: 'Las computadoras del hospital',
  // Encabezado de la columna del equipo en el inventario, el tablero y el historial (en los otros tipos es el
  // singular: «Impresora», «Router»…).
  columnaNombre: 'Nombre de red',
  pasoDatos: { titulo: 'Datos de la PC', descripcion: 'Nombre de red, N.º de inventario, IP, Windows y ubicación' },
  conComponentes: true,
  campos: [
    nombre('la PC', 'HU-GUARDIA-01', {
      etiqueta: 'Nombre de red',
      ayuda: 'Cómo figura la PC en la red del hospital.',
      error: 'Indicá el nombre de red de la PC.',
    }),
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
  // El texto del buscador del historial va completo (con «Nombre de red, …» no entraba).
  mantenimiento: { ...MANTENIMIENTO_COMUN, placeholderBuscar: 'Nombre, técnico, IP, N.º…' },
}
