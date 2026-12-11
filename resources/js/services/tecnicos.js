import { enviar } from './http'

/** Los técnicos son los usuarios del sistema. Todo es del administrador, salvo `cambiarMiContrasena`. */
export const tecnicosApi = {
  /** `datos`: { nombre, email, rol, password, password_confirmation }. */
  crear: (datos) => enviar('post', '/tecnicos', datos),
  /** `datos`: { nombre, email, rol }. */
  actualizar: (id, datos) => enviar('put', `/tecnicos/${id}`, datos),
  /** Cierra sus sesiones abiertas. No se puede desactivar a uno mismo ni al último administrador activo. */
  desactivar: (id) => enviar('post', `/tecnicos/${id}/desactivar`),
  activar: (id) => enviar('post', `/tecnicos/${id}/activar`),
  /** Solo Usuario y Visor. Sus mantenimientos conservan el nombre. */
  eliminar: (id) => enviar('delete', `/tecnicos/${id}`),
  /** `datos`: { password, password_confirmation }. Cierra sus sesiones abiertas. */
  restablecerContrasena: (id, datos) => enviar('post', `/tecnicos/${id}/contrasena`, datos),
  /** Para todos. `datos`: { actual, password, password_confirmation }. */
  cambiarMiContrasena: (datos) => enviar('put', '/mi-contrasena', datos),
}
