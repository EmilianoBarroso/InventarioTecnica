import { useState } from 'react'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Paginacion from '@/components/ui/Paginacion'
import Pestanas from '@/components/ui/Pestanas'
import { Fila, Tabla, Td, Th } from '@/components/ui/Tabla'
import { POR_PAGINA } from '@/config'
import { paginar } from '@/hooks/useFiltros'
import { fechaCorta } from '@/lib/fechas'
import { delFiltro, enDeposito, FILTROS_HISTORIAL } from '@/lib/historialTelefono'
import { DetalleRegistro, TipoRegistro } from './RegistroTelefono'

/**
 * Ficha de un teléfono: su historial completo, del más reciente al más viejo, con filtro por clase de registro.
 * No se edita ni se pisa. `id="historial"`: a donde lleva «Ver historial».
 */
export default function HistorialTelefono({ movimientos }) {
  const [filtro, setFiltro] = useState('todo')
  const [numero, setNumero] = useState(1)
  const filtrados = movimientos.filter((m) => delFiltro(m, filtro))
  const { items, pagina, total } = paginar(filtrados, numero, POR_PAGINA)

  return (
    <Card id="historial" tabIndex={-1} className="scroll-mt-24">
      <CardHeader icono="history" titulo="Historial del teléfono" contador={movimientos.length} nivel={3} />
      <p className="-mt-2 px-5 pb-1 text-[13px] text-muted">Intervenciones y cambios de este teléfono. No se edita ni se pisa.</p>
      <Pestanas
        etiqueta="Clase de registro"
        valor={filtro}
        onCambiar={(v) => {
          setFiltro(v)
          setNumero(1)
        }}
        opciones={FILTROS_HISTORIAL.map((o) => ({ ...o, cantidad: movimientos.filter((m) => delFiltro(m, o.valor)).length }))}
      />
      {filtrados.length === 0 ? (
        <Vacio icono="history" titulo="Sin registros de esta clase" className="pt-2" />
      ) : (
        <Tabla etiqueta="Historial del teléfono">
          <thead>
            <tr>
              <Th>Fecha</Th>
              <Th>Tipo</Th>
              <Th>Área</Th>
              <Th>Interno</Th>
              <Th>Descripción</Th>
              <Th>Responsable</Th>
            </tr>
          </thead>
          <tbody>
            {items.map((m) => (
              <Fila key={m.id}>
                <Td className="w-px whitespace-nowrap tabular-nums">
                  {fechaCorta(m.fecha)}
                  <div className="text-xs text-muted">{m.hora}</div>
                </Td>
                <Td className="w-px">
                  <TipoRegistro movimiento={m} />
                </Td>
                <Td>
                  {enDeposito(m) ? 'Depósito' : m.area || '—'}
                  <div className="text-xs text-muted">{enDeposito(m) ? m.ubicacion : m.sector}</div>
                </Td>
                <Td className="w-px font-mono text-[13px] tabular-nums">{m.interno || '—'}</Td>
                <Td className="min-w-48 wrap-break-word">
                  <DetalleRegistro movimiento={m} />
                </Td>
                <Td>{m.usuario || <span className="text-muted italic">Sin registrar</span>}</Td>
              </Fila>
            ))}
          </tbody>
        </Tabla>
      )}
      <Paginacion pagina={pagina} total={total} porPagina={POR_PAGINA} onCambiar={setNumero} />
    </Card>
  )
}
