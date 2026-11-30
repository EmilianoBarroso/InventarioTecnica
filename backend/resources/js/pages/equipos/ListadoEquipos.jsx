import { useLayoutEffect, useMemo, useRef, useState } from 'react'
import { Link, useNavigate } from '@/lib/navegacion'
import ModalBaja from '@/components/equipos/ModalBaja'
import ModalReparada from '@/components/equipos/ModalReparada'
import ModalReparacion from '@/components/equipos/ModalReparacion'
import ModalMantenimiento from '@/components/mantenimiento/ModalMantenimiento'
import Badge, { SistemaBadge } from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Buscador, Select } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import { MenuFila } from '@/components/ui/Menu'
import { Confirmar } from '@/components/ui/Modal'
import Paginacion from '@/components/ui/Paginacion'
import Segmented from '@/components/ui/Segmented'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { POR_PAGINA } from '@/config'
import { usePagina, useToast } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { estaDeBaja, estaEnReparacion, ubicacion } from '@/lib/equipo'
import { fechaMedia } from '@/lib/fechas'
import { TIPOS, pluralMin } from '@/lib/tipos'
import { cn, coincide, normalizar, sugerir } from '@/lib/utils'
import { equiposApi } from '@/services/equipos'

// Por defecto se ven los equipos de alta (incluye las PC en reparación); los de baja se piden con ?estado=baja (o «Todas»).
// El sector depende del área: solo se filtra por sector si hay un área elegida.
const FILTROS = { q: '', area: '', sector: '', estado: 'alta' }

// Área y Sector con el mismo ancho (160 px desde md), así entran en una línea con el buscador y el estado.
const ANCHO_FILTRO = 'min-w-48 flex-1 basis-48 md:w-40 md:min-w-0 md:flex-none md:shrink xl:shrink-0'

/** Nombres únicos (sin importar mayúsculas ni tildes), ordenados. */
function unicos(nombres) {
  const mapa = new Map()
  for (const n of nombres) if (n && !mapa.has(normalizar(n))) mapa.set(normalizar(n), n)
  return [...mapa.values()].sort((a, b) => a.localeCompare(b, 'es'))
}

// En PC, la columna del sistema operativo muestra el detalle de la baja (o de la reparación, con ese filtro) en vez del sistema.
const ETIQUETA_SISTEMA = { reparacion: 'Qué le pasa', baja: 'Motivo de la baja', todas: 'Sistema / baja' }

/**
 * Por qué y desde cuándo (baja o reparación): el motivo, debajo la fecha y, separada, la observación.
 * Si el texto no entra, se acorta y aparece «Ver más» para desplegarlo hacia abajo.
 */
function DetalleEstado({ motivo: motivoGuardado, fecha, observacion }) {
  const [abierto, setAbierto] = useState(false)
  const [hayMas, setHayMas] = useState(false)
  const motivoRef = useRef(null)
  const detalleRef = useRef(null)
  const motivo = motivoGuardado || 'Sin motivo'

  // Solo se mide con el texto acortado: si algo queda cortado, se ofrece «Ver más».
  useLayoutEffect(() => {
    if (abierto) return
    const corta = (el) => Boolean(el) && el.scrollHeight > el.clientHeight + 1
    setHayMas(corta(motivoRef.current) || corta(detalleRef.current))
  }, [abierto, motivo, observacion])

  return (
    <div className="w-44 max-w-full">
      <p ref={motivoRef} className={cn('font-semibold break-words text-title', !abierto && 'line-clamp-1')}>
        {motivo}
      </p>
      <p className="mt-0.5 text-xs text-muted">{fechaMedia(fecha)}</p>
      {observacion && (
        <p ref={detalleRef} className={cn('mt-1.5 text-xs break-words text-muted', !abierto && 'line-clamp-2')}>
          {observacion}
        </p>
      )}
      {(hayMas || abierto) && (
        <button
          type="button"
          onClick={() => setAbierto((v) => !v)}
          aria-expanded={abierto}
          className="mt-1 rounded text-xs font-semibold text-primary hover:underline dark:text-primary-bright"
        >
          {abierto ? 'Ver menos' : 'Ver más'}
        </button>
      )}
    </div>
  )
}

/** Si el equipo entra en el filtro de estado elegido («De alta» no incluye los de baja, pero sí los en reparación). */
function coincideEstado(equipo, estado) {
  if (estado === 'todas') return true
  if (estado === 'baja') return estaDeBaja(equipo)
  if (estado === 'reparacion') return estaEnReparacion(equipo)
  return !estaDeBaja(equipo)
}

/** Listado de un tipo de equipo (PC, impresoras, teléfonos o routers). */
export default function ListadoEquipos({ tipo, equipos: datos }) {
  const config = TIPOS[tipo]
  const esPc = tipo === 'pc'
  const esImpresora = tipo === 'impresora'
  // Las PC se mandan a reparación a mano; las impresoras quedan en reparación al registrar su envío al proveedor.
  const conReparacion = esPc || esImpresora
  usePagina({ titulo: config.plural, subtitulo: config.subtitulo })
  const toast = useToast()
  const navigate = useNavigate()
  const [f, setFiltro] = useFiltros(FILTROS)
  const [aEliminar, setAEliminar] = useState(null)
  const [eliminando, setEliminando] = useState(false)
  const [paraMantenimiento, setParaMantenimiento] = useState(null)
  const [aDarDeBaja, setADarDeBaja] = useState(null)
  const [aDarDeAlta, setADarDeAlta] = useState(null)
  const [dandoDeAlta, setDandoDeAlta] = useState(false)
  const [aReparar, setAReparar] = useState(null)
  const [aMarcarReparada, setAMarcarReparada] = useState(null)

  const equipos = useMemo(() => datos ?? [], [datos])

  const areas = useMemo(() => unicos(equipos.map((e) => e.area)), [equipos])
  // Los sectores del área elegida que tienen equipos en esta lista.
  const sectores = useMemo(
    () => (f.area ? unicos(equipos.filter((e) => normalizar(e.area) === normalizar(f.area)).map((e) => e.sector)) : []),
    [equipos, f.area],
  )
  const sector = f.area ? f.sector : ''

  const deBaja = equipos.filter(estaDeBaja).length
  // «De alta» incluye las PC en reparación: siguen en el inventario.
  const cantidades = {
    alta: equipos.length - deBaja,
    reparacion: equipos.filter(estaEnReparacion).length,
    baja: deBaja,
    todas: equipos.length,
  }

  const filtrados = useMemo(
    () =>
      equipos.filter(
        (e) =>
          coincide(f.q, e.nombre, e.numero_inventario, e.ip, e.marca, e.modelo, e.interno, e.sistema_operativo) &&
          (!f.area || normalizar(e.area) === normalizar(f.area)) &&
          (!sector || normalizar(e.sector) === normalizar(sector)) &&
          coincideEstado(e, f.estado),
      ),
    [equipos, f.q, f.area, sector, f.estado],
  )

  // Mientras se escribe, se sugieren los equipos que ya están cargados; al elegir uno se abre su ficha.
  const sugerencias = useMemo(
    () =>
      sugerir(
        equipos,
        f.q,
        (e) => [e.nombre, e.numero_inventario, e.ip, e.marca, e.modelo, e.interno],
        (e) => ({ id: e.id, titulo: e.nombre, detalle: `N.º ${e.numero_inventario} · ${ubicacion(e)}`, icono: config.icono }),
      ),
    [equipos, f.q, config.icono],
  )

  // En PC el detalle de la reparación reemplaza la columna del sistema operativo; en impresoras va en una columna aparte.
  const detalleReparacion = esImpresora && f.estado === 'reparacion'

  const { items, pagina, total } = paginar(filtrados, f.pagina, POR_PAGINA)
  const hayFiltros = Boolean(f.q || f.area || sector || f.estado !== 'alta')

  const limpiar = () => {
    setFiltro('q', '')
    setFiltro('area', '')
    setFiltro('sector', '')
    setFiltro('estado', 'alta')
  }

  // Cada área tiene sus sectores: al cambiar el área, el sector elegido deja de servir.
  const elegirArea = (area) => {
    setFiltro('area', area)
    setFiltro('sector', '')
  }

  const darDeAlta = async () => {
    setDandoDeAlta(true)
    try {
      await equiposApi.darDeAlta(aDarDeAlta.id)
      toast.exito(`«${aDarDeAlta.nombre}» volvió a estar de alta.`)
      setADarDeAlta(null)
    } catch (e) {
      toast.error(e.message || 'No se pudo dar de alta.')
      setADarDeAlta(null)
    } finally {
      setDandoDeAlta(false)
    }
  }

  const eliminar = async () => {
    setEliminando(true)
    try {
      await equiposApi.eliminar(aEliminar.id)
      toast.exito(`Se eliminó «${aEliminar.nombre}».`)
      setAEliminar(null)
    } catch (e) {
      toast.error(e.message || 'No se pudo eliminar.')
    } finally {
      setEliminando(false)
    }
  }

  const nueva = (
    <Button as={Link} to={`${config.ruta}/nuevo`} icono="add" forma="esquinas">
      {config.nueva}
    </Button>
  )

  return (
    <Card>
      <CardHeader
        icono={config.icono}
        titulo={config.plural}
        contador={cantidades.alta}
        acciones={
          <>
            <Button as={Link} to={`${config.ruta}/mantenimientos`} variante="contorno" forma="esquinas" icono="history">
              Historial de mantenimiento
            </Button>
            {nueva}
          </>
        }
      />

      {equipos.length === 0 ? (
        <Vacio icono={config.icono} titulo={`Todavía no cargaste ${pluralMin(config)}`} accion={nueva}>
          Con «{config.nueva}» {config.articulo === 'la' ? 'la' : 'lo'} cargás paso a paso.
        </Vacio>
      ) : (
        <>
          <div className="flex flex-wrap items-center gap-3 px-5 pb-4 md:flex-nowrap">
            <Buscador
              value={f.q}
              onChange={(e) => setFiltro('q', e.target.value)}
              placeholder="Nombre, N.º o IP…"
              aria-label={`Buscar en ${config.plural}`}
              sugerencias={sugerencias}
              onElegir={(s) => navigate(`${config.ruta}/${s.id}`)}
              className="min-w-56 flex-1 basis-64 md:min-w-0 md:basis-32 lg:max-w-xs"
            />
            <Select
              compacto
              value={f.area}
              onChange={(e) => elegirArea(e.target.value)}
              placeholder="Todas las áreas"
              opciones={areas.map((a) => ({ valor: a, etiqueta: a }))}
              aria-label="Filtrar por área"
              title={f.area || undefined}
              className={ANCHO_FILTRO}
            />
            <Select
              compacto
              value={sector}
              onChange={(e) => setFiltro('sector', e.target.value)}
              placeholder="Sector"
              opciones={sectores.map((s) => ({ valor: s, etiqueta: s }))}
              disabled={!f.area}
              aria-label="Filtrar por sector"
              title={f.area ? sector || `Todos los sectores de «${f.area}»` : 'Elegí primero un área'}
              className={ANCHO_FILTRO}
            />
            <Segmented
              etiqueta="Estado"
              valor={f.estado}
              onCambiar={(v) => setFiltro('estado', v)}
              className="max-w-full md:ml-auto md:shrink-0"
              opciones={[
                { valor: 'alta', etiqueta: 'De alta', cantidad: cantidades.alta },
                ...(conReparacion ? [{ valor: 'reparacion', etiqueta: 'En reparación', cantidad: cantidades.reparacion }] : []),
                { valor: 'baja', etiqueta: 'De baja', cantidad: cantidades.baja },
                { valor: 'todas', etiqueta: 'Todas', cantidad: cantidades.todas },
              ]}
            />
          </div>

          {filtrados.length === 0 ? (
            <Vacio
              icono="search_off"
              titulo="Ningún resultado coincide"
              accion={
                hayFiltros && (
                  <Button variante="contorno" forma="esquinas" icono="filter_alt_off" onClick={limpiar}>
                    Limpiar filtros
                  </Button>
                )
              }
            >
              Probá con otra búsqueda o cambiá los filtros.
            </Vacio>
          ) : (
            <Tabla etiqueta={`Listado de ${pluralMin(config)}`}>
              <thead>
                <tr>
                  <Th>{config.columnaNombre ?? config.singular.charAt(0).toUpperCase() + config.singular.slice(1)}</Th>
                  {config.columnas.map((c) => (
                    <Th key={c.etiqueta} className={cn(c.centro && 'w-px text-center')} title={c.corta ? c.etiqueta : undefined}>
                      {c.insignia === 'sistema' ? (ETIQUETA_SISTEMA[f.estado] ?? c.etiqueta) : (c.corta ?? c.etiqueta)}
                    </Th>
                  ))}
                  {detalleReparacion && <Th>Problema</Th>}
                  <Th>
                    <span className="sr-only">Acciones</span>
                  </Th>
                </tr>
              </thead>
              <tbody>
                {items.map((e) => (
                  <Fila key={e.id}>
                    <Td className="w-[26%] max-w-0">
                      <Link to={`${config.ruta}/${e.id}`} className="block rounded-md hover:underline" title={e.nombre}>
                        <Principal titulo={e.nombre} detalle={`N.º ${e.numero_inventario}`} truncar />
                      </Link>
                      {estaDeBaja(e) && (
                        <Badge className="mt-1" title={e.motivo_baja ? `Motivo: ${e.motivo_baja}` : undefined}>
                          De baja
                        </Badge>
                      )}
                      {estaEnReparacion(e) && !esImpresora && (
                        <Badge tono="aviso" className="mt-1" title={e.motivo_reparacion ? `${esImpresora ? 'Problema' : 'Qué le pasa'}: ${e.motivo_reparacion}` : undefined}>
                          En reparación
                        </Badge>
                      )}
                    </Td>
                    {config.columnas.map((c) => (
                      <Td
                        key={c.etiqueta}
                        className={cn(
                          c.mono && 'font-mono text-[13px] whitespace-nowrap tabular-nums',
                          c.centro && 'w-px text-center tabular-nums',
                          c.truncar && 'w-[24%] max-w-0',
                          c.truncar && !c.detalle && 'truncate',
                        )}
                        title={c.truncar ? (c.detalle ? ubicacion(e) : c.valor(e)) : undefined}
                      >
                        {c.detalle ? (
                          // Dos renglones: el área y, debajo, el sector (cada uno con «…» si no entra).
                          <div className="min-w-0">
                            <div className="truncate">{c.valor(e)}</div>
                            {c.detalle(e) && <div className="mt-0.5 truncate text-xs text-muted">{c.detalle(e)}</div>}
                          </div>
                        ) : c.insignia !== 'sistema' ? (
                          c.valor(e)
                        ) : estaDeBaja(e) ? (
                          <DetalleEstado motivo={e.motivo_baja} fecha={e.fecha_baja} observacion={e.observacion_baja} />
                        ) : estaEnReparacion(e) && f.estado === 'reparacion' ? (
                          <DetalleEstado motivo={e.motivo_reparacion} fecha={e.fecha_reparacion} />
                        ) : (
                          <SistemaBadge sistema={c.valor(e)} resumido />
                        )}
                      </Td>
                    ))}
                    {detalleReparacion && (
                      <Td>
                        <DetalleEstado motivo={e.motivo_reparacion} fecha={e.fecha_reparacion} />
                      </Td>
                    )}
                    <Td>
                      <div className="flex items-center justify-end gap-2">
                        {esImpresora && estaEnReparacion(e) && f.estado !== 'reparacion' && (
                          <Badge tono="aviso" grande title="Está en el proveedor: no se le pueden registrar mantenimientos hasta que vuelva">
                            En reparación
                          </Badge>
                        )}
                        {!estaDeBaja(e) && !(esImpresora && estaEnReparacion(e)) && (
                          <Button
                            variante="suave"
                            forma="esquinas"
                            tamano="sm"
                            icono="add"
                            onClick={() => setParaMantenimiento(e)}
                            aria-label={`Registrar mantenimiento de ${e.nombre}`}
                            title={`Registrar mantenimiento de ${e.nombre}`}
                          >
                            {esImpresora ? 'Enviar a reparación' : 'Nuevo mantenimiento'}
                          </Button>
                        )}
                        <Button
                          as={Link}
                          to={`${config.ruta}/${e.id}`}
                          variante="fantasma"
                          forma="esquinas"
                          tamano="sm"
                          icono="visibility"
                          aria-label={`Ver ${e.nombre}`}
                          title={`Ver ${e.nombre}`}
                        />
                        <MenuFila
                          etiqueta={`Más acciones de ${e.nombre}`}
                          items={[
                            { etiqueta: 'Editar', icono: 'edit', a: `${config.ruta}/${e.id}/editar` },
                            conReparacion && !estaDeBaja(e)
                              ? estaEnReparacion(e)
                                ? { etiqueta: 'Marcar como reparada', icono: 'build_circle', onClick: () => setAMarcarReparada(e) }
                                : esPc
                                  ? { etiqueta: 'Enviar a reparación', icono: 'build_circle', onClick: () => setAReparar(e) }
                                  : null
                              : null,
                            estaDeBaja(e)
                              ? { etiqueta: 'Volver a dar de alta', icono: 'unarchive', onClick: () => setADarDeAlta(e) }
                              : { etiqueta: 'Dar de baja', icono: 'archive', onClick: () => setADarDeBaja(e) },
                            'separador',
                            { etiqueta: 'Eliminar', icono: 'delete', peligro: true, onClick: () => setAEliminar(e) },
                          ]}
                        />
                      </div>
                    </Td>
                  </Fila>
                ))}
              </tbody>
            </Tabla>
          )}

          <Paginacion pagina={pagina} total={total} porPagina={POR_PAGINA} onCambiar={(p) => setFiltro('pagina', p)} />
        </>
      )}

      <Confirmar
        abierto={Boolean(aEliminar)}
        onCerrar={() => !eliminando && setAEliminar(null)}
        onConfirmar={eliminar}
        cargando={eliminando}
        titulo={`Eliminar ${config.articulo} ${config.singular}`}
        textoConfirmar="Eliminar"
        icono="delete"
      >
        Vas a eliminar <strong className="font-semibold text-title">{aEliminar?.nombre}</strong> (N.º{' '}
        {aEliminar?.numero_inventario})
        {esPc ? ', con todos sus componentes y su historial de mantenimiento' : ', con su historial de mantenimiento'}. No se puede deshacer.{' '}
        Si dejó de usarse, conviene dar{config.articulo === 'la' ? 'la' : 'lo'} de baja: así se conserva el historial.
      </Confirmar>

      <ModalBaja
        abierto={Boolean(aDarDeBaja)}
        onCerrar={() => setADarDeBaja(null)}
        equipo={aDarDeBaja}
        onGuardado={() => {
          toast.exito(`«${aDarDeBaja.nombre}» quedó de baja.`)
          setADarDeBaja(null)
            }}
      />

      <Confirmar
        abierto={Boolean(aDarDeAlta)}
        onCerrar={() => !dandoDeAlta && setADarDeAlta(null)}
        onConfirmar={darDeAlta}
        cargando={dandoDeAlta}
        titulo="Volver a dar de alta"
        textoConfirmar="Dar de alta"
        variante="primario"
        icono="unarchive"
      >
        <strong className="font-semibold text-title">{aDarDeAlta?.nombre}</strong> va a volver a aparecer en la lista y se le podrán
        registrar mantenimientos.
      </Confirmar>

      <ModalReparacion
        abierto={Boolean(aReparar)}
        onCerrar={() => setAReparar(null)}
        equipo={aReparar}
        onGuardado={() => {
          toast.exito(`«${aReparar.nombre}» quedó en reparación.`)
          setAReparar(null)
            }}
      />

      <ModalReparada
        abierto={Boolean(aMarcarReparada)}
        onCerrar={() => setAMarcarReparada(null)}
        equipo={aMarcarReparada}
        onGuardado={(equipo) => {
          toast.exito(`«${equipo.nombre}» volvió de la reparación.`)
          setAMarcarReparada(null)
        }}
      />

      <ModalMantenimiento
        abierto={Boolean(paraMantenimiento)}
        onCerrar={() => setParaMantenimiento(null)}
        equipo={paraMantenimiento}
        onGuardado={() => {
          toast.exito(
            esImpresora
              ? `Se registró el envío: «${paraMantenimiento.nombre}» quedó en reparación.`
              : 'Se registró el mantenimiento.',
          )
          setParaMantenimiento(null)
        }}
      />
    </Card>
  )
}
