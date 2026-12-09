import { columnaArea, columnaIp, inventario, ip, marca, marcaYModelo, modelo, nombre } from './comun'

/** Equipos de red del hospital (sin mantenimiento). Equivale a `RedService.php`. */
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
  pasoDatos: { titulo: 'Datos del equipo de red', descripcion: 'Nombre, N.º de inventario, modelo, IP y ubicación' },
  conComponentes: false,
  conMantenimiento: false,
  campos: [
    nombre('el equipo de red', 'Router de borde'),
    inventario('RTR-0006'),
    marca(true, 'MikroTik'),
    modelo(true, 'RB4011iGS+'),
    ip({ requerido: true, placeholder: 'Ej.: 10.10.254.1' }),
  ],
  columnas: [{ etiqueta: 'Marca y modelo', valor: marcaYModelo }, columnaIp, columnaArea],
}
