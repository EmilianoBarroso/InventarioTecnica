import { useLayoutEffect, useMemo, useRef, useState } from 'react'
import { Link, useNavigate } from '@/lib/navegacion'
import ModalBaja from '@/components/equipos/ModalBaja'
import ModalCambiarAsignacion from '@/components/equipos/ModalCambiarAsignacion'
import ModalCambiarTelefono from '@/components/equipos/ModalCambiarTelefono'
import ModalIntervencion from '@/components/equipos/ModalIntervencion'
import ModalInstalarToner from '@/components/toner/ModalInstalarToner'
import ModalReparada from '@/components/equipos/ModalReparada'
import ModalReparacion from '@/components/equipos/ModalReparacion'
import PestanasImpresoras from '@/components/equipos/PestanasImpresoras'
import ModalMantenimiento from '@/components/mantenimiento/ModalMantenimiento'
import Badge, { ServidorBadge, SistemaBadge } from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Buscador, Select } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import { MenuFila } from '@/components/ui/Menu'
import Paginacion from '@/components/ui/Paginacion'
import Pestanas from '@/components/ui/Pestanas'
import Segmented from '@/components/ui/Segmented'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { POR_PAGINA } from '@/config'
import { usePagina, usePermisos, useToast } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { esServidor, estaEnReparacion, ubicacion } from '@/lib/equipo'
import { columnaArea, columnaUbicacionServidor } from '@/lib/tipos/comun'
import { fechaMedia } from '@/lib/fechas'
import { configDe, conMantenimiento, pluralMin, TIPOS } from '@/lib/tipos'
import { cn, coincide, normalizar, sugerir, unicos } from '@/lib/utils'
import ListadoRed from './ListadoRed'

// La lista trae solo los equipos activos (los de baja están en el Depósito). «De alta» incluye los que están en reparación.
// El sector depende del área: solo se filtra por sector si hay un área elegida.
// `clasificacion` solo se usa en «PC y Servidores», que tiene una pestaña por clasificación.
const FILTROS = { q: '', area: '', sector: '', clasificacion: 'pc', estado: 'alta' }

const PESTANAS_PC = [
  { valor: 'pc', etiqueta: 'PC', icono: 'computer' },
  { valor: 'servidor', etiqueta: 'Servidores', icono: 'dns' },
]

// Área y Sector con el mismo ancho (160 px desde md), así entran en una línea con el buscador y el estado.
const ANCHO_FILTRO = 'min-w-48 flex-1 basis-48 md:w-40 md:min-w-0 md:flex-none md:shrink xl:shrink-0'

/**
 * Qué le pasa y desde cuándo está en reparación: el motivo y, debajo, la fecha.
 * Si el texto no entra, se acorta y aparece «Ver más» para desplegarlo hacia abajo.
 */
function DetalleEstado({ motivo: motivoGuardado, fecha }) {
  const [abierto, setAbierto] = useState(false)
  const [hayMas, setHayMas] = useState(false)
  const motivoRef = useRef(null)
  const motivo = motivoGuardado || 'Sin motivo'

  // Solo se mide con el texto acortado: si algo queda cortado, se ofrece «Ver más».
  useLayoutEffect(() => {
    if (abierto) return
    const el = motivoRef.current
    setHayMas(Boolean(el) && el.scrollHeight > el.clientHeight + 1)
  }, [abierto, motivo])

  return (
    <div className="w-44 max-w-full">
      <p ref={motivoRef} className={cn('font-semibold break-words text-title', !abierto && 'line-clamp-1')}>
        {motivo}
      </p>
      <p className="mt-0.5 text-xs text-muted">{fechaMedia(fecha)}</p>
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

/** Lo que se busca de un equipo; en teléfonos, también el área y el sector. */
function buscables(config, e) {
  const datos = [e.nombre, e.numero_inventario, e.ip, e.marca, e.modelo, e.interno]
  return config.buscaPorUbicacion ? [...datos, e.area, e.sector] : datos
}

/** Listado de un tipo de equipo. Los equipos de red tienen su propia lista, con pestañas por tipo (`ListadoRed`). */
export default function ListadoEquipos(props) {
  return props.tipo === 'red' ? <ListadoRed {...props} /> : <Listado {...props} />
}

function Listado({ tipo, equipos: datos, enDeposito = 0, cantidadToner = 0, toners = [], impresoras = [] }) {
  const config = TIPOS[tipo]
  const { administrador, puedeEditar } = usePermisos()
  const esPc = tipo === 'pc'
  const esImpresora = tipo === 'impresora'
  const esTelefono = tipo === 'telefono'
  const mantiene = conMantenimiento(config)
  // Las PC se mandan a reparación a mano; las impresoras quedan en reparación al registrar su envío al proveedor.
  const conReparacion = esPc || esImpresora
  const titulo = config.tituloLista ?? config.titulo ?? config.plural
  usePagina({ titulo, subtitulo: config.subtitulo })
  const toast = useToast()
  const navigate = useNavigate()
  const [f, setFiltro] = useFiltros(FILTROS)
  const [paraMantenimiento, setParaMantenimiento] = useState(null)
  const [aDarDeBaja, setADarDeBaja] = useState(null)
  const [aReparar, setAReparar] = useState(null)
  const [aMarcarReparada, setAMarcarReparada] = useState(null)
  const [aIntervenir, setAIntervenir] = useState(null)
  const [aAsignar, setAAsignar] = useState(null)
  const [aCambiarTelefono, setACambiarTelefono] = useState(null)
  const [aCambiarToner, setACambiarToner] = useState(null)

  const equipos = useMemo(() => datos ?? [], [datos])
  // Solo las impresoras de alta admiten «Cambiar tóner» (no las que están en reparación).
  const impresoraDeAlta = (e) => impresoras.find((i) => i.id === e.id)

  const areas = useMemo(() => unicos(equipos.map((e) => e.area)), [equipos])
  // Los sectores del área elegida que tienen equipos en esta lista.
  const sectores = useMemo(
    () => (f.area ? unicos(equipos.filter((e) => normalizar(e.area) === normalizar(f.area)).map((e) => e.sector)) : []),
    [equipos, f.area],
  )
  const sector = f.area ? f.sector : ''

  const clasificacion = esPc ? (PESTANAS_PC.some((c) => c.valor === f.clasificacion) ? f.clasificacion : 'pc') : 'todos'
  // Los de la pestaña elegida: las cantidades de la lista se cuentan sobre ellos.
  const deLaClase = useMemo(
    () => (clasificacion === 'todos' ? equipos : equipos.filter((e) => esServidor(e) === (clasificacion === 'servidor'))),
    [equipos, clasificacion],
  )
  // Las palabras de la pestaña activa («Nuevo servidor», «servidores»…).
  const configLista = configDe(tipo, { clasificacion })
  const plural = clasificacion === 'servidor' ? 'servidores' : pluralMin(config)
  const enReparacion = deLaClase.filter(estaEnReparacion).length
  const cantidadPestana = (valor) => equipos.filter((e) => esServidor(e) === (valor === 'servidor')).length
  const columnas =
    clasificacion === 'servidor' ? config.columnas.map((c) => (c === columnaArea ? columnaUbicacionServidor : c)) : config.columnas
  // Un `?estado=` viejo (por ejemplo «baja») o que este tipo no tiene cae en «De alta».
  const estado = conReparacion && f.estado === 'reparacion' ? 'reparacion' : 'alta'

  const filtrados = useMemo(
    () =>
      deLaClase.filter(
        (e) =>
          coincide(f.q, ...buscables(config, e), e.sistema_operativo) &&
          (!f.area || normalizar(e.area) === normalizar(f.area)) &&
          (!sector || normalizar(e.sector) === normalizar(sector)) &&
          (estado !== 'reparacion' || estaEnReparacion(e)),
      ),
    [config, deLaClase, f.q, f.area, sector, estado],
  )

  // Mientras se escribe, se sugieren los equipos que ya están cargados; al elegir uno se abre su ficha.
  const sugerencias = useMemo(
    () =>
      sugerir(
        equipos,
        f.q,
        (e) => buscables(config, e),
        (e) => ({
          id: e.id,
          titulo: e.nombre,
          detalle: [esServidor(e) && 'Servidor', `N.º ${e.numero_inventario}`, ubicacion(e)].filter(Boolean).join(' · '),
          icono: config.icono,
        }),
      ),
    [config, equipos, f.q],
  )

  // En PC el detalle de la reparación reemplaza la columna del sistema operativo; en impresoras va en una columna aparte.
  const detalleReparacion = esImpresora && estado === 'reparacion'

  const { items, pagina, total } = paginar(filtrados, f.pagina, POR_PAGINA)
  const hayFiltros = Boolean(f.q || f.area || sector || estado !== 'alta')

  const limpiar = () => {
    setFiltro('q', '')
    setFiltro('area', '')
    setFiltro('sector', '')
    setFiltro('estado', 'alta')
  }

  // Cada pestaña tiene sus áreas y sectores: al cambiar, lo elegido deja de servir.
  const elegirPestana = (valor) => {
    setFiltro('area', '')
    setFiltro('sector', '')
    setFiltro('estado', 'alta')
    setFiltro('clasificacion', valor)
  }

  // Cada área tiene sus sectores: al cambiar el área, el sector elegido deja de servir.
  const elegirArea = (area) => {
    setFiltro('area', area)
    setFiltro('sector', '')
  }

  // En la pestaña «Servidores», el botón de alta carga un servidor.
  const consultaNueva = clasificacion === 'servidor' ? '?clasificacion=servidor' : ''
  // El visor solo consulta: no ve los botones que cargan o cambian algo.
  const nueva = puedeEditar && (
    <Button as={Link} to={`${config.ruta}/nuevo${consultaNueva}`} icono="add" forma="esquinas">
      {configLista.nueva}
    </Button>
  )

  const verDeposito = enDeposito > 0 && (
    <Button as={Link} to={`/deposito?tipo=${tipo}`} variante="contorno" forma="esquinas" icono="warehouse">
      {enDeposito} en el Depósito
    </Button>
  )

  const accionesDeLista = (
    <>
      {verDeposito}
      <Button as={Link} to={`${config.ruta}/${mantiene ? 'mantenimientos' : 'historial'}`} variante="contorno" forma="esquinas" icono="history">
        {mantiene ? 'Historial de mantenimiento' : 'Historial'}
      </Button>
      {nueva}
    </>
  )

  return (
    <Card>
      {/* El tóner está dentro de las impresoras: las dos pestañas van arriba. */}
      {esImpresora ? (
        <PestanasImpresoras activa="impresoras" cantidadImpresoras={deLaClase.length} cantidadToner={cantidadToner} acciones={accionesDeLista} />
      ) : esPc ? (
        <Pestanas
          etiqueta="Clasificación"
          valor={clasificacion}
          onCambiar={elegirPestana}
          acciones={accionesDeLista}
          opciones={PESTANAS_PC.map((o) => ({ ...o, cantidad: cantidadPestana(o.valor) }))}
        />
      ) : (
        <CardHeader icono={config.icono} titulo={titulo} contador={deLaClase.length} acciones={accionesDeLista} />
      )}

      {deLaClase.length === 0 ? (
        <Vacio
          icono={config.icono}
          titulo={enDeposito > 0 ? `No hay ${plural} de alta` : `Todavía no cargaste ${plural}`}
          accion={nueva}
        >
          {puedeEditar && <>Con «{configLista.nueva}» {configLista.articulo === 'la' ? 'la' : 'lo'} cargás paso a paso.</>}
        </Vacio>
      ) : (
        <>
          <div className="flex flex-wrap items-center gap-3 px-5 pb-4 md:flex-nowrap">
            <Buscador
              value={f.q}
              onChange={(e) => setFiltro('q', e.target.value)}
              placeholder={config.buscar ?? (esPc ? 'Buscar…' : 'Nombre, N.º o IP…')}
              aria-label={`Buscar en ${titulo}`}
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
            {conReparacion && (
              <Segmented
                etiqueta="Estado"
                valor={estado}
                onCambiar={(v) => setFiltro('estado', v)}
                className="max-w-full md:ml-auto md:shrink-0"
                opciones={[
                  { valor: 'alta', etiqueta: 'De alta', cantidad: deLaClase.length },
                  { valor: 'reparacion', etiqueta: 'En reparación', cantidad: enReparacion },
                ]}
              />
            )}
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
            <Tabla etiqueta={`Listado de ${plural}`}>
              <thead>
                <tr>
                  {!config.sinNombre && <Th>{configLista.columnaNombre ?? configLista.singular.charAt(0).toUpperCase() + configLista.singular.slice(1)}</Th>}
                  {columnas.map((c) => (
                    <Th key={c.etiqueta} className={cn(c.centro && 'w-px text-center')} title={c.corta ? c.etiqueta : undefined}>
                      {c.insignia === 'sistema' && estado === 'reparacion' ? 'Qué le pasa' : (c.corta ?? c.etiqueta)}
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
                  <Fila key={e.id} a={`${config.ruta}/${e.id}`}>
                    {!config.sinNombre && (
                    <Td className="w-[26%] max-w-0">
                      <Link
                        to={`${config.ruta}/${e.id}`}
                        className="block rounded-md hover:underline"
                        title={esServidor(e) ? `${e.nombre} · Servidor · N.º ${e.numero_inventario}` : e.nombre}
                      >
                        <Principal
                          titulo={e.nombre}
                          detalle={
                            esServidor(e) ? (
                              // La etiqueta va junto al N.º, para no cortar el nombre.
                              <span className="flex items-center gap-1.5">
                                <ServidorBadge />
                                <span className="truncate">
                                  {/* En pantallas angostas va solo el número, para que entre al lado de la etiqueta. */}
                                  <span className="max-2xl:sr-only">N.º </span>
                                  {e.numero_inventario}
                                </span>
                              </span>
                            ) : (
                              `N.º ${e.numero_inventario}`
                            )
                          }
                          truncar
                        />
                      </Link>
                      {estaEnReparacion(e) && !esImpresora && (
                        <Badge tono="aviso" className="mt-1" title={e.motivo_reparacion ? `${esImpresora ? 'Problema' : 'Qué le pasa'}: ${e.motivo_reparacion}` : undefined}>
                          En reparación
                        </Badge>
                      )}
                    </Td>
                    )}
                    {columnas.map((c) => (
                      <Td
                        key={c.etiqueta}
                        className={cn(
                          c.mono && 'font-mono text-[13px] whitespace-nowrap tabular-nums',
                          c.centro && 'w-px text-center tabular-nums',
                          c.truncar && 'w-[24%] max-w-0',
                          c.truncar && !c.detalle && 'truncate',
                        )}
                        title={c.truncar ? (c.titulo?.(e) ?? (c.detalle ? ubicacion(e) : c.valor(e))) : undefined}
                      >
                        {c.detalle ? (
                          // Dos renglones: el área y, debajo, el sector (cada uno con «…» si no entra).
                          <div className="min-w-0">
                            <div className="truncate">{c.valor(e)}</div>
                            {c.detalle(e) && <div className="mt-0.5 truncate text-xs text-muted">{c.detalle(e)}</div>}
                          </div>
                        ) : c.enlace ? (
                          <Link to={`${config.ruta}/${e.id}`} className="rounded-md font-semibold text-title hover:underline">
                            {c.valor(e)}
                          </Link>
                        ) : c.insignia !== 'sistema' ? (
                          c.valor(e)
                        ) : estaEnReparacion(e) && estado === 'reparacion' ? (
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
                        {esImpresora && estaEnReparacion(e) && estado !== 'reparacion' && (
                          <Badge tono="aviso" grande title="Está en el proveedor: no se le pueden registrar mantenimientos hasta que vuelva">
                            En reparación
                          </Badge>
                        )}
                        {puedeEditar && mantiene && !(esImpresora && estaEnReparacion(e)) && (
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
                        {puedeEditar && (
                          <MenuFila
                            etiqueta={`Más acciones de ${e.nombre}`}
                            items={[
                              esImpresora && impresoraDeAlta(e) && {
                                etiqueta: impresoraDeAlta(e).instalado ? 'Cambiar tóner' : 'Instalar tóner',
                                icono: 'print',
                                onClick: () => setACambiarToner(impresoraDeAlta(e)),
                              },
                              esTelefono && { etiqueta: 'Cambiar teléfono', icono: 'swap_horiz', onClick: () => setACambiarTelefono(e) },
                              esTelefono &&
                                administrador && { etiqueta: 'Corregir asignación', icono: 'edit_location_alt', onClick: () => setAAsignar(e) },
                              esTelefono && { etiqueta: 'Registrar intervención', icono: 'build', onClick: () => setAIntervenir(e) },
                              { etiqueta: 'Editar', icono: 'edit', a: `${config.ruta}/${e.id}/editar` },
                              conReparacion
                                ? estaEnReparacion(e)
                                  ? { etiqueta: 'Marcar como reparada', icono: 'build_circle', onClick: () => setAMarcarReparada(e) }
                                  : esPc
                                    ? { etiqueta: 'Enviar a reparación', icono: 'build_circle', onClick: () => setAReparar(e) }
                                    : null
                                : null,
                              { etiqueta: 'Dar de baja', icono: 'archive', onClick: () => setADarDeBaja(e) },
                            ]}
                          />
                        )}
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

      <ModalBaja
        abierto={Boolean(aDarDeBaja)}
        onCerrar={() => setADarDeBaja(null)}
        equipo={aDarDeBaja}
        onGuardado={() => {
          toast.exito(`«${aDarDeBaja.nombre}» pasó al Depósito.`)
          setADarDeBaja(null)
            }}
      />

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

      {esImpresora && (
        <ModalInstalarToner
          abierto={Boolean(aCambiarToner)}
          onCerrar={() => setACambiarToner(null)}
          impresoras={impresoras}
          toners={toners}
          impresora={aCambiarToner}
          onGuardado={(_, t) => {
            toast.exito(`Se instaló ${t.marca} ${t.modelo} en «${aCambiarToner.nombre}».`)
            setACambiarToner(null)
          }}
        />
      )}

      {mantiene && (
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
      )}

      {esTelefono && (
        <>
          <ModalCambiarTelefono
            abierto={Boolean(aCambiarTelefono)}
            onCerrar={() => setACambiarTelefono(null)}
            equipo={aCambiarTelefono}
            onGuardado={(equipo) => {
              toast.exito(`Se cambió el teléfono del interno ${equipo.interno}.`)
              setACambiarTelefono(null)
            }}
          />
          <ModalCambiarAsignacion
            abierto={Boolean(aAsignar)}
            onCerrar={() => setAAsignar(null)}
            equipo={aAsignar}
            onGuardado={(equipo) => {
              toast.exito(`Se corrigió la asignación de «${equipo.nombre}».`)
              setAAsignar(null)
            }}
          />
          <ModalIntervencion
            abierto={Boolean(aIntervenir)}
            onCerrar={() => setAIntervenir(null)}
            equipo={aIntervenir}
            onGuardado={(equipo) => {
              toast.exito(`Se registró la intervención de «${equipo.nombre}».`)
              setAIntervenir(null)
            }}
          />
        </>
      )}
    </Card>
  )
}
