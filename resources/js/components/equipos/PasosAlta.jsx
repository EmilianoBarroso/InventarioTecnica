import { useMemo, useState } from 'react'
import { useAuth } from '@/hooks/contexto'
import Alert from '@/components/ui/Alert'
import Badge from '@/components/ui/Badge'
import Button from '@/components/ui/Button'
import { Field, Input, Select } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import Icon from '@/components/ui/Icon'
import Segmented from '@/components/ui/Segmented'
import {
  COMPONENTES_SUGERIDOS,
  camposObligatorios,
  iconoComponente,
  indicesPrincipales,
  nombresUsados,
  sugerido,
  valoresUsados,
} from '@/lib/equipo'
import { configDe } from '@/lib/tipos'
import { cn, normalizar } from '@/lib/utils'
import AvisoCoincidencias from './AvisoCoincidencias'
import CampoUbicacion from './CampoUbicacion'
import CampoUbicacionFisica from './CampoUbicacionFisica'
import ModalEliminarUbicacion from './ModalEliminarUbicacion'

// Los pasos de carga del alta. El último (resumen) es <ResumenEquipo />.

/** Opciones a la vista («Sí · No»), sin ninguna elegida hasta que se toque una. */
function CampoOpciones({ campo: c, form }) {
  return (
    <div id={c.campo} tabIndex={-1} className="self-start">
      <Segmented etiqueta={c.etiqueta} valor={form.valores[c.campo]} onCambiar={(v) => form.cambiar(c.campo, v)} opciones={c.opciones} />
    </div>
  )
}

/** PC o servidor (o el tipo de equipo de red): se elige en el alta; en la edición ya no se puede cambiar. */
function CampoClasificacion({ campo: c, form, edicion }) {
  if (edicion) {
    return (
      <div id={c.campo} className="flex h-10 items-center">
        <Badge tono="info">
          <Icon name="lock" size={16} />
          {c.opciones.find((o) => o.valor === form.valores[c.campo])?.etiqueta}
        </Badge>
      </div>
    )
  }
  return <CampoOpciones campo={c} form={form} />
}

const AYUDA_CLASIFICACION_FIJA =
  'No se puede cambiar. Si quedó mal, hay que darlo de baja, que el administrador lo elimine y volver a cargarlo.'

/** Un dato que en la edición se ve pero no se cambia (la IP y la ubicación de un equipo de red). */
function CampoFijo({ id, etiqueta, valor, ayuda, mono, className }) {
  return (
    <Field id={id} etiqueta={etiqueta} ayuda={ayuda} className={className}>
      <Input id={id} value={valor || '—'} readOnly aria-describedby={ayuda ? `${id}-ayuda` : undefined} className={cn('opacity-70', mono && 'font-mono')} />
    </Field>
  )
}

function CampoDinamico({ campo: c, form, toners, edicion, lista = c.lista }) {
  if (c.tipo === 'clasificacion') return <CampoClasificacion campo={c} form={form} edicion={edicion} />
  if (c.tipo === 'opciones') return <CampoOpciones campo={c} form={form} />

  const props = form.campo(c.campo, { ayuda: Boolean(c.ayuda) })
  const comun = { ...props, 'aria-required': c.requerido || undefined }

  if (c.tipo === 'select') {
    return <Select {...comun} placeholder={c.placeholder ?? 'Elegí una opción…'} opciones={c.opciones} />
  }
  if (c.tipo === 'toner') {
    return (
      <Select
        {...comun}
        placeholder="Sin tóner / no usa"
        opciones={toners.map((t) => ({ valor: String(t.id), etiqueta: `${t.marca} ${t.modelo}` }))}
      />
    )
  }
  const listaId = lista?.length ? `lista-${c.campo}` : undefined
  return (
    <>
      <Input
        {...comun}
        list={listaId}
        placeholder={c.placeholder}
        maxLength={c.maxLength}
        inputMode={c.inputMode}
        className={cn(c.mono && 'font-mono')}
        autoComplete="off"
        spellCheck={c.mono ? false : undefined}
      />
      {listaId && (
        <datalist id={listaId}>
          {lista.map((v) => (
            <option key={v} value={v} />
          ))}
        </datalist>
      )}
    </>
  )
}

/**
 * Paso 1: datos propios de cada tipo de equipo (se arman desde lib/tipos.js).
 * `equipos`: los ya cargados de este tipo; con ellos el «Nombre» ofrece sugerencias mientras se escribe.
 */
export function PasoDatos({ tipo, form, toners, equipos = [], coincidencias = [], onMantenimiento, edicion = false }) {
  const { errores, valores } = form
  const config = configDe(tipo, valores)
  const visibles = config.campos.filter((c) => !c.visible || c.visible(valores))
  const nombres = useMemo(() => nombresUsados(equipos), [equipos])

  return (
    <Card>
      <CardHeader icono={config.icono} titulo={config.pasoDatos.titulo} />
      <div className="grid gap-5 px-5 pb-6 sm:grid-cols-2">
        {visibles.map((c) =>
          edicion && config.fijosAlEditar?.[c.campo] ? (
            <CampoFijo key={c.campo} id={c.campo} etiqueta={c.etiqueta} valor={valores[c.campo]} ayuda={config.fijosAlEditar[c.campo]} mono={c.mono} />
          ) : (
            <Field
              key={c.campo}
              id={c.campo}
              etiqueta={c.etiqueta}
              requerido={c.requerido && !(edicion && c.tipo === 'clasificacion')}
              error={errores[c.campo]}
              ayuda={edicion && c.tipo === 'clasificacion' ? AYUDA_CLASIFICACION_FIJA : c.ayuda}
              className={c.ancho ? 'sm:col-span-2' : undefined}
            >
              <CampoDinamico campo={c} form={form} toners={toners} edicion={edicion} lista={c.campo === 'nombre' ? nombres : c.lista} />
            </Field>
          ),
        )}

        <AvisoCoincidencias
          tipo={tipo}
          coincidencias={coincidencias}
          onMantenimiento={onMantenimiento}
          className="sm:col-span-2"
        />
      </div>
    </Card>
  )
}

/**
 * Paso 1 (debajo de los datos): dónde está el equipo. Primero el área y después el sector, que se elige entre
 * los de esa área. Mientras no hay área, el sector está deshabilitado.
 * `ubicaciones`: [{ id, nombre, equipos, sectores: [{ id, nombre, equipos }] }] (las guardadas).
 * En servidores, routers y access points se suma «Ubicación física».
 * Agregar un área o un sector es solo del administrador (el usuario común elige de la lista; ver `CampoUbicacion`).
 * «Eliminar» quita sin preguntar lo que todavía no se guardó; lo guardado pasa por `ModalEliminarUbicacion` y es solo
 * del administrador (para el usuario común, el botón no aparece).
 * Al editar un equipo de red la ubicación se ve pero no se cambia.
 */
export function PasoUbicacion({ tipo, form, ubicaciones, onElegirArea, onElegirSector, edicion = false }) {
  const { errores, valores } = form
  const { ubicacionFisica, fijosAlEditar } = configDe(tipo, valores)
  const [aEliminar, setAEliminar] = useState(null)
  const administrador = useAuth()?.usuario?.administrador
  const area = valores.area
  const areaPendiente = valores.area_nueva && area ? area : null
  const sectorPendiente = valores.sector_nuevo && valores.sector ? valores.sector : null
  const areas = ubicaciones.map((u) => u.nombre)
  const guardada = valores.area_nueva ? null : ubicaciones.find((u) => u.nombre === area)
  // Un área nueva todavía no tiene sectores.
  const sectoresDelArea = guardada?.sectores.map((s) => s.nombre) ?? []
  const sinSectores = area && sectoresDelArea.length === 0 && !sectorPendiente

  const eliminarArea = () => {
    if (areaPendiente || !guardada) return onElegirArea('', false)
    setAEliminar({
      que: 'area',
      id: guardada.id,
      nombre: guardada.nombre,
      equipos: guardada.equipos,
      sectores: guardada.sectores.map((s) => s.nombre),
    })
  }
  const eliminarSector = () => {
    const sector = guardada?.sectores.find((s) => s.nombre === valores.sector)
    if (sectorPendiente || !sector) return onElegirSector('', false)
    setAEliminar({ que: 'sector', id: sector.id, nombre: sector.nombre, equipos: sector.equipos, area })
  }
  // Lo eliminado deja de estar elegido (al vaciar el área, también se vacía el sector). Si sus equipos pasaron
  // a otro lugar, el formulario queda con ese destino (si se está editando uno de esos equipos, ya está ahí).
  const eliminado = (item, destino) => {
    setAEliminar(null)
    if (destino) {
      onElegirArea(destino.area, false)
      onElegirSector(destino.sector, false)
    } else if (item.que === 'area') onElegirArea('', false)
    else onElegirSector('', false)
  }

  if (edicion && fijosAlEditar?.ubicacion) {
    return (
      <Card>
        <CardHeader icono="location_on" titulo="Ubicación" />
        <div className="grid gap-5 px-5 pb-6 sm:grid-cols-2">
          <CampoFijo id="area" etiqueta="Área" valor={valores.area} />
          <CampoFijo id="sector" etiqueta="Sector" valor={valores.sector} />
          {ubicacionFisica && (
            <CampoFijo id="ubicacion_fisica" etiqueta="Ubicación física" valor={valores.ubicacion_fisica} className="sm:col-span-2" />
          )}
          <p className="text-[13px] text-muted sm:col-span-2">{fijosAlEditar.ubicacion}</p>
        </div>
      </Card>
    )
  }

  return (
    <Card>
      <CardHeader icono="location_on" titulo="Ubicación" />
      <div className="grid gap-5 px-5 pb-6 sm:grid-cols-2">
        <CampoUbicacion
          que="area"
          etiqueta="Área"
          valor={area}
          pendiente={areaPendiente}
          existentes={areas}
          error={errores.area}
          ayuda="Elegila de la lista."
          placeholder="Elegí un área…"
          onElegir={onElegirArea}
          onEliminar={areaPendiente || administrador ? eliminarArea : undefined}
        />
        <CampoUbicacion
          que="sector"
          etiqueta="Sector"
          valor={valores.sector}
          pendiente={sectorPendiente}
          existentes={sectoresDelArea}
          error={errores.sector}
          ayuda={area ? `Los sectores de «${area}».` : 'Cada área tiene sus sectores: elegí primero el área.'}
          placeholder={area ? 'Elegí un sector…' : 'Elegí primero el área'}
          deshabilitado={!area}
          area={area}
          onElegir={onElegirSector}
          onEliminar={sectorPendiente || administrador ? eliminarSector : undefined}
        />
        {ubicacionFisica && (
          <CampoUbicacionFisica
            ejemplo={ubicacionFisica.ejemplo}
            valor={valores.ubicacion_fisica}
            error={errores.ubicacion_fisica}
            onCambiar={(v) => form.cambiar('ubicacion_fisica', v)}
            className="sm:col-span-2"
          />
        )}

        {areas.length === 0 && !areaPendiente && (
          <Alert tono="info" className="sm:col-span-2">
            {administrador
              ? 'Todavía no hay áreas cargadas. Agregá la primera con «Agregar un área nueva».'
              : 'Todavía no hay áreas cargadas. Pedile al administrador que agregue la primera.'}
          </Alert>
        )}
        {sinSectores && (
          <Alert tono="info" className="sm:col-span-2">
            «{area}» todavía no tiene sectores.{' '}
            {administrador ? 'Agregá el primero con «Agregar un sector nuevo».' : 'Pedile al administrador que agregue el primero.'}
          </Alert>
        )}
        {areaPendiente && (
          <Alert tono="info" className="sm:col-span-2">
            El área <strong className="font-semibold">«{areaPendiente}»</strong> se crea cuando guardes el equipo.
          </Alert>
        )}
        {sectorPendiente && (
          <Alert tono="info" className="sm:col-span-2">
            El sector <strong className="font-semibold">«{sectorPendiente}»</strong> se crea en «{area}» cuando guardes
            el equipo.
          </Alert>
        )}
      </div>

      <ModalEliminarUbicacion
        item={aEliminar}
        ubicaciones={ubicaciones}
        onCerrar={() => setAEliminar(null)}
        onEliminado={eliminado}
      />
    </Card>
  )
}

/** Lista desplegable del navegador (como la del «Nombre de red») con lo que ya se cargó en otras PC. */
export function Sugerencias({ id, valores }) {
  return (
    <datalist id={id}>
      {valores.map((v) => (
        <option key={v} value={v} />
      ))}
    </datalist>
  )
}

/** Lo ya cargado en otras PC (lo más usado primero) y después las sugerencias fijas que falten («DDR4», «8 GB»). */
export function conSugerencias(usados, fijas = []) {
  const vistos = new Set(usados.map(normalizar))
  return [...usados, ...fijas.filter((s) => !vistos.has(normalizar(s)))]
}

/** Un componente de la lista. `fijo`: es un principal (procesador, RAM o disco) y no se puede quitar. */
function ItemComponente({ componente: c, indice, errores, pcs, fijo = false, onCambiar, onQuitar }) {
  const id = (campo) => `componentes.${indice}.${campo}`
  const usados = (campo) => valoresUsados(pcs, campo, { tipo: c.tipo, marca: c.marca })
  const errorTipo = errores[id('tipo')]
  const ejemplos = sugerido(c.tipo)
  const obligatorios = camposObligatorios(c.tipo)
  // Los sugeridos (procesador, RAM, disco) traen sus propios campos. El resto: primero la marca, después el
  // componente en sí y por último el modelo.
  const campos = ejemplos?.campos ?? [
    { campo: 'marca', etiqueta: 'Marca' },
    ...(c.libre ? [] : [{ campo: 'nombre', etiqueta: c.tipo }]),
    { campo: 'modelo', etiqueta: 'Modelo' },
  ]

  return (
    <li className="rounded-xl border border-line-soft p-4">
      <div className="flex items-center gap-3">
        <span className="grid size-9 shrink-0 place-items-center rounded-lg bg-soft text-primary dark:text-primary-bright">
          <Icon name={c.libre ? 'extension' : iconoComponente(c.tipo)} size={20} />
        </span>
        {c.libre || ejemplos?.campos ? (
          <h3 className="min-w-0 flex-1 truncate text-sm font-semibold text-title">{c.tipo.trim() || 'Otro componente'}</h3>
        ) : (
          // El nombre ya está en el primer campo; el título queda solo para lectores de pantalla.
          <h3 className="sr-only">{c.tipo}</h3>
        )}
        {fijo ? (
          <span className="ml-auto text-xs font-semibold text-muted">Obligatorio</span>
        ) : (
          <Button
            variante="fantasmaPeligro"
            forma="esquinas"
            tamano="sm"
            icono="delete"
            onClick={() => onQuitar(c.clave)}
            aria-label={`Quitar ${c.tipo || 'componente'}`}
            className="ml-auto"
          >
            <span className="hidden sm:inline">Quitar</span>
          </Button>
        )}
      </div>

      <div className={cn('mt-4 grid gap-4 sm:grid-cols-2', !c.libre && campos.length === 3 && 'lg:grid-cols-3')}>
        {c.libre && (
          <Field id={id('tipo')} etiqueta="Componente" requerido error={errorTipo} className="sm:col-span-2">
            <Input
              id={id('tipo')}
              value={c.tipo}
              onChange={(e) => onCambiar(c.clave, 'tipo', e.target.value)}
              placeholder="Ej.: Placa de video, Fuente, Lector de tarjetas"
              maxLength={80}
              list={`${id('tipo')}-lista`}
              autoComplete="off"
              invalido={Boolean(errorTipo)}
              aria-invalid={errorTipo ? true : undefined}
              aria-describedby={errorTipo ? `${id('tipo')}-error` : undefined}
            />
            <Sugerencias id={`${id('tipo')}-lista`} valores={valoresUsados(pcs, 'tipo')} />
          </Field>
        )}
        {campos.map(({ campo, etiqueta, ejemplo, sugerencias }) => {
          const requerido = campo in obligatorios
          const error = errores[id(campo)]
          return (
            <Field key={campo} id={id(campo)} etiqueta={etiqueta} requerido={requerido} error={error}>
              <Input
                id={id(campo)}
                value={c[campo]}
                onChange={(e) => onCambiar(c.clave, campo, e.target.value)}
                placeholder={ejemplo ?? ejemplos?.[campo]}
                maxLength={80}
                list={`${id(campo)}-lista`}
                autoComplete="off"
                aria-required={requerido || undefined}
                invalido={Boolean(error)}
                aria-invalid={error ? true : undefined}
                aria-describedby={error ? `${id(campo)}-error` : undefined}
              />
              <Sugerencias id={`${id(campo)}-lista`} valores={conSugerencias(usados(campo), sugerencias)} />
            </Field>
          )
        })}
      </div>
    </li>
  )
}

/**
 * Paso 2 (solo PC): arriba los «Componentes principales» (procesador, RAM y disco, que no se pueden quitar y tienen sus
 * campos obligatorios) y abajo «Otros componentes», que se agregan con los botones (una RAM o un disco agregado pide
 * lo mismo que el principal).
 */
export function PasoComponentes({ config, componentes, errores, pcs = [], onCambiar, onQuitar, onAgregar }) {
  const faltantes = COMPONENTES_SUGERIDOS.filter(
    (s) => s.multiple || !componentes.some((c) => normalizar(c.tipo) === normalizar(s.tipo)),
  )
  const principales = indicesPrincipales(componentes)
  const otros = componentes.map((_, i) => i).filter((i) => !principales.includes(i))
  const titulo = (texto, className) => (
    <h3 className={cn('px-5 pb-2 text-[11px] font-black tracking-[0.06em] text-muted uppercase', className)}>{texto}</h3>
  )
  const lista = (indices, fijo) => (
    <ul className="flex flex-col gap-3 px-5">
      {indices.map((i) => (
        <ItemComponente
          key={componentes[i].clave}
          componente={componentes[i]}
          indice={i}
          errores={errores}
          pcs={pcs}
          fijo={fijo}
          onCambiar={onCambiar}
          onQuitar={onQuitar}
        />
      ))}
    </ul>
  )

  return (
    <Card>
      <CardHeader icono="memory" titulo="Componentes" contador={componentes.length} />
      <p className="-mt-1 px-5 pb-4 text-sm text-muted">
        El <b className="font-semibold text-title">procesador</b> (marca y modelo o descripción), la{' '}
        <b className="font-semibold text-title">memoria RAM</b> y el <b className="font-semibold text-title">disco</b>{' '}
        (tipo y capacidad) son obligatorios. Si {config.articulo} {config.singular} tiene más memorias o discos, u otros componentes (placa de video,
        fuente…), agregalos abajo.
      </p>

      {titulo('Componentes principales')}
      {lista(principales, true)}

      {otros.length > 0 && (
        <>
          {titulo('Otros componentes', 'pt-5')}
          {lista(otros, false)}
        </>
      )}

      <div className="mt-5 border-t border-line-soft px-5 py-4">
        <p className="mb-2 text-[13px] font-semibold text-muted">Agregar componente</p>
        <div className="flex flex-wrap gap-2">
          {faltantes.map((s) => (
            <Button key={s.tipo} variante="suave" forma="esquinas" tamano="sm" icono="add" onClick={() => onAgregar(s.tipo)}>
              {s.etiqueta ?? s.tipo}
            </Button>
          ))}
          <Button variante="contorno" forma="esquinas" tamano="sm" icono="add" onClick={() => onAgregar('')}>
            Otro componente
          </Button>
        </div>
      </div>
    </Card>
  )
}
