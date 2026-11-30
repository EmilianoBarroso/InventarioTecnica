import { enviar } from './http'

// Áreas y sectores: se crean al guardar un equipo; acá solo se eliminan.
// Si tienen equipos, `destino` ({ destino_area, destino_sector }) dice a dónde pasan antes de eliminar.
export const ubicacionesApi = {
  /** Elimina el área y sus sectores. */
  eliminarArea: (id, destino = {}) => enviar('delete', `/areas/${id}`, destino),
  eliminarSector: (id, destino = {}) => enviar('delete', `/sectores/${id}`, destino),
}
