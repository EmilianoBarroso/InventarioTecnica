import Badge from '@/components/ui/Badge'
import { Td, Th } from '@/components/ui/Tabla'
import TextoLargo from '@/components/ui/TextoLargo'
import { TIPOS_MANTENIMIENTO } from '@/lib/tipos'

/** Columnas que usan los equipos que se arreglan en el hospital (PC, teléfonos y routers): Tipo, Qué se hizo y Técnico. */
export function EncabezadosTrabajo() {
  return (
    <>
      <Th>Tipo</Th>
      <Th>Qué se hizo</Th>
      <Th>Técnico</Th>
    </>
  )
}

/** Preventivo / Correctivo. */
export function CeldaTipo({ m }) {
  const tipo = TIPOS_MANTENIMIENTO[m.tipo]
  return (
    <Td>
      <Badge tono={tipo?.tono}>{tipo?.etiqueta ?? m.tipo}</Badge>
    </Td>
  )
}

/** La descripción (se acorta con «Ver más»). `children`: lo que se suma debajo (los componentes de la PC). */
export function CeldaTexto({ texto, children }) {
  return (
    <Td className="w-full min-w-28 xl:min-w-36">
      <div className="w-0 min-w-full">
        <TextoLargo>{texto}</TextoLargo>
        {children}
      </div>
    </Td>
  )
}

export function CeldaTecnico({ m }) {
  return <Td className="min-w-20">{m.tecnico}</Td>
}
