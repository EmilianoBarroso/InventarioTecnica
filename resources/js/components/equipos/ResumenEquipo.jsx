import Badge, { SistemaBadge } from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Card, CardHeader, Datos } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Icon from '@/components/ui/Icon'
import { Principal, Tabla, Td, Th } from '@/components/ui/Tabla'
import { esServidor, CAMPOS_COMPONENTE, iconoComponente, indicesPrincipales } from '@/lib/equipo'
import { configDe, delEquipo } from '@/lib/tipos'
import { cn } from '@/lib/utils'
import ResumenRed from './ResumenRed'

export function BotonEditar({ onClick, que }) {
  return (
    <Button variante="fantasma" forma="esquinas" tamano="sm" icono="edit" onClick={onClick} aria-label={`Editar ${que}`}>
      Editar
    </Button>
  )
}

function DatoUbicacion({ etiqueta, icono, valor, nuevo }) {
  return (
    <div className="flex flex-col items-start gap-1.5">
      <dt className="text-[11px] font-black tracking-[0.06em] text-muted uppercase">{etiqueta}</dt>
      <dd className="flex max-w-full items-center gap-2 text-sm font-semibold wrap-anywhere text-title">
        <Icon name={icono} size={20} className="text-muted" />
        {valor || '—'}
      </dd>
      {nuevo && (
        <dd>
          <Badge tono="info">{nuevo}</Badge>
        </dd>
      )}
    </div>
  )
}

function valorDe(campo, equipo, toner) {
  switch (campo.campo) {
    case 'clasificacion':
      return <Badge tono={esServidor(equipo) ? 'info' : 'neutro'}>{esServidor(equipo) ? 'Servidor' : 'PC'}</Badge>
    case 'sistema_operativo':
      return equipo.sistema_operativo && <SistemaBadge sistema={equipo.sistema_operativo} />
    case 'ip':
      return equipo.ip && <span className="font-mono tabular-nums">{equipo.ip}</span>
    case 'toner_id':
      return toner && `${toner.marca} ${toner.modelo} · stock ${toner.cantidad}`
    default:
      return equipo[campo.campo]
  }
}

/**
 * Resumen de un equipo de cualquier tipo: datos, ubicación y (en las PC) componentes. Los equipos de red tienen sus
 * propias tarjetas (`ResumenRed`).
 * Se usa en el último paso del alta (con `onEditar` para volver a cada paso) y en la ficha.
 */
export default function ResumenEquipo(props) {
  return props.tipo === 'red' ? <ResumenRed {...props} /> : <Resumen {...props} />
}

function Resumen({ tipo, equipo, onEditar, toners = [], lateral }) {
  const config = configDe(tipo, equipo)
  // Los principales (procesador…) primero, como en el formulario; después los otros en el orden en que se cargaron.
  const todos = equipo.componentes ?? []
  const principales = indicesPrincipales(todos)
  const componentes = [...principales, ...todos.map((_, i) => i).filter((i) => !principales.includes(i))].map((i) => todos[i])
  const toner = equipo.toner ?? toners.find((t) => String(t.id) === String(equipo.toner_id)) ?? null
  const dato = (c) => ({ etiqueta: c.etiqueta, valor: valorDe(c, equipo, toner), ancho: c.ancho })
  // Con `grupos` (teléfonos), algunos datos van junto al área y el sector, en la tarjeta «Asignación».
  const { grupos } = config
  const delGrupo = (nombres) => nombres.map((n) => dato(config.campos.find((c) => c.campo === n)))
  const items = grupos ? delGrupo(grupos.datos) : config.campos.filter((c) => !c.visible || c.visible(equipo)).map(dato)

  return (
    <div className="flex flex-col gap-5">
      <div
        className={cn('grid gap-5', lateral ? 'lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1fr)]' : 'lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]')}
      >
        <Card>
          <CardHeader
            icono={config.icono}
            titulo={config.pasoDatos.titulo}
            nivel={3}
            acciones={onEditar && <BotonEditar onClick={() => onEditar(0)} que="los datos" />}
          />
          <div className="px-5 pb-5">
            <Datos items={items} />
          </div>
        </Card>

        <Card>
          <CardHeader
            icono="location_on"
            titulo={grupos ? 'Asignación' : 'Ubicación'}
            nivel={3}
            acciones={onEditar && <BotonEditar onClick={() => onEditar(0)} que={grupos ? 'la asignación' : 'la ubicación'} />}
          />
          <dl className="flex flex-col gap-4 px-5 pb-5">
            {grupos &&
              delGrupo(grupos.asignacion).map((d) => <DatoUbicacion key={d.etiqueta} etiqueta={d.etiqueta} icono={config.icono} valor={d.valor} />)}
            <DatoUbicacion
              etiqueta={grupos ? 'Área asignada' : 'Área'}
              icono="apartment"
              valor={equipo.area}
              nuevo={equipo.area_nueva && 'Área nueva: se crea al guardar'}
            />
            <DatoUbicacion
              etiqueta="Sector"
              icono="meeting_room"
              valor={equipo.sector}
              nuevo={equipo.sector_nuevo && 'Sector nuevo: se crea al guardar'}
            />
            {esServidor(equipo) && <DatoUbicacion etiqueta="Ubicación física" icono="pin_drop" valor={equipo.ubicacion_fisica} />}
          </dl>
        </Card>
        {lateral}
      </div>

      {config.conComponentes && (
        <Card>
          <CardHeader
            icono="memory"
            titulo={esServidor(equipo) ? 'Componentes del servidor' : 'Componentes'}
            contador={componentes.length}
            nivel={3}
            acciones={onEditar && <BotonEditar onClick={() => onEditar(1)} que="los componentes" />}
          />
          {componentes.length === 0 ? (
            <Vacio icono="memory" titulo="No se cargaron componentes" className="pt-2" />
          ) : (
            <Tabla etiqueta={`Componentes ${delEquipo(config)}`}>
              <thead>
                <tr>
                  <Th className="w-[24%]">Componente</Th>
                  {CAMPOS_COMPONENTE.map(({ campo, etiqueta, ancho }) => (
                    <Th key={campo} className={ancho}>
                      {etiqueta}
                    </Th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {componentes.map((c, i) => (
                  <tr key={c.id ?? c.clave ?? i} className="border-t border-line-soft">
                    <Td>
                      <div className="flex items-center gap-2.5">
                        <span className="grid size-8 shrink-0 place-items-center rounded-lg bg-soft text-primary dark:text-primary-bright">
                          <Icon name={iconoComponente(c.tipo)} size={18} />
                        </span>
                        <Principal titulo={c.tipo} />
                      </div>
                    </Td>
                    {CAMPOS_COMPONENTE.map(({ campo }) => (
                      <Td key={campo}>{c[campo] || <span className="text-muted">—</span>}</Td>
                    ))}
                  </tr>
                ))}
              </tbody>
            </Tabla>
          )}
        </Card>
      )}
    </div>
  )
}
