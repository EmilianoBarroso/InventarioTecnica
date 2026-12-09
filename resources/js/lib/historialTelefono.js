// Los registros del historial de un teléfono (ver `TelefonoService`): se usan en su ficha y en el historial general.

export const FILTROS_HISTORIAL = [
  { valor: 'todo', etiqueta: 'Todo', icono: 'list' },
  { valor: 'intervencion', etiqueta: 'Intervenciones', icono: 'build' },
  { valor: 'asignacion', etiqueta: 'Cambios de asignación', icono: 'swap_horiz' },
  { valor: 'modificacion', etiqueta: 'Modificaciones', icono: 'edit' },
]

/** Todo lo que no es una intervención ni una modificación de datos cambia dónde está el teléfono. */
const claseDe = (m) => (m.tipo === 'intervencion' || m.tipo === 'modificacion' ? m.tipo : 'asignacion')

export const delFiltro = (m, filtro) => filtro === 'todo' || claseDe(m) === filtro

/** Si en ese momento estaba en el Depósito. */
export const enDeposito = (m) => m.tipo === 'baja' || m.tipo === 'ubicacion' || (m.tipo !== 'alta' && Boolean(m.ubicacion))
