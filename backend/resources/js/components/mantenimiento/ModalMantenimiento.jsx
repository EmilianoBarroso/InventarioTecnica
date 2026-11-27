import { usePage } from '@inertiajs/react'
import { useMemo, useState } from 'react'
import { Sugerencias } from '@/components/equipos/PasosAlta'
import Alert from '@/components/ui/Alert'
import Button from '@/components/ui/Button'
import { Buscador, Field, Input, Select, Textarea } from '@/components/ui/Campos'
import Modal from '@/components/ui/Modal'
import Segmented from '@/components/ui/Segmented'
import { useAuth } from '@/hooks/contexto'
import { useFormulario } from '@/hooks/useFormulario'
import {
  ACCIONES_COMPONENTE,
  COMPONENTES_MANTENIMIENTO,
  REPUESTOS_FRECUENTES,
  detalleComponente,
  textoComponente,
  valoresUsados,
} from '@/lib/equipo'
import { hoyISO } from '@/lib/fechas'
import { OPCIONES_MANTENIMIENTO, TIPOS } from '@/lib/tipos'
import { coincide, normalizar, sugerir } from '@/lib/utils'
import { mantenimientosApi } from '@/services/mantenimientos'

// Clave estable para cada fila de componentes (React la usa al agregar y quitar).
let ultimaClave = 0
const filaNueva = (f = {}) => ({
  componente: '',
  accion: 'reemplazado',
  detalle: '',
  anterior: '',
  ...f,
  clave: ++ultimaClave,
})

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
            (e) => ({ id: e.id, titulo: e.nombre, detalle: `N.º ${e.numero_inventario} · ${e.area}`, icono: config.icono }),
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

/** Lo que ya se escribió en otros mantenimientos: se toca para completar el texto sin tipearlo. */
function FrasesUsadas({ frases, escrito, onElegir }) {
  const mostradas = frases
    .filter((f) => normalizar(f) !== normalizar(escrito) && coincide(escrito, f))
    .slice(0, 4)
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

/** Una fila de «Componentes cambiados»: qué componente, si se reparó o se reemplazó y, en ese caso, por cuál. */
function FilaComponente({ fila, indice, errores, pc, pcs, reemplazos, edicion, onCambiar, onQuitar }) {
  const id = (campo) => `componentes.${indice}.${campo}`
  const reemplazado = fila.accion === 'reemplazado'
  const actual = pc?.componentes?.find((c) => normalizar(c.tipo) === normalizar(fila.componente))
  const tenia = edicion ? fila.anterior : textoComponente(actual)
  const tiposLista = useMemo(() => {
    const vistos = new Map()
    for (const t of [...COMPONENTES_MANTENIMIENTO, ...(pc?.componentes ?? []).map((c) => c.tipo), ...valoresUsados(pcs, 'tipo')]) {
      if (t && !vistos.has(normalizar(t))) vistos.set(normalizar(t), t)
    }
    return [...vistos.values()]
  }, [pc, pcs])
  // Para «Por cuál se reemplazó»: lo ya escrito en otros mantenimientos de ese componente, lo que tienen otras PC
  // y los repuestos habituales, para que siempre haya algo que elegir.
  const detallesLista = useMemo(() => {
    const vistos = new Map()
    const buscado = normalizar(fila.componente)
    const previos = reemplazos.find((r) => normalizar(r.componente) === buscado)?.textos ?? []
    const deOtrasPc = buscado
      ? pcs.flatMap((p) => p.componentes ?? []).filter((c) => normalizar(c.tipo) === buscado).map(textoComponente)
      : []
    const frecuentes = Object.entries(REPUESTOS_FRECUENTES).find(([tipo]) => normalizar(tipo) === buscado)?.[1] ?? []
    for (const t of [...previos, ...deOtrasPc, ...frecuentes]) if (t && !vistos.has(normalizar(t))) vistos.set(normalizar(t), t)
    return [...vistos.values()]
  }, [reemplazos, pcs, fila.componente])
  const errorComponente = errores[id('componente')]
  const errorDetalle = errores[id('detalle')]

  return (
    <li className="rounded-xl border border-line-soft p-3.5">
      <Field id={id('componente')} etiqueta="Componente" requerido error={errorComponente}>
        <Input
          id={id('componente')}
          value={fila.componente}
          onChange={(e) => onCambiar(fila.clave, 'componente', e.target.value)}
          placeholder="Elegí uno o escribí otro"
          maxLength={80}
          list={`${id('componente')}-lista`}
          autoComplete="off"
          invalido={Boolean(errorComponente)}
          aria-invalid={errorComponente ? true : undefined}
          aria-describedby={errorComponente ? `${id('componente')}-error` : undefined}
        />
        <Sugerencias id={`${id('componente')}-lista`} valores={tiposLista} />
      </Field>

      {reemplazado && (
        <Field id={id('detalle')} etiqueta="Por cuál se reemplazó" requerido error={errorDetalle} className="mt-3">
          <Input
            id={id('detalle')}
            value={fila.detalle}
            onChange={(e) => onCambiar(fila.clave, 'detalle', e.target.value)}
            placeholder="Escribí marca y modelo, por ejemplo: Kingston A400 480 GB"
            maxLength={120}
            list={`${id('detalle')}-lista`}
            autoComplete="off"
            invalido={Boolean(errorDetalle)}
            aria-invalid={errorDetalle ? true : undefined}
            aria-describedby={errorDetalle ? `${id('detalle')}-error` : undefined}
          />
          <Sugerencias id={`${id('detalle')}-lista`} valores={detallesLista} />
        </Field>
      )}

      <Segmented
        className="mt-3"
        etiqueta="Qué se hizo con el componente"
        opciones={ACCIONES_COMPONENTE}
        valor={fila.accion}
        onCambiar={(accion) => onCambiar(fila.clave, 'accion', accion)}
      />

      <div className="mt-2 flex items-start justify-between gap-3">
        <p className="text-[13px] text-muted">
          {!reemplazado
            ? 'Queda anotado en el historial; la ficha de la PC no cambia.'
            : tenia
              ? `Tenía: ${tenia}`
              : !edicion && fila.componente.trim() && pc
                ? 'La PC no lo tenía cargado: se agrega a sus componentes.'
                : ''}
        </p>
        <Button
          variante="fantasmaPeligro"
          forma="esquinas"
          tamano="sm"
          icono="delete"
          onClick={() => onQuitar(fila.clave)}
          aria-label={`Quitar ${fila.componente || 'componente'}`}
        >
          Quitar
        </Button>
      </div>
    </li>
  )
}

/** Sección opcional del mantenimiento de una PC. */
function ComponentesCambiados({ filas, errores, pc, pcs, reemplazos, edicion, onCambiar, onQuitar, onAgregar }) {
  return (
    <fieldset className="flex flex-col gap-3">
      <div>
        <legend className="text-sm font-semibold text-title">
          Componentes cambiados <span className="font-normal text-muted">(opcional)</span>
        </legend>
        <p className="mt-1 text-[13px] text-muted">
          {edicion
            ? 'Los cambios acá no modifican los componentes de la PC.'
            : 'Si se arregló o se reemplazó algo, anotalo. Lo reemplazado se actualiza en la ficha de la PC.'}
        </p>
      </div>
      {filas.length > 0 && (
        <ul className="flex flex-col gap-3">
          {filas.map((f, i) => (
            <FilaComponente
              key={f.clave}
              fila={f}
              indice={i}
              errores={errores}
              pc={pc}
              pcs={pcs}
              reemplazos={reemplazos}
              edicion={edicion}
              onCambiar={onCambiar}
              onQuitar={onQuitar}
            />
          ))}
        </ul>
      )}
      <div>
        <Button variante="suave" forma="esquinas" tamano="sm" icono="add" onClick={onAgregar}>
          Agregar componente
        </Button>
      </div>
    </fieldset>
  )
}

function Formulario({ tipo, equipo, mantenimiento, equipos, onCerrar, onGuardado }) {
  const { usuario } = useAuth()
  // Las sugerencias (técnicos, frases, repuestos) y las PC cargadas llegan con la página que abre este modal.
  const { sugerencias, pcs: listaPcs, equipos: listaEquipos } = usePage().props
  const fijo = equipo ?? mantenimiento?.equipo ?? null
  const tipoEquipo = fijo?.tipo ?? tipo
  const esPc = tipoEquipo === 'pc'
  // Las impresoras no se arreglan en el hospital: se mandan a un proveedor externo (con su fecha de envío).
  const esImpresora = tipoEquipo === 'impresora'
  const pcs = esPc ? (listaPcs ?? listaEquipos ?? []) : []
  const { campo, cambiar, valores, setValores, errores, setErrores, errorGeneral, enviando, enviar } = useFormulario({
    equipo_id: fijo?.id ?? mantenimiento?.equipo_id ?? '',
    fecha: mantenimiento?.fecha ?? hoyISO(),
    tipo: mantenimiento?.tipo ?? 'preventivo',
    descripcion: mantenimiento?.descripcion ?? '',
    tecnico: mantenimiento?.tecnico ?? usuario.nombre,
    proveedor: mantenimiento?.proveedor ?? '',
    componentes: (mantenimiento?.componentes ?? []).map((c) => filaNueva({ ...c, detalle: detalleComponente(c) })),
  })

  const pc = (pcs ?? []).find((p) => p.id === Number(valores.equipo_id))
  const sinErroresDeComponentes = () =>
    setErrores((e) => Object.fromEntries(Object.entries(e).filter(([k]) => !k.startsWith('componentes.'))))
  const cambiarFila = (clave, campoFila, valor) => {
    setValores((v) => ({ ...v, componentes: v.componentes.map((c) => (c.clave === clave ? { ...c, [campoFila]: valor } : c)) }))
    sinErroresDeComponentes()
  }
  const quitarFila = (clave) => {
    setValores((v) => ({ ...v, componentes: v.componentes.filter((c) => c.clave !== clave) }))
    sinErroresDeComponentes()
  }
  const agregarFila = () => {
    const indice = valores.componentes.length
    setValores((v) => ({ ...v, componentes: [...v.componentes, filaNueva()] }))
    setTimeout(() => document.getElementById(`componentes.${indice}.componente`)?.focus(), 60)
  }

  const guardar = async (valores) => {
    if (mantenimiento) await mantenimientosApi.actualizar(mantenimiento.id, valores, tipoEquipo)
    else await mantenimientosApi.crear(valores, tipoEquipo)
    onGuardado()
  }

  return (
    <form id="form-mantenimiento" onSubmit={enviar(guardar)} noValidate className="flex flex-col gap-4">
      {errorGeneral && <Alert tono="error">{errorGeneral}</Alert>}

      {!fijo && (
        <SelectorEquipo
          tipo={tipo}
          equipos={equipos ?? []}
          equipoId={valores.equipo_id}
          error={errores.equipo_id}
          onElegir={(e) => cambiar('equipo_id', e ? String(e.id) : '')}
        />
      )}

      <div className={esImpresora ? undefined : 'grid gap-4 sm:grid-cols-2'}>
        <Field id="fecha" etiqueta={esImpresora ? 'Fecha de envío al proveedor' : 'Fecha'} requerido error={errores.fecha}>
          <Input {...campo('fecha')} type="date" max={hoyISO()} />
        </Field>
        {!esImpresora && (
          <Field id="tipo" etiqueta="Tipo" requerido error={errores.tipo}>
            <Select {...campo('tipo')} opciones={OPCIONES_MANTENIMIENTO} />
          </Field>
        )}
      </div>

      {esImpresora && (
        <Field
          id="proveedor"
          etiqueta="Proveedor"
          requerido
          error={errores.proveedor}
          ayuda={
            mantenimiento
              ? 'A quién se le envió la impresora.'
              : 'A quién se le envió la impresora. Al registrarlo, queda «En reparación» hasta que la marques como reparada.'
          }
        >
          <Input {...campo('proveedor', { ayuda: true })} maxLength={120} autoComplete="off" list="proveedor-lista" />
          <datalist id="proveedor-lista">
            {(sugerencias?.proveedores ?? []).map((p) => (
              <option key={p} value={p} />
            ))}
          </datalist>
        </Field>
      )}

      {esPc && (
        <ComponentesCambiados
          filas={valores.componentes}
          errores={errores}
          pc={pc}
          pcs={pcs ?? []}
          reemplazos={sugerencias?.reemplazos ?? []}
          edicion={Boolean(mantenimiento)}
          onCambiar={cambiarFila}
          onQuitar={quitarFila}
          onAgregar={agregarFila}
        />
      )}

      <Field
        id="descripcion"
        etiqueta={esImpresora ? 'Qué problema tiene' : 'Qué se hizo'}
        requerido
        error={errores.descripcion}
        ayuda={
          esImpresora
            ? 'Por ejemplo: «Se atasca el papel» o «Imprime con manchas».'
            : 'Por ejemplo: «Limpieza interna y cambio de pasta térmica».'
        }
      >
        <Textarea {...campo('descripcion', { ayuda: true })} maxLength={300} />
        <FrasesUsadas
          frases={(esImpresora ? sugerencias?.problemas : sugerencias?.descripciones) ?? []}
          escrito={valores.descripcion}
          onElegir={(frase) => cambiar('descripcion', frase)}
        />
      </Field>

      <Field id="tecnico" etiqueta="Técnico" requerido error={errores.tecnico}>
        <Input {...campo('tecnico')} maxLength={80} autoComplete="off" list="tecnico-lista" />
        <datalist id="tecnico-lista">
          {(sugerencias?.tecnicos ?? []).map((t) => (
            <option key={t} value={t} />
          ))}
        </datalist>
      </Field>

      <div className="flex flex-wrap justify-end gap-2 pt-1 pb-1">
        <Button variante="fantasma" onClick={onCerrar} disabled={enviando}>
          Cancelar
        </Button>
        <Button type="submit" icono="save" cargando={enviando}>
          {mantenimiento ? 'Guardar los cambios' : esImpresora ? 'Enviar a reparación' : 'Registrar'}
        </Button>
      </div>
    </form>
  )
}

/**
 * Alta y edición de un mantenimiento de un equipo (PC, impresora, teléfono o router).
 * `equipo`: el equipo fijo (si se abre desde su fila o su ficha). Sin él, se elige entre `equipos`, del tipo `tipo`.
 * `mantenimiento`: el que se edita (null para uno nuevo).
 */
export default function ModalMantenimiento({
  abierto,
  onCerrar,
  tipo = 'pc',
  equipo = null,
  mantenimiento = null,
  equipos,
  onGuardado,
}) {
  const fijo = equipo ?? mantenimiento?.equipo ?? null
  return (
    <Modal
      abierto={abierto}
      onCerrar={onCerrar}
      titulo={
        (fijo?.tipo ?? tipo) === 'impresora'
          ? mantenimiento ? 'Editar envío' : 'Enviar a reparación'
          : mantenimiento ? 'Editar mantenimiento' : 'Registrar mantenimiento'
      }
      descripcion={fijo ? `${fijo.nombre} · N.º ${fijo.numero_inventario}` : undefined}
    >
      <Formulario
        tipo={tipo}
        equipo={equipo}
        mantenimiento={mantenimiento}
        equipos={equipos}
        onCerrar={onCerrar}
        onGuardado={onGuardado}
      />
    </Modal>
  )
}
