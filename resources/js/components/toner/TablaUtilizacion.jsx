import { usePage } from '@inertiajs/react'
import { useState } from 'react'
import Badge from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Confirmar } from '@/components/ui/Modal'
import { Fila, Tabla, Td, Th } from '@/components/ui/Tabla'
import { useToast } from '@/hooks/contexto'
import { fechaCorta } from '@/lib/fechas'
import { Link } from '@/lib/navegacion'
import { numero } from '@/lib/numeros'
import { tonerApi } from '@/services/toner'

/**
 * Los registros de utilización de tóner: instalado (fecha · contador), reemplazado y páginas impresas. El abierto
 * figura «En uso». «Anular» lo ve solo el administrador, en la última instalación de cada impresora.
 * `conToner` / `conImpresora` eligen qué columnas se muestran (la ficha de cada uno ya sabe cuál es).
 * `filaAImpresora`: un clic en la fila abre la impresora (en el historial general), salvo si fue eliminada.
 */
export default function TablaUtilizacion({
  items,
  conToner = false,
  conImpresora = false,
  filaAImpresora = false,
  etiqueta = 'Utilización de tóner',
}) {
  const toast = useToast()
  const administrador = Boolean(usePage().props.auth.user?.administrador)
  const [aAnular, setAAnular] = useState(null)
  const [anulando, setAnulando] = useState(false)

  const anular = async () => {
    setAnulando(true)
    try {
      await tonerApi.anularInstalacion(aAnular.id)
      toast.exito('Se anuló la instalación: la unidad volvió al stock.')
      setAAnular(null)
    } catch (e) {
      setAAnular(null)
      toast.error(e.message || 'No se pudo anular la instalación.')
    } finally {
      setAnulando(false)
    }
  }

  return (
    <>
      <Tabla etiqueta={etiqueta}>
        <thead>
          <tr>
            {conToner && <Th>Tóner</Th>}
            {conImpresora && <Th>Impresora</Th>}
            <Th>Instalado</Th>
            <Th>Reemplazado</Th>
            <Th className="text-right">Páginas impresas</Th>
            <Th>Registró</Th>
            {administrador && (
              <Th>
                <span className="sr-only">Acciones</span>
              </Th>
            )}
          </tr>
        </thead>
        <tbody>
          {items.map((u) => (
            <Fila key={u.id} a={filaAImpresora && u.equipo_id ? `/impresoras/${u.equipo_id}` : undefined}>
              {conToner && (
                <Td>
                  <Link to={`/toner/${u.toner_id}`} className="rounded-md font-semibold text-title hover:underline">
                    {u.toner}
                  </Link>
                </Td>
              )}
              {conImpresora && (
                <Td>
                  {u.equipo_id ? (
                    <Link to={`/impresoras/${u.equipo_id}`} className="rounded-md font-semibold text-title hover:underline">
                      {u.impresora}
                    </Link>
                  ) : (
                    <span className="font-semibold text-title">{u.impresora}</span>
                  )}
                </Td>
              )}
              <Td className="whitespace-nowrap">
                {fechaCorta(u.fecha_instalacion)} · {numero(u.contador_inicial)}
              </Td>
              <Td className="whitespace-nowrap">
                {u.en_uso ? (
                  <Badge tono="exito">En uso</Badge>
                ) : (
                  <>
                    {fechaCorta(u.fecha_reemplazo)} · {numero(u.contador_final)}
                  </>
                )}
              </Td>
              <Td className="text-right tabular-nums">{u.en_uso ? '—' : numero(u.paginas)}</Td>
              <Td>{u.usuario}</Td>
              {administrador && (
                <Td className="text-right">
                  {u.anulable && (
                    <Button
                      variante="fantasmaPeligro"
                      tamano="sm"
                      icono="undo"
                      onClick={() => setAAnular(u)}
                      aria-label={`Anular la instalación del ${fechaCorta(u.fecha_instalacion)} en ${u.impresora}`}
                    >
                      Anular
                    </Button>
                  )}
                </Td>
              )}
            </Fila>
          ))}
        </tbody>
      </Tabla>

      <Confirmar
        abierto={Boolean(aAnular)}
        onCerrar={() => !anulando && setAAnular(null)}
        onConfirmar={anular}
        cargando={anulando}
        titulo="Anular la instalación"
        textoConfirmar="Anular"
        icono="undo"
      >
        {aAnular && (
          <>
            Vas a anular la instalación del <strong className="font-semibold text-title">{fechaCorta(aAnular.fecha_instalacion)}</strong> en{' '}
            <strong className="font-semibold text-title">{aAnular.impresora}</strong>. La unidad vuelve al stock y se reabre el registro
            anterior de la impresora, con el tóner que usaba antes. No se puede deshacer.
          </>
        )}
      </Confirmar>
    </>
  )
}
