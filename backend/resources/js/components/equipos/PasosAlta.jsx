import { useMemo, useState } from 'react'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Field, Input, Select } from '@/components/ui/Campos'
import { Card, CardHeader } from '@/components/ui/Card'
import { Vacio } from '@/components/ui/Estados'
import Icon from '@/components/ui/Icon'
import {
  COMPONENTES_SUGERIDOS,
  iconoComponente,
  marcaObligatoria,
  nombresUsados,
  sugerido,
  valoresUsados,
} from '@/lib/equipo'
import { TIPOS } from '@/lib/tipos'
import { cn, normalizar } from '@/lib/utils'
import AvisoCoincidencias from './AvisoCoincidencias'
import ModalNombreNuevo, { NOMBRE_NUEVO } from './ModalNombreNuevo'

// Los pasos de carga del alta. El último (resumen) es <ResumenEquipo />.

function CampoDinamico({ campo: c, form, toners, lista = c.lista }) {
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
export function PasoDatos({ tipo, form, toners, equipos = [], coincidencias = [], onMantenimiento }) {
  const config = TIPOS[tipo]
  const { errores, valores } = form
  const visibles = config.campos.filter((c) => !c.visible || c.visible(valores))
  const nombres = useMemo(() => nombresUsados(equipos), [equipos])

  return (
    <Card>
      <CardHeader icono={config.icono} titulo={config.pasoDatos.titulo} />
      <div className="grid gap-5 px-5 pb-6 sm:grid-cols-2">
        {visibles.map((c) => (
          <Field
            key={c.campo}
            id={c.campo}
            etiqueta={c.etiqueta}
            requerido={c.requerido}
            error={errores[c.campo]}
            ayuda={c.ayuda}
            className={c.ancho ? 'sm:col-span-2' : undefined}
          >
            <CampoDinamico campo={c} form={form} toners={toners} lista={c.campo === 'nombre' ? nombres : c.lista} />
          </Field>
        ))}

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
 * Un campo de la ubicación (área o sector): se elige de la lista. Para que un error de tipeo no mande el equipo
 * a otro lugar, agregar uno nuevo es una acción aparte, con ventana de confirmación.
 * `pendiente`: el que se agregó y todavía no se guardó (se muestra como «X (nueva)» / «X (nuevo)»).
 */
function CampoUbicacion({ que, etiqueta, valor, pendiente, existentes, error, ayuda, placeholder, deshabilitado, area, onElegir }) {
  const [ventana, setVentana] = useState(false)
  const nueva = que === 'area' ? 'nueva' : 'nuevo'
  const opciones = [
    ...existentes.map((n) => ({ valor: n, etiqueta: n })),
    ...(pendiente ? [{ valor: pendiente, etiqueta: `${pendiente} (${nueva})` }] : []),
  ]
  const elegir = (nombre, esNuevo) => {
    onElegir(nombre, esNuevo)
    setVentana(false)
  }

  return (
    <div className="flex flex-col gap-3">
      <Field id={que} etiqueta={etiqueta} requerido error={error} ayuda={ayuda}>
        <Select
          id={que}
          name={que}
          value={valor}
          onChange={(e) => onElegir(e.target.value, pendiente !== null && e.target.value === pendiente)}
          placeholder={placeholder}
          opciones={opciones}
          disabled={deshabilitado}
          invalido={Boolean(error)}
          aria-required
          aria-invalid={error ? true : undefined}
          aria-describedby={error ? `${que}-error` : `${que}-ayuda`}
        />
      </Field>

      <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
        <span className="text-[13px] text-muted">¿No está en la lista?</span>
        <Button
          variante={!deshabilitado && existentes.length === 0 && !pendiente ? 'primario' : 'contorno'}
          forma="esquinas"
          tamano="sm"
          icono="add"
          disabled={deshabilitado}
          onClick={() => setVentana(true)}
        >
          {NOMBRE_NUEVO[que].titulo}
        </Button>
      </div>

      <ModalNombreNuevo
        que={que}
        area={area}
        abierto={ventana}
        onCerrar={() => setVentana(false)}
        existentes={existentes}
        onUsar={(nombre) => elegir(nombre, false)}
        onAgregar={(nombre) => elegir(nombre, true)}
      />
    </div>
  )
}

/**
 * Paso 1 (debajo de los datos): dónde está el equipo. Primero el área y después el sector, que se elige entre
 * los de esa área (`sectores`: { "Guardia": ["Box 1", …] }). Mientras no hay área, el sector está deshabilitado.
 */
export function PasoUbicacion({ form, areas, sectores, onElegirArea, onElegirSector }) {
  const { errores, valores } = form
  const area = valores.area
  const areaPendiente = valores.area_nueva && area ? area : null
  const sectorPendiente = valores.sector_nuevo && valores.sector ? valores.sector : null
  // Un área nueva todavía no tiene sectores.
  const sectoresDelArea = area && !valores.area_nueva ? (sectores[area] ?? []) : []
  const sinSectores = area && sectoresDelArea.length === 0 && !sectorPendiente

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
        />

        {areas.length === 0 && !areaPendiente && (
          <Alert tono="info" className="sm:col-span-2">
            Todavía no hay áreas cargadas. Agregá la primera con «Agregar un área nueva».
          </Alert>
        )}
        {sinSectores && (
          <Alert tono="info" className="sm:col-span-2">
            «{area}» todavía no tiene sectores. Agregá el primero con «Agregar un sector nuevo».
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
    </Card>
  )
}

/** Lista desplegable del navegador (como la de «Versión de Windows») con lo que ya se cargó en otras PC. */
export function Sugerencias({ id, valores }) {
  return (
    <datalist id={id}>
      {valores.map((v) => (
        <option key={v} value={v} />
      ))}
    </datalist>
  )
}

function ItemComponente({ componente: c, indice, errores, pcs, onCambiar, onQuitar }) {
  const id = (campo) => `componentes.${indice}.${campo}`
  const usados = (campo) => valoresUsados(pcs, campo, { tipo: c.tipo, marca: c.marca })
  const errorTipo = errores[id('tipo')]
  const ejemplos = sugerido(c.tipo)
  // Orden de carga: primero la marca, después el componente en sí (p. ej. «Core i5») y por último el modelo.
  // La RAM y el disco traen sus propios campos (con sus ejemplos) y ninguno es obligatorio.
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
        {campos.map(({ campo, etiqueta, ejemplo }) => {
          // Solo la marca es obligatoria (salvo en la RAM y el disco); el nombre del componente (p. ej. el procesador) y el modelo son opcionales.
          const requerido = campo === 'marca' && marcaObligatoria(c.tipo)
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
              <Sugerencias id={`${id(campo)}-lista`} valores={usados(campo)} />
            </Field>
          )
        })}
      </div>
    </li>
  )
}

/** Paso 2 (solo PC): componentes, cada uno con marca y modelo libres. */
export function PasoComponentes({ componentes, errores, pcs = [], onCambiar, onQuitar, onAgregar }) {
  const faltantes = COMPONENTES_SUGERIDOS.filter(
    (s) => s.multiple || !componentes.some((c) => normalizar(c.tipo) === normalizar(s.tipo)),
  )

  return (
    <Card>
      <CardHeader icono="memory" titulo="Componentes" contador={componentes.length} />
      <p className="-mt-1 px-5 pb-4 text-sm text-muted">
        De cada componente, la marca es obligatoria (salvo en RAM y Disco); lo demás es opcional. Quitá lo que esta PC no tenga y agregá lo que falte.
      </p>

      {componentes.length === 0 ? (
        <Vacio icono="memory" titulo="Sin componentes" className="py-8">
          Agregá los componentes de la PC con los botones de abajo, o seguí sin cargarlos.
        </Vacio>
      ) : (
        <ul className="flex flex-col gap-3 px-5">
          {componentes.map((c, i) => (
            <ItemComponente
              key={c.clave}
              componente={c}
              indice={i}
              errores={errores}
              pcs={pcs}
              onCambiar={onCambiar}
              onQuitar={onQuitar}
            />
          ))}
        </ul>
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
