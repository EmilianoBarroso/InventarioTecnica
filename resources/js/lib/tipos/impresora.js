import { estaDeBaja, estaEnReparacion } from '../equipo'
import { MANTENIMIENTO_COMUN, columnaArea, columnaIp, inventario, ip, marca, marcaYModelo, modelo, nombre } from './comun'

/**
 * Impresoras: datos y tóner. No se arreglan en el hospital: cada «mantenimiento» es un envío a un proveedor externo,
 * y mientras está en el proveedor no se registra otro. Equivale a `ImpresoraService.php`.
 */
export const impresora = {
  clave: 'impresora',
  ruta: '/impresoras',
  singular: 'impresora',
  plural: 'Impresoras',
  tituloLista: 'Impresoras y tóner',
  articulo: 'la',
  nueva: 'Nueva impresora',
  editar: 'Editar impresora',
  icono: 'print',
  subtitulo: 'Las impresoras del hospital y el tóner que usa cada una',
  pasoDatos: { titulo: 'Datos de la impresora', descripcion: 'Nombre, N.º de inventario, modelo, IP, tóner y ubicación' },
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
  mantenimiento: {
    ...MANTENIMIENTO_COMUN,
    tituloNuevo: 'Enviar a reparación',
    tituloEditar: 'Editar envío',
    registrar: 'Registrar envío',
    botonFila: 'Enviar a reparación',
    registrado: 'Se registró el envío: la impresora quedó en reparación.',
    columnaFecha: 'Enviada',
    buscar: 'proveedor o problema',
    // Siempre es correctivo: no se filtra ni se elige el tipo.
    conTipo: false,
    // Cada fila es un envío: sigue en el proveedor o ya volvió.
    estados: [
      { valor: 'proveedor', etiqueta: 'En el proveedor' },
      { valor: 'volvieron', etiqueta: 'Volvieron' },
    ],
    coincideEstado: (m, estado) => !estaDeBaja(m.equipo) && (estado === 'proveedor') === Boolean(m.envio_en_curso),
    bloqueado: estaEnReparacion,
  },
}
