export const APP = {
  nombre: 'Inventario Técnica',
  descripcion: 'Equipos informáticos del hospital',
  institucion: 'Hospital Universitario',
  // Enlace opcional al catálogo de sistemas del hospital (ver .env.example).
  catalogoUrl: import.meta.env.VITE_CATALOGO_URL || '',
}

export const POR_PAGINA = 10
