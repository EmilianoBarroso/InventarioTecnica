import { enviar } from './http'

// Los cambios en los equipos se envían a Laravel (ver routes/web.php). Los datos para mostrar
// no pasan por acá: llegan como propiedades de cada página (los arma cada controlador).

export const equiposApi = {
  /** Da de alta un equipo nuevo; Laravel redirige a su ficha. */
  crear: (tipo, datos) => enviar('post', '/equipos', { ...datos, tipo }),

  /** Guarda la edición; Laravel redirige a su ficha. */
  actualizar: (id, datos) => enviar('put', `/equipos/${id}`, datos),

  /** Elimina definitivamente un equipo del Depósito, con su historial (solo un administrador). */
  eliminar: (id) => enviar('delete', `/equipos/${id}`),

  /** Revisa que el N.º de inventario, la IP (y el interno en teléfonos) no estén repetidos (antes de salir del paso 1). */
  verificar: (tipo, datos, id) => enviar('post', '/equipos/verificar', { ...datos, tipo, id }, { only: ['errors'] }),

  /** Da de baja un equipo sin borrar nada: conserva sus datos y su historial. Libera su IP y su interno. */
  darDeBaja: (id, datos) => enviar('post', `/equipos/${id}/baja`, datos),

  /** Cambia dónde está guardado un equipo del Depósito; queda como un movimiento nuevo. */
  cambiarUbicacionDeposito: (id, datos) => enviar('post', `/equipos/${id}/ubicacion-deposito`, datos),

  /** Saca un equipo del Depósito hacia un área y un sector. Si su IP ya la usa otro, hay que cambiarla antes. */
  darDeAlta: (id, datos) => enviar('post', `/equipos/${id}/alta`, datos),

  /** «Editar ubicación» de un equipo de red; queda en su historial. */
  cambiarUbicacion: (id, datos) => enviar('post', `/equipos/${id}/ubicacion`, datos),

  /** «Cambiar IP» de un equipo de red; queda en su historial. */
  cambiarIp: (id, datos) => enviar('post', `/equipos/${id}/ip`, datos),

  /** «Cambiar teléfono»: el que sale va al Depósito y el que entra toma su interno. */
  cambiarTelefono: (id, datos) => enviar('post', `/equipos/${id}/reemplazo`, datos),

  /** «Corregir asignación» de un teléfono (administrador), con su reemplazo si el sector queda vacío. */
  cambiarAsignacion: (id, datos) => enviar('post', `/equipos/${id}/asignacion`, datos),

  /** «Registrar intervención» de un teléfono; queda en su historial. */
  registrarIntervencion: (id, datos) => enviar('post', `/equipos/${id}/intervencion`, datos),

  /** Manda una PC a reparación: sigue en el inventario, de alta, pero fuera de servicio por ahora. */
  enviarAReparacion: (id, datos) => enviar('post', `/equipos/${id}/reparacion`, datos),

  /** El equipo vuelve de la reparación: queda de alta. Las impresoras traen cuándo volvieron y qué les hicieron. */
  marcarReparada: (id, datos) => enviar('delete', `/equipos/${id}/reparacion`, datos),
}
