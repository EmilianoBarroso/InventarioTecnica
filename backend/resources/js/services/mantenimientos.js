import { enviar } from './http'

// `tipoEquipo`: el tipo de equipo de la pantalla (pc, impresora…); Laravel lo usa para no mezclar tipos.
export const mantenimientosApi = {
  crear: (datos, tipoEquipo) => enviar('post', '/mantenimientos', { ...datos, tipo_equipo: tipoEquipo }),
  actualizar: (id, datos, tipoEquipo) => enviar('put', `/mantenimientos/${id}`, { ...datos, tipo_equipo: tipoEquipo }),
  eliminar: (id) => enviar('delete', `/mantenimientos/${id}`),
}
