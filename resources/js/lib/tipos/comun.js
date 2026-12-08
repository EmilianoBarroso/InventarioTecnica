import { estaDeBaja, ubicacion } from '../equipo'

// Lo que comparten los cuatro tipos de equipo: campos que se repiten, columnas de las listas y el mantenimiento.

export const TIPOS_MANTENIMIENTO = {
  preventivo: { etiqueta: 'Preventivo', tono: 'info' },
  correctivo: { etiqueta: 'Correctivo', tono: 'aviso' },
}

export const OPCIONES_MANTENIMIENTO = Object.entries(TIPOS_MANTENIMIENTO).map(([valor, { etiqueta }]) => ({
  valor,
  etiqueta,
}))

export const marcaYModelo = (e) => [e.marca, e.modelo].filter(Boolean).join(' ') || '—'

// --- Campos reutilizables ---------------------------------------------------
export const nombre = (que, ejemplo, extra = {}) => ({
  campo: 'nombre',
  etiqueta: 'Nombre',
  requerido: true,
  ayuda: 'Cómo se lo reconoce en el hospital.',
  placeholder: `Ej.: ${ejemplo}`,
  maxLength: 120,
  ancho: true,
  error: `Indicá un nombre para reconocer ${que}.`,
  ...extra,
})

export const inventario = (ejemplo) => ({
  campo: 'numero_inventario',
  etiqueta: 'N.º de inventario',
  requerido: true,
  ayuda: 'El que figura en la etiqueta del equipo.',
  placeholder: `Ej.: ${ejemplo}`,
  maxLength: 40,
  error: 'Indicá el número de inventario.',
})

export const ip = (extra = {}) => ({
  campo: 'ip',
  etiqueta: 'IP',
  ayuda: 'Dirección IPv4 del equipo en la red del hospital.',
  placeholder: 'Ej.: 10.10.1.21',
  mono: true,
  inputMode: 'decimal',
  error: 'Indicá la IP del equipo.',
  ...extra,
})

export const marca = (requerido, ejemplo) => ({
  campo: 'marca',
  etiqueta: 'Marca',
  requerido,
  placeholder: `Ej.: ${ejemplo}`,
  maxLength: 80,
  error: 'Indicá la marca.',
})

export const modelo = (requerido, ejemplo) => ({
  campo: 'modelo',
  etiqueta: 'Modelo',
  requerido,
  placeholder: `Ej.: ${ejemplo}`,
  maxLength: 80,
  error: 'Indicá el modelo.',
})

// --- Columnas reutilizables de las listas -----------------------------------
// El sector va debajo del área, en la misma columna (así la tabla no suma una columna ni scroll horizontal).
export const columnaArea = { etiqueta: 'Área y sector', valor: (e) => e.area, detalle: (e) => e.sector, truncar: true }
// Con el filtro «Servidores»: «Área › Sector» y, debajo, dónde está instalado.
export const columnaUbicacionServidor = {
  etiqueta: 'Área y sector',
  valor: ubicacion,
  detalle: (e) => e.ubicacion_fisica,
  titulo: (e) => [ubicacion(e), e.ubicacion_fisica].filter(Boolean).join(' · '),
  truncar: true,
}
export const columnaIp = { etiqueta: 'IP', valor: (e) => e.ip || '—', mono: true }

/**
 * Textos y filtros del historial de mantenimiento. Cada tipo puede cambiar lo que necesite
 * (las impresoras, por ejemplo, registran envíos al proveedor).
 * `coincideEstado(m, estado)`: para los estados propios del filtro «Estado» («Todos», «De baja» y «En reparación»
 * los resuelve la página).
 */
export const MANTENIMIENTO_COMUN = {
  tituloNuevo: 'Registrar mantenimiento',
  tituloEditar: 'Editar mantenimiento',
  registrar: 'Registrar mantenimiento',
  botonFila: 'Nuevo mantenimiento',
  registrado: 'Se registró el mantenimiento.',
  columnaFecha: 'Fecha',
  buscar: 'técnico o descripción',
  conTipo: true,
  estados: [
    { valor: 'alta', etiqueta: 'De alta' },
    { valor: 'reparacion', etiqueta: 'En reparación' },
  ],
  // «De alta» es todo lo que no es baja (incluye lo que está en reparación).
  coincideEstado: (m) => !estaDeBaja(m.equipo),
  // Si el equipo está así, no se le registran mantenimientos nuevos (se muestra la etiqueta en vez del botón).
  bloqueado: () => false,
}
