import { useMemo, useState } from 'react'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Buscador, Field, Input, Select, Textarea } from '@/components/ui/Campos'
import { useAuth } from '@/hooks/contexto'
import { useFormulario } from '@/hooks/useFormulario'
import { ubicacion } from '@/lib/equipo'
import { hoyISO } from '@/lib/fechas'
import { OPCIONES_MANTENIMIENTO, TIPOS } from '@/lib/tipos'
import { coincide, normalizar, sugerir } from '@/lib/utils'
import { mantenimientosApi } from '@/services/mantenimientos'

/*
 * Las piezas que comparten los formularios de mantenimiento de cada equipo (FormularioPc, FormularioImpresora…):
 * el estado del formulario, elegir el equipo, fecha, tipo, descripción, técnico y los botones.
 */

/**
 * Estado del formulario y cómo se guarda. `extra`: los valores iniciales propios de cada equipo
 * (componentes de la PC, proveedor de la impresora).
 */
export function useFormularioMantenimiento({ tipo, equipo, mantenimiento, onGuardado, extra = {} }) {
  const { usuario } = useAuth()
  const fijo = equipo ?? mantenimiento?.equipo ?? null
  const formulario = useFormulario({
    equipo_id: fijo?.id ?? mantenimiento?.equipo_id ?? '',
    fecha: mantenimiento?.fecha ?? hoyISO(),
    tipo: mantenimiento?.tipo ?? 'preventivo',
    descripcion: mantenimiento?.descripcion ?? '',
    // El técnico es un usuario del sistema: un registro nuevo arranca con quien tiene la sesión. Un mantenimiento
    // viejo cuyo técnico no es ningún usuario arranca sin elegir.
    tecnico_id: String(mantenimiento ? (mantenimiento.tecnico_id ?? '') : usuario.id),
    ...extra,
  })

  const guardar = async (valores) => {
    if (mantenimiento) await mantenimientosApi.actualizar(mantenimiento.id, valores, tipo)
    else await mantenimientosApi.crear(valores, tipo)
    onGuardado()
  }

  // El nombre con el que se cargó un mantenimiento viejo que no coincide con ningún usuario (hay que elegir el técnico).
  const tecnicoSinVincular = mantenimiento && !mantenimiento.tecnico_id ? mantenimiento.tecnico : ''

  return { ...formulario, fijo, tecnicoSinVincular, onSubmit: formulario.enviar(guardar) }
}

/** El `<form>` con el aviso general arriba. */
export function FormularioBase({ formulario, children }) {
  return (
    <form id="form-mantenimiento" onSubmit={formulario.onSubmit} noValidate className="flex flex-col gap-4">
      {formulario.errorGeneral && <Alert tono="error">{formulario.errorGeneral}</Alert>}
      {children}
    </form>
  )
}

const etiquetaEquipo = (e) => `${e.nombre} · N.º ${e.numero_inventario}`

/** Elegir el equipo escribiendo: mientras se escribe se sugieren los que ya están cargados. */
function SelectorEquipo({ tipo, equipos, equipoId, error, onElegir }) {
  const config = TIPOS[tipo]
  const [texto, setTexto] = useState('')
  const elegida = equipos.find((e) => String(e.id) === String(equipoId))
  const sugerencias = useMemo(
    () =>
      elegida && texto === etiquetaEquipo(elegida)
        ? []
        : sugerir(
            equipos,
            texto,
            (e) => [e.nombre, e.numero_inventario, e.ip, e.area, e.interno],
            (e) => ({ id: e.id, titulo: e.nombre, detalle: `N.º ${e.numero_inventario} · ${ubicacion(e)}`, icono: config.icono }),
          ),
    [equipos, texto, elegida, config.icono],
  )

  return (
    <Field
      id="equipo_id"
      etiqueta={config.singular.charAt(0).toUpperCase() + config.singular.slice(1)}
      requerido
      error={error}
      ayuda={`Escribí el nombre o el N.º de inventario y elegí ${config.articulo} ${config.singular} de la lista.`}
    >
      <Buscador
        id="equipo_id"
        name="equipo_id"
        value={texto}
        onChange={(e) => {
          setTexto(e.target.value)
          if (equipoId) onElegir(null)
        }}
        placeholder="Nombre o N.º de inventario"
        sugerencias={sugerencias}
        onElegir={(s) => {
          const equipo = equipos.find((e) => e.id === s.id)
          setTexto(etiquetaEquipo(equipo))
          onElegir(equipo)
        }}
        enFlujo
        invalido={Boolean(error)}
        aria-invalid={error ? true : undefined}
        aria-describedby={error ? 'equipo_id-error' : 'equipo_id-ayuda'}
        aria-required="true"
      />
    </Field>
  )
}

/** El equipo: solo se elige si la ventana no se abrió desde uno (su fila o su ficha). */
export function CampoEquipo({ formulario, tipo, equipos }) {
  if (formulario.fijo) return null
  return (
    <SelectorEquipo
      tipo={tipo}
      equipos={equipos ?? []}
      equipoId={formulario.valores.equipo_id}
      error={formulario.errores.equipo_id}
      onElegir={(e) => formulario.cambiar('equipo_id', e ? String(e.id) : '')}
    />
  )
}

export function CampoFecha({ formulario, etiqueta = 'Fecha' }) {
  return (
    <Field id="fecha" etiqueta={etiqueta} requerido error={formulario.errores.fecha}>
      <Input {...formulario.campo('fecha')} type="date" max={hoyISO()} />
    </Field>
  )
}

/** Preventivo o correctivo. */
export function CampoTipo({ formulario }) {
  return (
    <Field id="tipo" etiqueta="Tipo" requerido error={formulario.errores.tipo}>
      <Select {...formulario.campo('tipo')} opciones={OPCIONES_MANTENIMIENTO} />
    </Field>
  )
}

/**
 * Arriba del formulario de los equipos que se arreglan en el hospital: el técnico y el tipo en una fila, y debajo la
 * fecha (a la mitad del ancho, alineada con la primera columna).
 */
export function TecnicoTipoYFecha({ formulario, tecnicos }) {
  return (
    <>
      <div className="grid gap-4 sm:grid-cols-2">
        <CampoTecnico formulario={formulario} tecnicos={tecnicos} />
        <CampoTipo formulario={formulario} />
      </div>
      <div className="sm:w-[calc(50%-0.5rem)]">
        <CampoFecha formulario={formulario} />
      </div>
    </>
  )
}

/** Lo que ya se escribió en otros mantenimientos: se toca para completar el texto sin tipearlo. */
function FrasesUsadas({ frases, escrito, onElegir }) {
  const mostradas = frases.filter((f) => normalizar(f) !== normalizar(escrito) && coincide(escrito, f)).slice(0, 4)
  if (mostradas.length === 0) return null
  return (
    <div className="mt-1" role="group" aria-label="Frases usadas antes">
      <p className="mb-1.5 text-[13px] text-muted">{escrito.trim() ? 'Se parece a lo que ya escribiste antes:' : 'Usadas antes:'}</p>
      <div className="flex flex-wrap gap-2">
        {mostradas.map((f) => (
          <button
            key={f}
            type="button"
            onClick={() => onElegir(f)}
            title={f}
            className="min-w-0 max-w-full truncate rounded-lg bg-primary-faint px-2.5 py-1.5 text-left text-[13px] text-primary transition-colors hover:bg-primary-soft dark:bg-white/5 dark:text-brand-text-dark dark:hover:bg-white/10"
          >
            {f}
          </button>
        ))}
      </div>
    </div>
  )
}

/** «Qué se hizo» (o «Qué problema tiene» en las impresoras), con las frases usadas antes como botones. */
export function CampoDescripcion({
  formulario,
  frases,
  etiqueta = 'Qué se hizo',
  ayuda = 'Por ejemplo: «Limpieza interna y cambio de pasta térmica».',
}) {
  return (
    <Field id="descripcion" etiqueta={etiqueta} requerido error={formulario.errores.descripcion} ayuda={ayuda}>
      <Textarea {...formulario.campo('descripcion', { ayuda: true })} maxLength={300} />
      <FrasesUsadas
        frases={frases ?? []}
        escrito={formulario.valores.descripcion}
        onElegir={(frase) => formulario.cambiar('descripcion', frase)}
      />
    </Field>
  )
}

/** El técnico se elige de la lista de usuarios del sistema (`tecnicos`: [{ id, nombre }]); no se escribe un nombre. */
export function CampoTecnico({ formulario, tecnicos }) {
  const opciones = (tecnicos ?? []).map((t) => ({ valor: String(t.id), etiqueta: t.nombre }))
  const sinElegir = formulario.valores.tecnico_id === ''
  return (
    <Field
      id="tecnico_id"
      etiqueta="Técnico"
      requerido
      error={formulario.errores.tecnico_id}
      ayuda={
        formulario.tecnicoSinVincular
          ? `Se cargó con el nombre «${formulario.tecnicoSinVincular}», que no es de ningún usuario: elegí el técnico de la lista.`
          : undefined
      }
    >
      <Select
        {...formulario.campo('tecnico_id', { ayuda: Boolean(formulario.tecnicoSinVincular) })}
        opciones={opciones}
        placeholder={sinElegir ? 'Elegí el técnico' : undefined}
      />
    </Field>
  )
}

/** Cancelar y guardar. `texto`: el del botón al registrar uno nuevo. */
export function Botones({ formulario, mantenimiento, onCerrar, texto = 'Registrar' }) {
  return (
    <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
      <Button variante="fantasma" onClick={onCerrar} disabled={formulario.enviando}>
        Cancelar
      </Button>
      <Button type="submit" icono="save" cargando={formulario.enviando}>
        {mantenimiento ? 'Guardar los cambios' : texto}
      </Button>
    </div>
  )
}
