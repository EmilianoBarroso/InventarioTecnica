import { enviar } from './http'

export const tonerApi = {
  crear: (datos) => enviar('post', '/toner', datos),
  actualizar: (id, datos) => enviar('put', `/toner/${id}`, datos),
  /** No se elimina un tóner que alguna impresora usa ni uno con compras o instalaciones. */
  eliminar: (id) => enviar('delete', `/toner/${id}`),
  /** Llegó tóner: suma al stock. `datos`: { fecha, cantidad, precio_unitario }. */
  registrarCompra: (id, datos) => enviar('post', `/toner/${id}/compras`, datos),
  /** Solo el administrador; el stock no puede quedar negativo. */
  eliminarCompra: (id) => enviar('delete', `/toner/compras/${id}`),
  /** Instala un tóner en una impresora y baja el stock. `datos`: { equipo_id, toner_id, fecha, contador, paginas? }. */
  instalar: (datos) => enviar('post', '/toner/instalaciones', datos),
  /** Solo el administrador, y solo la última instalación de la impresora: devuelve la unidad al stock. */
  anularInstalacion: (id) => enviar('delete', `/toner/instalaciones/${id}`),
}
