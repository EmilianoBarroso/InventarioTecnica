import { useMemo, useState } from 'react'
import ModalMantenimiento from '@/components/mantenimiento/ModalMantenimiento'
import TablaMantenimientos from '@/components/mantenimiento/TablaMantenimientos'
import Button from '@/components/ui/Button'
import { Buscador, Input, Select } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Paginacion from '@/components/ui/Paginacion'
import { POR_PAGINA } from '@/config'
import { usePagina, useToast } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { estaDeBaja, estaEnReparacion, resumenComponente } from '@/lib/equipo'
import { fechaMedia, hoyISO } from '@/lib/fechas'
import { TIPOS, pluralMin } from '@/lib/tipos'
import { cn, coincide, normalizar, sugerir } from '@/lib/utils'

// Impresoras: cada fila es un envío al proveedor (en el proveedor / volvió). El resto, como en el inventario:
// «De alta» es todo lo que no es baja (incluye lo que está en reparación).
function coincideEstado(m, estado, esImpresora) {
  if (estado === 'todos') return true
  if (estado === 'baja') return estaDeBaja(m.equipo)
  if (estado === 'reparacion') return estaEnReparacion(m.equipo)
  if (esImpresora) return !estaDeBaja(m.equipo) && (estado === 'proveedor') === Boolean(m.envio_en_curso)
  return !estaDeBaja(m.equipo)
}

const FILTROS = { q: '', tipo: 'todos', estado: 'todos', desde: '', hasta: '' }

/** Historial de los mantenimientos de un tipo de equipo (/pc/mantenimientos, /impresoras/mantenimientos…). */
export default function Mantenimientos({ tipo, mantenimientos: items, equipos: listaPcs }) {
  const config = TIPOS[tipo]
  const nombres = pluralMin(config)
  const esImpresora = tipo === 'impresora'
  usePagina({
    titulo: `Historial de mantenimiento de ${config.plural}`,
    subtitulo: `Todo lo que se le hizo a ${config.articulo === 'la' ? 'las' : 'los'} ${nombres} del hospital`,
    volver: config.ruta,
  })
  const toast = useToast()
  const [f, setFiltro] = useFiltros(FILTROS)
  const [ventana, setVentana] = useState({
    abierta: false,
    mantenimiento: null,
    equipo: null,
  })


  // Mientras se escribe se sugieren los equipos ya cargados; al elegir uno, el historial se filtra por él.
  const sugerencias = useMemo(
    () =>
      sugerir(
        listaPcs,
        f.q,
        (p) => [p.nombre, p.numero_inventario, p.ip, p.area, p.interno],
        (p) => ({
          id: p.id,
          titulo: p.nombre,
          detalle: `N.º ${p.numero_inventario} · ${p.area}`,
          icono: config.icono,
        }),
      ),
    [listaPcs, f.q, config.icono],
  )
  // Si lo escrito es justo el nombre o el N.º de inventario de un equipo, se lo puede atender desde acá.
  // Los nombres pueden repetirse: si hay más de un equipo con ese texto, no se elige ninguno.
  const enAlta = useMemo(() => listaPcs.filter((p) => !estaDeBaja(p)), [listaPcs])
  const exactas = f.q ? enAlta.filter((p) => normalizar(p.nombre) === normalizar(f.q) || normalizar(p.numero_inventario) === normalizar(f.q)) : []
  const pcBuscada = exactas.length === 1 ? exactas[0] : undefined

  // Las fechas son texto 'AAAA-MM-DD', así que se comparan directo. Cualquiera de las dos puede quedar vacía.
  const rangoInvalido = Boolean(f.desde && f.hasta && f.desde > f.hasta)
  const hayFiltros = Boolean(f.q || f.desde || f.hasta || f.tipo !== 'todos' || f.estado !== 'todos')

  // Todo menos el tipo (Preventivo/Correctivo) y el estado del equipo: así las cantidades de cada desplegable
  // cuentan lo que se ve con la búsqueda y las fechas.
  const base = useMemo(
    () =>
      rangoInvalido
        ? []
        : items.filter(
            (m) =>
              coincide(
                f.q,
                m.descripcion,
                m.tecnico,
                m.proveedor,
                m.equipo?.nombre,
                m.equipo?.numero_inventario,
                ...(m.componentes ?? []).map(resumenComponente),
              ) &&
              (!f.desde || m.fecha >= f.desde) &&
              (!f.hasta || m.fecha <= f.hasta),
          ),
    [items, f.q, f.desde, f.hasta, rangoInvalido],
  )
  const cantidadTipo = (t) => base.filter((m) => m.tipo === t && coincideEstado(m, f.estado, esImpresora)).length
  const cantidadEstado = (e) => base.filter((m) => (f.tipo === 'todos' || m.tipo === f.tipo) && coincideEstado(m, e, esImpresora)).length
  const filtrados = useMemo(
    () => base.filter((m) => (f.tipo === 'todos' || m.tipo === f.tipo) && coincideEstado(m, f.estado, esImpresora)),
    [base, f.tipo, f.estado, esImpresora],
  )

  const limpiar = () => {
    for (const nombre of Object.keys(FILTROS)) setFiltro(nombre, '')
  }
  const { items: pagina, pagina: actual, total } = paginar(filtrados, f.pagina, POR_PAGINA)

  const registrar = (
    <Button icono="add" forma="esquinas" onClick={() => setVentana({ abierta: true, mantenimiento: null, equipo: null })}>
      {esImpresora ? 'Registrar envío' : 'Registrar mantenimiento'}
    </Button>
  )

  return (
    <Card>
      <CardHeader icono="build" titulo="Historial de mantenimiento" contador={items.length} acciones={registrar} />

      {items.length === 0 ? (
        <Vacio icono="build" titulo="Todavía no hay mantenimientos" accion={registrar}>
          Registrá el primero, o hacelo desde la ficha de cada {config.singular}.
        </Vacio>
      ) : (
        <>
          <div className="flex flex-wrap items-center gap-3 px-5 pb-4 min-[1100px]:flex-nowrap">
            <Buscador
              value={f.q}
              onChange={(e) => setFiltro('q', e.target.value)}
              placeholder={`${config.singular.charAt(0).toUpperCase() + config.singular.slice(1)}, ${tipo === 'impresora' ? 'proveedor o problema' : 'técnico o descripción'}…`}
              aria-label="Buscar mantenimientos"
              sugerencias={sugerencias}
              onElegir={(s) => {
                // Si otro equipo tiene el mismo nombre, se filtra por el N.º de inventario para quedarse con uno solo.
                const repetido = listaPcs.filter((p) => normalizar(p.nombre) === normalizar(s.titulo)).length > 1
                setFiltro('q', repetido ? listaPcs.find((p) => p.id === s.id).numero_inventario : s.titulo)
              }}
              className="min-w-44 flex-1 basis-52 lg:max-w-xs min-[1100px]:min-w-0"
            />
            <div role="group" aria-label="Fecha del mantenimiento" className="flex flex-wrap items-center gap-x-3 gap-y-2 min-[1100px]:shrink-0 min-[1100px]:flex-nowrap">
              <label className="flex items-center gap-2 text-sm font-semibold text-title">
                Desde
                <Input
                  type="date"
                  value={f.desde}
                  max={f.hasta || hoyISO()}
                  onChange={(e) => setFiltro('desde', e.target.value)}
                  invalido={rangoInvalido}
                  aria-invalid={rangoInvalido || undefined}
                  aria-describedby={rangoInvalido ? 'fechas-error' : undefined}
                  className="h-10 w-auto py-0 font-normal"
                />
              </label>
              <label className="flex items-center gap-2 text-sm font-semibold text-title">
                Hasta
                <Input
                  type="date"
                  value={f.hasta}
                  min={f.desde || undefined}
                  max={hoyISO()}
                  onChange={(e) => setFiltro('hasta', e.target.value)}
                  invalido={rangoInvalido}
                  aria-invalid={rangoInvalido || undefined}
                  aria-describedby={rangoInvalido ? 'fechas-error' : undefined}
                  className="h-10 w-auto py-0 font-normal"
                />
              </label>
              {(f.desde || f.hasta) && (
                <Button
                  variante="fantasma"
                  forma="esquinas"
                  tamano="sm"
                  icono="close"
                  onClick={() => {
                    setFiltro('desde', '')
                    setFiltro('hasta', '')
                  }}
                >
                  Quitar fechas
                </Button>
              )}
            </div>
            {/* «Tipo» y «Estado» van como texto de fondo del campo: sin filtro muestran su nombre, y al tocarlos se abre la lista. */}
            {!esImpresora && (
              <Select
                compacto
                aria-label="Tipo de mantenimiento"
                value={f.tipo}
                onChange={(e) => setFiltro('tipo', e.target.value)}
                className={cn('w-36 font-normal', f.tipo === 'todos' && '[&>select]:text-muted')}
                opciones={[
                  { valor: 'todos', etiqueta: 'Tipo' },
                  { valor: 'correctivo', etiqueta: `Correctivo (${cantidadTipo('correctivo')})` },
                  { valor: 'preventivo', etiqueta: `Preventivo (${cantidadTipo('preventivo')})` },
                ]}
              />
            )}
            <Select
              compacto
              aria-label="Estado del equipo"
              value={f.estado}
              onChange={(e) => setFiltro('estado', e.target.value)}
              className={cn('w-36 font-normal', f.estado === 'todos' && '[&>select]:text-muted')}
              opciones={[
                { valor: 'todos', etiqueta: 'Estado' },
                ...(esImpresora
                  ? [
                      { valor: 'proveedor', etiqueta: `En el proveedor (${cantidadEstado('proveedor')})` },
                      { valor: 'volvieron', etiqueta: `Volvieron (${cantidadEstado('volvieron')})` },
                    ]
                  : [
                      { valor: 'alta', etiqueta: `De alta (${cantidadEstado('alta')})` },
                      { valor: 'reparacion', etiqueta: `En reparación (${cantidadEstado('reparacion')})` },
                    ]),
                { valor: 'baja', etiqueta: `De baja (${cantidadEstado('baja')})` },
              ]}
            />
          </div>

          {rangoInvalido ? (
            <Vacio
              icono="event_busy"
              titulo="Las fechas están al revés"
              accion={
                <Button variante="contorno" forma="esquinas" icono="filter_alt_off" onClick={limpiar}>
                  Limpiar filtros
                </Button>
              }
            >
              <span id="fechas-error">
                «Hasta» ({fechaMedia(f.hasta)}) es anterior a «Desde» ({fechaMedia(f.desde)}). Corregí una de las dos.
              </span>
            </Vacio>
          ) : filtrados.length === 0 ? (
            <Vacio
              icono="search_off"
              titulo="Ningún mantenimiento coincide"
              accion={
                (pcBuscada || hayFiltros) && (
                  <div className="flex flex-wrap justify-center gap-2">
                    {pcBuscada && (
                      <Button
                        icono="build"
                        forma="esquinas"
                        onClick={() =>
                          setVentana({
                            abierta: true,
                            mantenimiento: null,
                            equipo: pcBuscada,
                          })
                        }
                      >
                        Registrar mantenimiento de {pcBuscada.nombre}
                      </Button>
                    )}
                    {hayFiltros && (
                      <Button variante="contorno" forma="esquinas" icono="filter_alt_off" onClick={limpiar}>
                        Limpiar filtros
                      </Button>
                    )}
                  </div>
                )
              }
            >
              {pcBuscada ? `«${pcBuscada.nombre}» todavía no tiene mantenimientos con este filtro.` : 'Probá con otra búsqueda o cambiá el filtro.'}
            </Vacio>
          ) : (
            <TablaMantenimientos
              tipo={tipo}
              items={pagina}
              onEditar={(m) => setVentana({ abierta: true, mantenimiento: m, equipo: null })}
              onNuevo={(equipo) => setVentana({ abierta: true, mantenimiento: null, equipo })}
            />
          )}

          <Paginacion pagina={actual} total={total} porPagina={POR_PAGINA} onCambiar={(p) => setFiltro('pagina', p)} />
        </>
      )}

      <ModalMantenimiento
        tipo={tipo}
        abierto={ventana.abierta}
        onCerrar={() => setVentana((v) => ({ ...v, abierta: false }))}
        mantenimiento={ventana.mantenimiento}
        equipo={ventana.equipo}
        equipos={enAlta}
        onGuardado={() => {
          toast.exito(
            ventana.mantenimiento
              ? 'Se guardó el mantenimiento.'
              : tipo === 'impresora'
                ? 'Se registró el envío: la impresora quedó en reparación.'
                : 'Se registró el mantenimiento.',
          )
          setVentana({ abierta: false, mantenimiento: null, equipo: null })
        }}
      />
    </Card>
  )
}
