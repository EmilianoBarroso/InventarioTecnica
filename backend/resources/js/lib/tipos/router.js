import { MANTENIMIENTO_COMUN, columnaArea, columnaIp, inventario, ip, marca, marcaYModelo, modelo, nombre } from './comun'

/** Routers de la red del hospital. Equivale a `RouterService.php`. */
export const router = {
  clave: 'router',
  ruta: '/routers',
  singular: 'router',
  plural: 'Routers',
  articulo: 'el',
  nueva: 'Nuevo router',
  editar: 'Editar router',
  icono: 'router',
  subtitulo: 'Los routers de la red del hospital',
  pasoDatos: { titulo: 'Datos del router', descripcion: 'Nombre, N.º de inventario, modelo, IP y ubicación' },
  conComponentes: false,
  campos: [
    nombre('el router', 'Router de borde'),
    inventario('RTR-0006'),
    marca(true, 'MikroTik'),
    modelo(true, 'RB4011iGS+'),
    ip({ requerido: true, placeholder: 'Ej.: 10.10.254.1' }),
  ],
  columnas: [{ etiqueta: 'Marca y modelo', valor: marcaYModelo }, columnaIp, columnaArea],
  mantenimiento: MANTENIMIENTO_COMUN,
}
