import { useMemo, useState } from 'react'
import ModalInstalarToner from '@/components/toner/ModalInstalarToner'
import TablaUtilizacion from '@/components/toner/TablaUtilizacion'
import Button from '@/components/ui/Button'
import { Buscador, Input, Select } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Paginacion from '@/components/ui/Paginacion'
import { POR_PAGINA } from '@/config'
import { usePagina, usePermisos, useToast } from '@/hooks/contexto'
import { paginar, useFiltros } from '@/hooks/useFiltros'
import { fechaMedia, hoyISO } from '@/lib/fechas'
import { coincide } from '@/lib/utils'

const FILTROS = { q: '', toner: '', estado: 'todos', desde: '', hasta: '' }

const ESTADOS = [
  { valor: 'todos', etiqueta: 'Todos' },
  { valor: 'en_uso', etiqueta: 'En uso' },
  { valor: 'reemplazados', etiqueta: 'Reemplazados' },
]

/** Todo lo que se instaló en las impresoras, el más reciente primero (/toner/historial). */
export default function Historial({ utilizaciones, toners, impresoras }) {
  usePagina({
    titulo: 'Historial de tóner',
    subtitulo: 'Qué tóner se instaló en cada impresora, con qué contador y cuánto rindió',
    volver: '/toner',
  })
  const toast = useToast()
  // El visor solo consulta: sin «Cambiar tóner».
  const { puedeEditar } = usePermisos()
  const [f, setFiltro] = useFiltros(FILTROS)
  const [instalando, setInstalando] = useState(false)

  const rangoInvalido = Boolean(f.desde && f.hasta && f.desde > f.hasta)
  const hayFiltros = Boolean(f.q || f.toner || f.desde || f.hasta || f.estado !== 'todos')
  // La fecha que se filtra es la de la instalación.
  const filtrados = useMemo(
    () =>
      rangoInvalido
        ? []
        : utilizaciones.filter(
            (u) =>
              coincide(f.q, u.impresora, u.toner) &&
              (!f.toner || String(u.toner_id) === f.toner) &&
              (f.estado === 'todos' || (f.estado === 'en_uso') === u.en_uso) &&
              (!f.desde || u.fecha_instalacion >= f.desde) &&
              (!f.hasta || u.fecha_instalacion <= f.hasta),
          ),
    [utilizaciones, f.q, f.toner, f.estado, f.desde, f.hasta, rangoInvalido],
  )
  const { items, pagina, total } = paginar(filtrados, f.pagina, POR_PAGINA)

  const limpiar = () => {
    for (const nombre of Object.keys(FILTROS)) setFiltro(nombre, '')
  }
  const fecha = (nombre, etiqueta, limites) => (
    <label className="flex items-center gap-2 text-sm font-semibold text-title">
      {etiqueta}
      <Input
        type="date"
        value={f[nombre]}
        {...limites}
        onChange={(e) => setFiltro(nombre, e.target.value)}
        invalido={rangoInvalido}
        aria-invalid={rangoInvalido || undefined}
        className="h-10 w-auto py-0 font-normal"
      />
    </label>
  )

  return (
    <Card>
      <CardHeader
        icono="history"
        titulo="Historial"
        contador={utilizaciones.length}
        acciones={
          puedeEditar && (
            <Button icono="print" forma="esquinas" onClick={() => setInstalando(true)} disabled={toners.length === 0 || impresoras.length === 0}>
              Cambiar tóner
            </Button>
          )
        }
      />

      {utilizaciones.length === 0 ? (
        <Vacio icono="history" titulo="Todavía no se instaló ningún tóner">
          {puedeEditar && 'Con «Cambiar tóner» queda registrado en qué impresora se usa y con qué contador.'}
        </Vacio>
      ) : (
        <>
          <div className="flex flex-wrap items-center gap-3 px-5 pb-4">
            <Buscador
              value={f.q}
              onChange={(e) => setFiltro('q', e.target.value)}
              placeholder="Impresora o modelo…"
              aria-label="Buscar en el historial de tóner"
              className="min-w-44 flex-1 basis-52 lg:max-w-xs"
            />
            <Select
              compacto
              aria-label="Modelo de tóner"
              value={f.toner}
              onChange={(e) => setFiltro('toner', e.target.value)}
              className="w-56 max-w-full font-normal"
              opciones={[
                { valor: '', etiqueta: 'Todos los modelos' },
                ...toners.map((t) => ({ valor: String(t.id), etiqueta: `${t.marca} ${t.modelo}` })),
              ]}
            />
            <Select
              compacto
              aria-label="Estado de la instalación"
              value={f.estado}
              onChange={(e) => setFiltro('estado', e.target.value)}
              className="w-44 max-w-full font-normal"
              opciones={ESTADOS.map((o) => ({ valor: o.valor, etiqueta: o.etiqueta }))}
            />
            <div role="group" aria-label="Fecha de instalación" className="flex flex-wrap items-center gap-x-3 gap-y-2">
              {fecha('desde', 'Desde', { max: f.hasta || hoyISO() })}
              {fecha('hasta', 'Hasta', { min: f.desde || undefined, max: hoyISO() })}
            </div>
          </div>

          {filtrados.length === 0 ? (
            <Vacio
              icono={rangoInvalido ? 'event_busy' : 'search_off'}
              titulo={rangoInvalido ? 'Las fechas están al revés' : 'Ningún registro coincide'}
              accion={
                hayFiltros && (
                  <Button variante="contorno" forma="esquinas" icono="filter_alt_off" onClick={limpiar}>
                    Limpiar filtros
                  </Button>
                )
              }
            >
              {rangoInvalido
                ? `«Hasta» (${fechaMedia(f.hasta)}) es anterior a «Desde» (${fechaMedia(f.desde)}). Corregí una de las dos.`
                : 'Probá con otra búsqueda o cambiá el filtro.'}
            </Vacio>
          ) : (
            <TablaUtilizacion items={items} conToner conImpresora filaAImpresora etiqueta="Historial de tóner" />
          )}

          <Paginacion pagina={pagina} total={total} porPagina={POR_PAGINA} onCambiar={(p) => setFiltro('pagina', p)} />
        </>
      )}

      <ModalInstalarToner
        abierto={instalando}
        onCerrar={() => setInstalando(false)}
        impresoras={impresoras}
        toners={toners}
        onGuardado={(impresora, t) => {
          toast.exito(`Se instaló ${t.marca} ${t.modelo} en «${impresora.nombre}».`)
          setInstalando(false)
        }}
      />
    </Card>
  )
}
