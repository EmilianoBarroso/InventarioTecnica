import { enviar } from './http'

// Áreas y sectores, solo del administrador: «Área nueva» crea un área (o usa la que existe) con un sector nuevo.
// Al eliminar, si tienen equipos, `destino` ({ destino_area, destino_sector }) dice a dónde pasan antes.
export const ubicacionesApi = {
  crear: (datos) => enviar('post', '/areas', datos),
  /** Elimina el área y sus sectores. */
  eliminarArea: (id, destino = {}) => enviar('delete', `/areas/${id}`, destino),
  eliminarSector: (id, destino = {}) => enviar('delete', `/sectores/${id}`, destino),
}
