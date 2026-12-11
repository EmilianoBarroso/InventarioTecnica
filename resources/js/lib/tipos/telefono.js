import { columnaArea, columnaIp, inventario, ip, marca, marcaYModelo, modelo } from './comun'

/** Teléfonos fijos: marca, modelo, IP y N.º de interno, todos obligatorios. Equivale a `TelefonoService.php`. */
export const telefono = {
  clave: 'telefono',
  ruta: '/telefonos',
  singular: 'teléfono',
  plural: 'Teléfonos',
  articulo: 'el',
  nueva: 'Nuevo teléfono',
  editar: 'Editar teléfono',
  icono: 'call',
  subtitulo: 'Los teléfonos fijos y sus números de interno',
  pasoDatos: { titulo: 'Datos del teléfono', descripcion: 'Interno, marca, modelo y área asignada' },
  conComponentes: false,
  // En vez de mantenimiento, lleva un historial con sus intervenciones y cambios.
  conMantenimiento: false,
  // Al editar, el interno y la ubicación se ven pero no se cambian (equivale a `TelefonoService::camposFijos()`).
  fijosAlEditar: {
    interno: 'El interno es del lugar y no se cambia. Para poner otro aparato está «Cambiar teléfono».',
    ubicacion: 'Para poner otro aparato está «Cambiar teléfono». Si se cargó mal, la corrige el administrador.',
  },
  campos: [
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
    marca(true, 'Panasonic'),
    modelo(true, 'KX-T7730'),
    ip({ requerido: true, placeholder: 'Ej.: 10.20.1.2' }),
  ],
  // El resumen y la ficha separan los datos del aparato de dónde está asignado.
  grupos: { datos: ['marca', 'modelo', 'numero_inventario', 'ip'], asignacion: ['interno'] },
  // En la lista no hay columna de nombre («Interno 2201»): se lo reconoce por el interno y el área.
  sinNombre: true,
  buscar: 'Interno, área o sector…',
  buscaPorUbicacion: true,
  columnas: [
    { etiqueta: 'Interno', valor: (e) => e.interno, mono: true, enlace: true },
    { ...columnaArea, etiqueta: 'Área asignada' },
    { etiqueta: 'Marca y modelo', valor: marcaYModelo },
    columnaIp,
    { etiqueta: 'N.º de inventario', valor: (e) => e.numero_inventario, mono: true },
  ],
}
