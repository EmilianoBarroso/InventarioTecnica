import { router } from '@inertiajs/react'

/** Error con la forma de una respuesta de Laravel (422 con errores por campo, 409…). */
export class ErrorApi extends Error {
  constructor(mensaje, { estado = 422, errores = null } = {}) {
    super(mensaje)
    this.name = 'ErrorApi'
    this.estado = estado
    this.errores = errores
  }
}

export function errorDeValidacion(errores) {
  return new ErrorApi('Revisá los datos marcados.', { estado: 422, errores })
}

/**
 * Los errores que devuelve Laravel llegan como { campo: 'mensaje' }. La clave «general» es un aviso que no
 * pertenece a un campo (por ejemplo «No se puede eliminar…»): se muestra como mensaje y no marca ningún campo.
 */
function aError(errores) {
  const { general, ...porCampo } = errores
  if (Object.keys(porCampo).length) return errorDeValidacion(porCampo)
  return new ErrorApi(general || 'No se pudo guardar. Probá de nuevo en unos minutos.', { estado: 409 })
}

/**
 * Envía un cambio a Laravel (POST, PUT o DELETE) con Inertia y devuelve una promesa:
 * se cumple cuando se guardó (la pantalla ya tiene los datos nuevos) y se rechaza con un `ErrorApi`
 * si Laravel contestó con errores de validación.
 */
export function enviar(metodo, url, datos = {}, opciones = {}) {
  return new Promise((resolver, rechazar) => {
    const manejadores = {
      preserveScroll: true,
      preserveState: true,
      ...opciones,
      onSuccess: () => resolver(),
      onError: (errores) => rechazar(aError(errores)),
    }
    if (metodo === 'delete') router.delete(url, { ...manejadores, data: datos })
    else router[metodo](url, datos, manejadores)
  })
}
