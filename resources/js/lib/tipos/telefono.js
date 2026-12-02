import { MANTENIMIENTO_COMUN, columnaArea, inventario, ip, marca, marcaYModelo, modelo } from './comun'

/** Teléfonos fijos: analógicos o IP (solo los IP piden dirección) y su N.º de interno. Equivale a `TelefonoService.php`. */
export const TIPOS_TELEFONO = [
  { valor: 'analogico', etiqueta: 'Analógico' },
  { valor: 'ip', etiqueta: 'IP' },
]

const etiquetaTelefono = (valor) => TIPOS_TELEFONO.find((t) => t.valor === valor)?.etiqueta ?? '—'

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
  pasoDatos: { titulo: 'Datos del teléfono', descripcion: 'Tipo, interno, N.º de inventario, modelo y ubicación' },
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
  mantenimiento: MANTENIMIENTO_COMUN,
}
