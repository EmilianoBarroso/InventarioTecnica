import { CeldaTecnico, CeldaTexto, CeldaTipo, EncabezadosTrabajo } from './ColumnasComunes'

/** Historial de teléfonos: Tipo, Qué se hizo y Técnico. */
export function Encabezados() {
  return <EncabezadosTrabajo />
}

export function Celdas({ m }) {
  return (
    <>
      <CeldaTipo m={m} />
      <CeldaTexto texto={m.descripcion} />
      <CeldaTecnico m={m} />
    </>
  )
}
