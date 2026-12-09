import { useMemo, useState } from 'react'
import ModalBaja from '@/components/equipos/ModalBaja'
import ModalCambiarIp from '@/components/equipos/ModalCambiarIp'
import ModalCambiarUbicacion from '@/components/equipos/ModalCambiarUbicacion'
import Button from '@/components/ui/Button'
import { Buscador, Select } from '@/components/ui/Campos'
import { Card } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Icon from '@/components/ui/Icon'
import { MenuFila } from '@/components/ui/Menu'
import Paginacion from '@/components/ui/Paginacion'
import Pestanas from '@/components/ui/Pestanas'
import { Fila, Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { POR_PAGINA } from '@/config'
import { usePagina, useToast } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { CLASIFICACIONES_RED, tipoDeRed, ubicacion } from '@/lib/equipo'
import { Link, useNavigate } from '@/lib/navegacion'
import { configDe, TIPOS } from '@/lib/tipos'
import { cn, coincide, normalizar, sugerir, unicos } from '@/lib/utils'

const FILTROS = { q: '', area: '', sector: '', clasificacion: 'router' }

const ANCHO_FILTRO = 'min-w-48 flex-1 basis-48 md:w-40 md:min-w-0 md:flex-none md:shrink xl:shrink-0'

/** Dos renglones, cada uno con «…» si no entra. */
function DosLineas({ arriba, abajo }) {
  return (
    <div className="min-w-0">
      <div className="truncate">{arriba || '—'}</div>
      {abajo && <div className="mt-0.5 truncate text-xs text-muted">{abajo}</div>}
    </div>
  )
}

/** Tarjeta de resumen, debajo de la lista. Con `a`, se toca para ver esos equipos. */
function Resumen({ etiqueta, numero, ayuda, a }) {
  const contenido = (
    <>
      <p className="text-sm font-semibold text-title">{etiqueta}</p>
      <p className="mt-2 text-[28px] leading-none font-black text-title tabular-nums">{numero}</p>
      <p className="mt-1.5 text-xs text-muted">{ayuda}</p>
    </>
  )
  const clases = 'block rounded-2xl border border-line-soft bg-card p-5 shadow-[0_1px_3px_rgba(0,40,74,0.06)] dark:shadow-none'
  return a ? (
    <Link to={a} className={cn(clases, 'transition-colors hover:border-primary-bright')}>
      {contenido}
    </Link>
  ) : (
    <div className={clases}>{contenido}</div>
  )
}

/** Equipos de red: una pestaña por tipo (routers, switches y access points), su lista y sus cantidades. */
export default function ListadoRed({ equipos: datos, enDepositoPorClase = {} }) {
  const base = TIPOS.red
  usePagina({ titulo: base.plural, subtitulo: base.subtitulo })
  const toast = useToast()
  const navigate = useNavigate()
  const [f, setFiltro] = useFiltros(FILTROS)
  const [aDarDeBaja, setADarDeBaja] = useState(null)
  const [aMover, setAMover] = useState(null)
  const [aCambiarIp, setACambiarIp] = useState(null)

  const equipos = useMemo(() => datos ?? [], [datos])
  const clasificacion = CLASIFICACIONES_RED.some((c) => c.valor === f.clasificacion) ? f.clasificacion : 'router'
  const config = configDe('red', { clasificacion })
  const deLaClase = useMemo(() => equipos.filter((e) => e.clasificacion === clasificacion), [equipos, clasificacion])
  const enDeposito = Number(enDepositoPorClase[clasificacion] ?? 0)

  const areas = useMemo(() => unicos(deLaClase.map((e) => e.area)), [deLaClase])
  const sectores = useMemo(
    () => (f.area ? unicos(deLaClase.filter((e) => normalizar(e.area) === normalizar(f.area)).map((e) => e.sector)) : []),
    [deLaClase, f.area],
  )
  const sector = f.area ? f.sector : ''

  const filtrados = useMemo(
    () =>
      deLaClase.filter(
        (e) =>
          coincide(f.q, e.nombre, e.numero_inventario, e.ip, e.marca, e.modelo) &&
          (!f.area || normalizar(e.area) === normalizar(f.area)) &&
          (!sector || normalizar(e.sector) === normalizar(sector)),
      ),
    [deLaClase, f.q, f.area, sector],
  )

  // Se sugieren los de cualquier tipo: al elegir uno se abre su ficha.
  const sugerencias = useMemo(
    () =>
      sugerir(
        equipos,
        f.q,
        (e) => [e.nombre, e.numero_inventario, e.ip, e.marca, e.modelo],
        (e) => ({
          id: e.id,
          titulo: e.nombre,
          detalle: [tipoDeRed(e), `N.º ${e.numero_inventario}`, ubicacion(e)].filter(Boolean).join(' · '),
          icono: configDe('red', e).icono,
        }),
      ),
    [equipos, f.q],
  )

  const { items, pagina, total } = paginar(filtrados, f.pagina, POR_PAGINA)
  const hayFiltros = Boolean(f.q || f.area || sector)
  const limpiar = () => {
    setFiltro('q', '')
    setFiltro('area', '')
    setFiltro('sector', '')
  }

  // El área y el sector son los de cada pestaña y de cada área: al cambiar, lo elegido deja de servir.
  const elegirPestana = (valor) => {
    setFiltro('area', '')
    setFiltro('sector', '')
    setFiltro('clasificacion', valor)
  }
  const elegirArea = (area) => {
    setFiltro('area', area)
    setFiltro('sector', '')
  }

  const nuevo = (
    <Button as={Link} to={`${base.ruta}/nuevo?clasificacion=${clasificacion}`} icono="add" forma="esquinas">
      {config.nueva}
    </Button>
  )

  return (
    <div className="flex flex-col gap-5">
      <Card>
        <Pestanas
          etiqueta="Tipo de equipo"
          valor={clasificacion}
          onCambiar={elegirPestana}
          acciones={nuevo}
          opciones={CLASIFICACIONES_RED.map(({ valor }) => ({
            valor,
            etiqueta: configDe('red', { clasificacion: valor }).plural,
            icono: configDe('red', { clasificacion: valor }).icono,
            cantidad: equipos.filter((e) => e.clasificacion === valor).length,
          }))}
        />

        {deLaClase.length === 0 ? (
          <Vacio icono={config.icono} titulo={`No hay ${config.plural.toLowerCase()} de alta`} accion={nuevo}>
            Con «{config.nueva}» lo cargás paso a paso.
          </Vacio>
        ) : (
          <>
            <div className="flex flex-wrap items-center gap-3 px-5 pb-4 md:flex-nowrap">
              <Buscador
                value={f.q}
                onChange={(e) => setFiltro('q', e.target.value)}
                placeholder="Nombre, N.º o IP…"
                aria-label={`Buscar en ${base.plural}`}
                sugerencias={sugerencias}
                onElegir={(s) => navigate(`${base.ruta}/${s.id}`)}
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
              <Tabla etiqueta={`Listado de ${config.plural.toLowerCase()}`}>
                <thead>
                  <tr>
                    <Th>Equipo</Th>
                    <Th>Marca / modelo</Th>
                    <Th>IP</Th>
                    <Th>Área / sector</Th>
                    {/* El switch no tiene ubicación física: en su lugar van las bocas. */}
                    <Th>{config.ubicacionFisica ? 'Ubicación física' : 'Bocas'}</Th>
                    <Th>
                      <span className="sr-only">Acciones</span>
                    </Th>
                  </tr>
                </thead>
                <tbody>
                  {items.map((e) => (
                    <Fila key={e.id}>
                      <Td className="w-[30%]">
                        <Link to={`${base.ruta}/${e.id}`} className="flex items-center gap-3 rounded-md hover:underline" title={e.nombre}>
                          {/* En pantallas angostas se saca el ícono, para darle lugar al nombre. */}
                          <span className="grid size-9 shrink-0 place-items-center rounded-lg bg-soft text-primary max-xl:hidden dark:text-primary-bright">
                            <Icon name={config.icono} size={20} />
                          </span>
                          <Principal titulo={e.nombre} detalle={<span className="whitespace-nowrap">N.º {e.numero_inventario}</span>} />
                        </Link>
                      </Td>
                      <Td className="w-[15%] max-w-0" title={`${e.marca} ${e.modelo}`}>
                        <DosLineas arriba={e.marca} abajo={e.modelo} />
                      </Td>
                      <Td className="font-mono text-[13px] whitespace-nowrap tabular-nums">{e.ip || '—'}</Td>
                      <Td className="w-[18%] max-w-0" title={ubicacion(e)}>
                        <DosLineas arriba={e.area} abajo={e.sector} />
                      </Td>
                      {config.ubicacionFisica ? (
                        <Td className="w-[20%] max-w-0 text-[13px]" title={e.ubicacion_fisica}>
                          <div className="line-clamp-2 break-words">{e.ubicacion_fisica || '—'}</div>
                        </Td>
                      ) : (
                        <Td className="tabular-nums">{e.puertos || '—'}</Td>
                      )}
                      <Td>
                        <div className="flex items-center justify-end 2xl:gap-2">
                          <Button
                            as={Link}
                            to={`${base.ruta}/${e.id}`}
                            variante="fantasma"
                            forma="esquinas"
                            tamano="sm"
                            icono="visibility"
                            aria-label={`Ver ${e.nombre}`}
                            title={`Ver ${e.nombre}`}
                          />
                          <Button
                            as={Link}
                            to={`${base.ruta}/${e.id}/editar`}
                            variante="fantasma"
                            forma="esquinas"
                            tamano="sm"
                            icono="edit"
                            aria-label={`Editar ${e.nombre}`}
                            title={`Editar ${e.nombre}`}
                          />
                          <MenuFila
                            etiqueta={`Más acciones de ${e.nombre}`}
                            items={[
                              { etiqueta: 'Ver historial', icono: 'history', a: `${base.ruta}/${e.id}#historial` },
                              { etiqueta: 'Editar ubicación', icono: 'edit_location_alt', onClick: () => setAMover(e) },
                              { etiqueta: 'Cambiar IP', icono: 'lan', onClick: () => setACambiarIp(e) },
                              'separador',
                              { etiqueta: 'Dar de baja', icono: 'archive', onClick: () => setADarDeBaja(e) },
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
      </Card>

      <div className="grid gap-4 sm:grid-cols-3">
        <Resumen etiqueta={config.plural} numero={deLaClase.length + enDeposito} ayuda="total registrados" />
        <Resumen etiqueta="De alta" numero={deLaClase.length} ayuda="en el inventario" />
        <Resumen
          etiqueta="En el Depósito"
          numero={enDeposito}
          ayuda={enDeposito > 0 ? 'tocá para verlos' : 'ninguno'}
          a={enDeposito > 0 ? '/deposito?tipo=red' : undefined}
        />
      </div>

      <ModalCambiarUbicacion
        abierto={Boolean(aMover)}
        onCerrar={() => setAMover(null)}
        equipo={aMover}
        onGuardado={() => {
          toast.exito(`Se cambió la ubicación de «${aMover.nombre}».`)
          setAMover(null)
        }}
      />

      <ModalCambiarIp
        abierto={Boolean(aCambiarIp)}
        onCerrar={() => setACambiarIp(null)}
        equipo={aCambiarIp}
        onGuardado={() => {
          toast.exito(`Se cambió la IP de «${aCambiarIp.nombre}».`)
          setACambiarIp(null)
        }}
      />

      <ModalBaja
        abierto={Boolean(aDarDeBaja)}
        onCerrar={() => setADarDeBaja(null)}
        equipo={aDarDeBaja}
        onGuardado={() => {
          toast.exito(`«${aDarDeBaja.nombre}» pasó al Depósito.`)
          setADarDeBaja(null)
        }}
      />
    </div>
  )
}
