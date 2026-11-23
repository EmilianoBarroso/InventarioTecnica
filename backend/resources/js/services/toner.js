import { enviar } from './http'

export const tonerApi = {
  crear: (datos) => enviar('post', '/toner', datos),
  actualizar: (id, datos) => enviar('put', `/toner/${id}`, datos),
  /** No se elimina un tóner que alguna impresora usa. */
  eliminar: (id) => enviar('delete', `/toner/${id}`),
  /** Entrada (llegó tóner) o salida (se usó). Una salida no puede superar el stock. */
  registrarMovimiento: (id, tipo, cantidad) => enviar('post', `/toner/${id}/movimientos`, { tipo, cantidad }),
}
